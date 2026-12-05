<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
$vai_tro = (string)($_SESSION['nguoi_dung']['vai_tro'] ?? '');
if (!in_array($vai_tro, ['Admin', 'QuanTri', 'QuanTriVien'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng quản lý vận chuyển.');
}

$trang_thai_hop_le = ['Cho_xac_nhan','Da_xac_nhan','Dang_chuan_bi','Dang_giao','Da_giao','Da_huy'];
$thong_bao = '';
$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_ma_bao_mat();
    $ma_don_hang = filter_var($_POST['ma_don_hang'] ?? null, FILTER_VALIDATE_INT);
    $don_vi = trim((string)($_POST['don_vi_van_chuyen'] ?? ''));
    $ma_van_don = trim((string)($_POST['ma_van_don'] ?? ''));
    $trang_thai = (string)($_POST['trang_thai'] ?? '');
    $ngay_du_kien = trim((string)($_POST['ngay_giao_du_kien'] ?? ''));
    $ghi_chu = trim((string)($_POST['ghi_chu'] ?? ''));

    if (!$ma_don_hang || !in_array($trang_thai, $trang_thai_hop_le, true)) {
        $loi = 'Thông tin cập nhật không hợp lệ.';
    } elseif (mb_strlen($don_vi) > 100 || mb_strlen($ma_van_don) > 100 || mb_strlen($ghi_chu) > 2000) {
        $loi = 'Thông tin vận chuyển vượt quá độ dài cho phép.';
    } elseif ($ngay_du_kien !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay_du_kien)) {
        $loi = 'Ngày giao dự kiến không hợp lệ.';
    } else {
        try {
            $ket_noi->beginTransaction();
            $stmt = $ket_noi->prepare("SELECT Ma_Don_Hang FROM don_hang WHERE Ma_Don_Hang = :id FOR UPDATE");
            $stmt->execute([':id'=>$ma_don_hang]);
            if (!$stmt->fetch()) throw new RuntimeException('Không tìm thấy đơn hàng.');

            $stmt = $ket_noi->prepare(
                "UPDATE van_chuyen SET Don_Vi_Van_Chuyen = :don_vi, Ma_Van_Don = :ma_van_don,
                 Trang_Thai_Van_Chuyen = :trang_thai,
                 Ngay_Gui = CASE WHEN :trang_thai_gui = 'Dang_giao' THEN COALESCE(Ngay_Gui, NOW()) ELSE Ngay_Gui END,
                 Ngay_Giao_Du_Kien = :ngay_du_kien,
                 Ngay_Giao_Thanh_Cong = CASE WHEN :trang_thai_giao = 'Da_giao' THEN COALESCE(Ngay_Giao_Thanh_Cong, NOW()) ELSE NULL END,
                 Ghi_Chu = :ghi_chu
                 WHERE Ma_Don_Hang = :don_hang"
            );
            $stmt->execute([
                ':don_vi'=>$don_vi !== '' ? $don_vi : null,
                ':ma_van_don'=>$ma_van_don !== '' ? $ma_van_don : null,
                ':trang_thai'=>$trang_thai,
                ':trang_thai_gui'=>$trang_thai,
                ':trang_thai_giao'=>$trang_thai,
                ':ngay_du_kien'=>$ngay_du_kien !== '' ? $ngay_du_kien : null,
                ':ghi_chu'=>$ghi_chu !== '' ? $ghi_chu : null,
                ':don_hang'=>$ma_don_hang
            ]);
            $stmt = $ket_noi->prepare("UPDATE don_hang SET Trang_Thai = :trang_thai WHERE Ma_Don_Hang = :id");
            $stmt->execute([':trang_thai'=>$trang_thai, ':id'=>$ma_don_hang]);
            $ket_noi->commit();
            $thong_bao = 'Đã cập nhật vận chuyển cho đơn hàng #' . $ma_don_hang . '.';
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) $ket_noi->rollBack();
            error_log($e->getMessage());
            $loi = $e instanceof RuntimeException ? $e->getMessage() : 'Không thể cập nhật vận chuyển.';
        }
    }
}

$stmt = $ket_noi->query(
    "SELECT dh.Ma_Don_Hang, dh.Ho_Ten_Nhan, dh.So_Dien_Thoai_Nhan, dh.Dia_Chi_Giao_Hang,
            dh.Tong_Thanh_Toan, dh.Ngay_Dat, vc.Don_Vi_Van_Chuyen, vc.Ma_Van_Don,
            vc.Trang_Thai_Van_Chuyen, vc.Ngay_Giao_Du_Kien, vc.Ghi_Chu
     FROM don_hang dh INNER JOIN van_chuyen vc ON vc.Ma_Don_Hang = dh.Ma_Don_Hang
     ORDER BY dh.Ngay_Dat DESC"
);
$don_hang = $stmt->fetchAll();
$ten_trang_thai = ['Cho_xac_nhan'=>'Chờ xác nhận','Da_xac_nhan'=>'Đã xác nhận','Dang_chuan_bi'=>'Đang chuẩn bị','Dang_giao'=>'Đang giao','Da_giao'=>'Đã giao','Da_huy'=>'Đã hủy'];
?>
<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Quản lý vận chuyển | PET PLANET</title><link rel="stylesheet" href="/petshop/css/giao_dien.css"><style>
.page{max-width:1150px;margin:30px auto;padding:20px}.shipment{background:#fff;border:1px solid #eee2d4;border-radius:14px;padding:20px;margin:18px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.shipment label{display:block;font-weight:bold;margin:9px 0 5px}.shipment input,.shipment select,.shipment textarea{width:100%;padding:10px;border:1px solid #e4d5c5;border-radius:8px;font:inherit}.shipment textarea{min-height:65px}.shipment button{margin-top:12px;background:#f39632;color:white;border:0;border-radius:8px;padding:11px 16px;font-weight:bold;cursor:pointer}.msg{padding:12px;border-radius:8px;margin:12px 0}.ok{background:#e8f7e9;color:#26743a}.err{background:#fff0ed;color:#b42318}@media(max-width:700px){.grid{grid-template-columns:1fr}}
</style></head><body><main class="page"><h1>Quản lý vận chuyển</h1><p>Trang dành cho tài khoản có vai trò quản trị.</p><?php if ($thong_bao): ?><div class="msg ok"><?= xu_ly_du_lieu($thong_bao) ?></div><?php endif; ?><?php if ($loi): ?><div class="msg err"><?= xu_ly_du_lieu($loi) ?></div><?php endif; ?>
<?php foreach ($don_hang as $dh): ?><section class="shipment"><h2>Đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?> — <?= number_format((float)$dh['Tong_Thanh_Toan'],0,',','.') ?>đ</h2><p>Người nhận: <strong><?= xu_ly_du_lieu($dh['Ho_Ten_Nhan']) ?></strong> | <?= xu_ly_du_lieu($dh['So_Dien_Thoai_Nhan']) ?></p><p>Địa chỉ: <?= xu_ly_du_lieu($dh['Dia_Chi_Giao_Hang']) ?></p><form method="POST"><input type="hidden" name="ma_bao_mat" value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"><input type="hidden" name="ma_don_hang" value="<?= (int)$dh['Ma_Don_Hang'] ?>"><div class="grid"><div><label>Đơn vị vận chuyển</label><input name="don_vi_van_chuyen" maxlength="100" value="<?= xu_ly_du_lieu($dh['Don_Vi_Van_Chuyen'] ?? '') ?>" placeholder="Ví dụ: Đơn vị giao hàng"></div><div><label>Mã vận đơn</label><input name="ma_van_don" maxlength="100" value="<?= xu_ly_du_lieu($dh['Ma_Van_Don'] ?? '') ?>"></div><div><label>Trạng thái</label><select name="trang_thai" required><?php foreach ($trang_thai_hop_le as $tt): ?><option value="<?= xu_ly_du_lieu($tt) ?>" <?= ($dh['Trang_Thai_Van_Chuyen'] === $tt ? 'selected' : '') ?>><?= xu_ly_du_lieu($ten_trang_thai[$tt]) ?></option><?php endforeach; ?></select></div><div><label>Ngày giao dự kiến</label><input type="date" name="ngay_giao_du_kien" value="<?= xu_ly_du_lieu($dh['Ngay_Giao_Du_Kien'] ?? '') ?>"></div></div><label>Ghi chú vận chuyển</label><textarea name="ghi_chu" maxlength="2000"><?= xu_ly_du_lieu($dh['Ghi_Chu'] ?? '') ?></textarea><button type="submit">Lưu cập nhật vận chuyển</button></form></section><?php endforeach; ?>
<?php if (!$don_hang): ?><p>Chưa có đơn hàng cần xử lý.</p><?php endif; ?></main></body></html>

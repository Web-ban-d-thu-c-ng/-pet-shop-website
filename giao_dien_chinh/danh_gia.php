<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);
if ($ma_nguoi_dung <= 0) { header('Location: /petshop/giao_dien_chinh/dang_nhap.php'); exit; }
$ma_don_hang = filter_var($_REQUEST['ma_don_hang'] ?? null, FILTER_VALIDATE_INT);
$ma_san_pham = filter_var($_REQUEST['ma_san_pham'] ?? null, FILTER_VALIDATE_INT);
if (!$ma_don_hang || !$ma_san_pham) { http_response_code(400); exit('Thông tin đánh giá không hợp lệ.'); }

$stmt = $ket_noi->prepare(
    "SELECT dh.Trang_Thai, ct.Ten_San_Pham, ct.Ma_San_Pham
     FROM don_hang dh
     INNER JOIN chi_tiet_don_hang ct ON ct.Ma_Don_Hang = dh.Ma_Don_Hang
     WHERE dh.Ma_Don_Hang = :don_hang AND dh.Ma_Nguoi_Dung = :nguoi_dung
       AND ct.Ma_San_Pham = :san_pham LIMIT 1"
);
$stmt->execute([':don_hang'=>$ma_don_hang, ':nguoi_dung'=>$ma_nguoi_dung, ':san_pham'=>$ma_san_pham]);
$don_hang_sp = $stmt->fetch();
if (!$don_hang_sp) { http_response_code(404); exit('Không tìm thấy sản phẩm trong đơn hàng của bạn.'); }
if ($don_hang_sp['Trang_Thai'] !== 'Da_giao') { http_response_code(403); exit('Bạn chỉ có thể đánh giá sau khi đơn hàng được giao thành công.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_ma_bao_mat();
    $so_sao = filter_var($_POST['so_sao'] ?? null, FILTER_VALIDATE_INT);
    $noi_dung = trim((string)($_POST['noi_dung'] ?? ''));
    if ($so_sao === false || $so_sao < 1 || $so_sao > 5) {
        luu_thong_bao('loi', 'Vui lòng chọn số sao từ 1 đến 5.');
    } elseif (mb_strlen($noi_dung) > 2000) {
        luu_thong_bao('loi', 'Nội dung đánh giá không được vượt quá 2.000 ký tự.');
    } else {
        try {
            $stmt = $ket_noi->prepare(
                "INSERT INTO danh_gia (Ma_Nguoi_Dung, Ma_Don_Hang, Ma_San_Pham, So_Sao, Noi_Dung)
                 VALUES (:nguoi_dung, :don_hang, :san_pham, :so_sao, :noi_dung)"
            );
            $stmt->execute([
                ':nguoi_dung'=>$ma_nguoi_dung,
                ':don_hang'=>$ma_don_hang,
                ':san_pham'=>$ma_san_pham,
                ':so_sao'=>$so_sao,
                ':noi_dung'=>$noi_dung !== '' ? $noi_dung : null
            ]);
            luu_thong_bao('thanh_cong', 'Cảm ơn bạn đã đánh giá sản phẩm!');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            luu_thong_bao('loi', 'Bạn đã đánh giá sản phẩm này hoặc hệ thống không thể lưu đánh giá.');
        }
    }
    header('Location: /petshop/giao_dien_chinh/danh_gia.php?ma_don_hang=' . $ma_don_hang . '&ma_san_pham=' . $ma_san_pham);
    exit;
}

$stmt = $ket_noi->prepare("SELECT So_Sao, Noi_Dung, Ngay_Danh_Gia FROM danh_gia WHERE Ma_Don_Hang = :don_hang AND Ma_San_Pham = :san_pham AND Ma_Nguoi_Dung = :nguoi_dung LIMIT 1");
$stmt->execute([':don_hang'=>$ma_don_hang, ':san_pham'=>$ma_san_pham, ':nguoi_dung'=>$ma_nguoi_dung]);
$danh_gia_cua_toi = $stmt->fetch();

$stmt = $ket_noi->prepare(
    "SELECT dg.So_Sao, dg.Noi_Dung, dg.Ngay_Danh_Gia, nd.Ho_Ten
     FROM danh_gia dg INNER JOIN nguoi_dung nd ON nd.Ma_Nguoi_Dung = dg.Ma_Nguoi_Dung
     WHERE dg.Ma_San_Pham = :san_pham ORDER BY dg.Ngay_Danh_Gia DESC LIMIT 30"
);
$stmt->execute([':san_pham'=>$ma_san_pham]);
$danh_sach_danh_gia = $stmt->fetchAll();
$stmt = $ket_noi->prepare("SELECT COUNT(*) AS So_Luot_Danh_Gia, AVG(So_Sao) AS Diem_Trung_Binh FROM danh_gia WHERE Ma_San_Pham = :san_pham");
$stmt->execute([':san_pham'=>$ma_san_pham]);
$thong_ke_danh_gia = $stmt->fetch() ?: ['So_Luot_Danh_Gia'=>0, 'Diem_Trung_Binh'=>0];

$thong_bao_thanh_cong = lay_thong_bao('thanh_cong');
$thong_bao_loi = lay_thong_bao('loi');
?>
<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Đánh giá sản phẩm | PET PLANET</title><link rel="stylesheet" href="/petshop/css/giao_dien.css">
<style>.page{max-width:850px;margin:35px auto;padding:20px}.panel{background:#fff;border:1px solid #eee2d4;border-radius:14px;padding:22px;margin:18px 0}.msg{padding:12px;border-radius:8px;margin:12px 0}.ok{background:#e8f7e9;color:#26743a}.err{background:#fff0ed;color:#b42318}label{display:block;font-weight:bold;margin:12px 0 7px}select,textarea{width:100%;padding:12px;border:1px solid #e4d5c5;border-radius:8px;font:inherit}textarea{min-height:110px}button{background:#f39632;color:white;border:0;border-radius:8px;padding:12px 18px;font:inherit;font-weight:bold;cursor:pointer}.stars{color:#e28a21;font-size:20px}</style></head><body><main class="page"><p><a href="/petshop/giao_dien_chinh/chi_tiet_don_hang.php?ma_don_hang=<?= (int)$ma_don_hang ?>">← Quay lại đơn hàng</a></p><h1>Đánh giá sản phẩm</h1><h2><?= xu_ly_du_lieu($don_hang_sp['Ten_San_Pham']) ?></h2>
<?php if ($thong_bao_thanh_cong): ?><div class="msg ok"><?= xu_ly_du_lieu($thong_bao_thanh_cong) ?></div><?php endif; ?>
<?php if ($thong_bao_loi): ?><div class="msg err"><?= xu_ly_du_lieu($thong_bao_loi) ?></div><?php endif; ?>
<section class="panel">
<?php if ($danh_gia_cua_toi): ?><h3>Bạn đã đánh giá sản phẩm này</h3><p class="stars"><?= str_repeat('★', (int)$danh_gia_cua_toi['So_Sao']) . str_repeat('☆', 5-(int)$danh_gia_cua_toi['So_Sao']) ?></p><p><?= nl2br(xu_ly_du_lieu($danh_gia_cua_toi['Noi_Dung'] ?? '')) ?></p>
<?php else: ?><h3>Gửi đánh giá của bạn</h3><form method="POST"><input type="hidden" name="ma_bao_mat" value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"><input type="hidden" name="ma_don_hang" value="<?= (int)$ma_don_hang ?>"><input type="hidden" name="ma_san_pham" value="<?= (int)$ma_san_pham ?>"><label for="so_sao">Số sao</label><select id="so_sao" name="so_sao" required><option value="">-- Chọn số sao --</option><option value="5">5 sao - Rất hài lòng</option><option value="4">4 sao - Hài lòng</option><option value="3">3 sao - Bình thường</option><option value="2">2 sao - Chưa hài lòng</option><option value="1">1 sao - Không hài lòng</option></select><label for="noi_dung">Nhận xét</label><textarea id="noi_dung" name="noi_dung" maxlength="2000" placeholder="Chia sẻ nhận xét của bạn về sản phẩm..."></textarea><p><button type="submit">Gửi đánh giá</button></p></form><?php endif; ?></section>
<section class="panel"><h2>Đánh giá của khách hàng</h2><p><strong><?= number_format((float)$thong_ke_danh_gia['Diem_Trung_Binh'], 1) ?>/5</strong> · <?= (int)$thong_ke_danh_gia['So_Luot_Danh_Gia'] ?> lượt đánh giá</p><?php if (!$danh_sach_danh_gia): ?><p>Chưa có đánh giá nào cho sản phẩm này.</p><?php else: foreach ($danh_sach_danh_gia as $dg): ?><article style="border-bottom:1px solid #eee2d4;padding:12px 0"><strong><?= xu_ly_du_lieu($dg['Ho_Ten']) ?></strong><div class="stars"><?= str_repeat('★',(int)$dg['So_Sao']) . str_repeat('☆',5-(int)$dg['So_Sao']) ?></div><p><?= nl2br(xu_ly_du_lieu($dg['Noi_Dung'] ?? '')) ?></p><small><?= xu_ly_du_lieu(date('d/m/Y H:i',strtotime($dg['Ngay_Danh_Gia']))) ?></small></article><?php endforeach; endif; ?></section></main></body></html>

<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);
if ($ma_nguoi_dung <= 0) { header('Location: /petshop/giao_dien_chinh/dang_nhap.php'); exit; }
$ma_don_hang = filter_var($_GET['ma_don_hang'] ?? null, FILTER_VALIDATE_INT);
if (!$ma_don_hang || $ma_don_hang <= 0) { http_response_code(400); exit('Mã đơn hàng không hợp lệ.'); }

$stmt = $ket_noi->prepare(
    "SELECT dh.*, vc.Don_Vi_Van_Chuyen, vc.Ma_Van_Don, vc.Trang_Thai_Van_Chuyen,
            vc.Ngay_Gui, vc.Ngay_Giao_Du_Kien, vc.Ngay_Giao_Thanh_Cong, vc.Ghi_Chu AS Ghi_Chu_Van_Chuyen
     FROM don_hang dh LEFT JOIN van_chuyen vc ON vc.Ma_Don_Hang = dh.Ma_Don_Hang
     WHERE dh.Ma_Don_Hang = :don_hang AND dh.Ma_Nguoi_Dung = :nguoi_dung LIMIT 1"
);
$stmt->execute([':don_hang' => $ma_don_hang, ':nguoi_dung' => $ma_nguoi_dung]);
$dh = $stmt->fetch();
if (!$dh) { http_response_code(404); exit('Không tìm thấy đơn hàng.'); }

$stmt = $ket_noi->prepare(
    "SELECT ct.*, dg.Ma_Danh_Gia
     FROM chi_tiet_don_hang ct
     LEFT JOIN danh_gia dg ON dg.Ma_Don_Hang = ct.Ma_Don_Hang
                          AND dg.Ma_San_Pham = ct.Ma_San_Pham
                          AND dg.Ma_Nguoi_Dung = :nguoi_dung
     WHERE ct.Ma_Don_Hang = :don_hang ORDER BY ct.Ma_Chi_Tiet_Don_Hang"
);
$stmt->execute([':nguoi_dung' => $ma_nguoi_dung, ':don_hang' => $ma_don_hang]);
$chi_tiet = $stmt->fetchAll();

$trang_thai = $dh['Trang_Thai_Van_Chuyen'] ?: $dh['Trang_Thai'];
$ten_trang_thai = [
    'Cho_xac_nhan'=>'Chờ xác nhận','Da_xac_nhan'=>'Đã xác nhận',
    'Dang_chuan_bi'=>'Đang chuẩn bị hàng','Dang_giao'=>'Đang giao hàng',
    'Da_giao'=>'Đã giao thành công','Da_huy'=>'Đã hủy'
];
$thong_bao = lay_thong_bao('thanh_cong');
$dat_hang_thanh_cong = ($_GET['dat_hang'] ?? '') === 'thanh_cong';
?>
<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Chi tiết đơn hàng | PET PLANET</title><link rel="stylesheet" href="/petshop/css/giao_dien.css">
<style>
.page{max-width:950px;margin:35px auto;padding:20px}.panel{background:#fff;border:1px solid #eee2d4;border-radius:14px;padding:22px;margin:18px 0}.item{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #f0e6dc;padding:12px 0}.pill{display:inline-block;padding:7px 13px;background:#fff1df;color:#a85c12;border-radius:20px;font-weight:bold}.success{background:#e8f7e9;color:#26743a;padding:12px;border-radius:8px}.review{display:inline-block;background:#f39632;color:white;padding:8px 12px;text-decoration:none;border-radius:8px}.muted{color:#887565}
</style></head><body><main class="page"><p><a href="/petshop/giao_dien_chinh/don_hang.php">← Danh sách đơn hàng</a></p><h1>Đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?></h1>
<?php if ($dat_hang_thanh_cong): ?><div class="success">Đặt hàng thành công! PET PLANET đã tiếp nhận đơn hàng của bạn.</div><?php endif; ?>
<?php if ($thong_bao): ?><div class="success"><?= xu_ly_du_lieu($thong_bao) ?></div><?php endif; ?>
<section class="panel"><h2>Thông tin giao hàng</h2><p>Người nhận: <strong><?= xu_ly_du_lieu($dh['Ho_Ten_Nhan']) ?></strong></p><p>Số điện thoại: <?= xu_ly_du_lieu($dh['So_Dien_Thoai_Nhan']) ?></p><p>Địa chỉ: <?= xu_ly_du_lieu($dh['Dia_Chi_Giao_Hang']) ?></p><p>Trạng thái: <span class="pill"><?= xu_ly_du_lieu($ten_trang_thai[$trang_thai] ?? $trang_thai) ?></span></p><p>Đơn vị vận chuyển: <?= xu_ly_du_lieu($dh['Don_Vi_Van_Chuyen'] ?: 'Chưa phân công') ?></p><p>Mã vận đơn: <?= xu_ly_du_lieu($dh['Ma_Van_Don'] ?: 'Chưa có') ?></p><p>Ngày gửi: <?= $dh['Ngay_Gui'] ? xu_ly_du_lieu(date('d/m/Y H:i', strtotime($dh['Ngay_Gui']))) : 'Chưa gửi hàng' ?></p><p>Dự kiến giao: <?= $dh['Ngay_Giao_Du_Kien'] ? xu_ly_du_lieu(date('d/m/Y', strtotime($dh['Ngay_Giao_Du_Kien']))) : 'Chưa cập nhật' ?></p><p>Ngày giao thành công: <?= $dh['Ngay_Giao_Thanh_Cong'] ? xu_ly_du_lieu(date('d/m/Y H:i', strtotime($dh['Ngay_Giao_Thanh_Cong']))) : 'Chưa giao' ?></p><?php if ($dh['Ghi_Chu_Van_Chuyen']): ?><p>Ghi chú vận chuyển: <?= xu_ly_du_lieu($dh['Ghi_Chu_Van_Chuyen']) ?></p><?php endif; ?></section>
<section class="panel"><h2>Sản phẩm trong đơn hàng</h2>
<?php foreach ($chi_tiet as $sp): ?><div class="item"><div><strong><?= xu_ly_du_lieu($sp['Ten_San_Pham']) ?></strong><div class="muted">Đơn giá <?= number_format((float)$sp['Don_Gia'],0,',','.') ?>đ × <?= (int)$sp['So_Luong'] ?></div></div><div><strong><?= number_format((float)$sp['Thanh_Tien'],0,',','.') ?>đ</strong><div><?php if ($trang_thai === 'Da_giao' && $sp['Ma_San_Pham']): ?><?php if ($sp['Ma_Danh_Gia']): ?><span class="muted">Đã đánh giá</span><?php else: ?><a class="review" href="/petshop/giao_dien_chinh/danh_gia.php?ma_don_hang=<?= (int)$ma_don_hang ?>&ma_san_pham=<?= (int)$sp['Ma_San_Pham'] ?>">Đánh giá sản phẩm</a><?php endif; ?><?php elseif ($trang_thai !== 'Da_giao'): ?><span class="muted">Có thể đánh giá sau khi đơn được giao</span><?php endif; ?></div></div></div><?php endforeach; ?>
<hr><p>Tiền hàng: <strong><?= number_format((float)$dh['Tong_Tien_Hang'],0,',','.') ?>đ</strong></p><p>Phí vận chuyển: <strong><?= number_format((float)$dh['Phi_Van_Chuyen'],0,',','.') ?>đ</strong></p><h2>Tổng thanh toán: <?= number_format((float)$dh['Tong_Thanh_Toan'],0,',','.') ?>đ</h2></section></main></body></html>

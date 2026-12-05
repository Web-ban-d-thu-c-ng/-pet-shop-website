<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);
if ($ma_nguoi_dung <= 0) {
    header('Location: /petshop/giao_dien_chinh/dang_nhap.php');
    exit;
}

$trang_thai_text = [
    'Cho_xac_nhan' => 'Chờ xác nhận',
    'Da_xac_nhan' => 'Đã xác nhận',
    'Dang_chuan_bi' => 'Đang chuẩn bị hàng',
    'Dang_giao' => 'Đang giao hàng',
    'Da_giao' => 'Đã giao thành công',
    'Da_huy' => 'Đã hủy'
];

$stmt = $ket_noi->prepare(
    "SELECT dh.Ma_Don_Hang, dh.Ngay_Dat, dh.Tong_Thanh_Toan, dh.Trang_Thai,
            vc.Don_Vi_Van_Chuyen, vc.Ma_Van_Don, vc.Trang_Thai_Van_Chuyen
     FROM don_hang dh
     LEFT JOIN van_chuyen vc ON vc.Ma_Don_Hang = dh.Ma_Don_Hang
     WHERE dh.Ma_Nguoi_Dung = :id
     ORDER BY dh.Ngay_Dat DESC"
);
$stmt->execute([':id' => $ma_nguoi_dung]);
$don_hang = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Đơn hàng của tôi | PET PLANET</title><link rel="stylesheet" href="/petshop/css/giao_dien.css">
<style>
.page{max-width:1050px;margin:35px auto;padding:20px}.order{background:#fff;border:1px solid #eee2d4;border-radius:14px;padding:20px;margin:16px 0}.order-head,.order-foot{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.status{display:inline-block;background:#fff1df;color:#a85c12;border-radius:20px;padding:6px 12px;font-weight:bold}.btn{display:inline-block;background:#f39632;color:white;text-decoration:none;padding:10px 16px;border-radius:8px}.empty{background:#fff;padding:35px;border-radius:14px;text-align:center}
</style></head><body><main class="page"><h1>Đơn hàng của tôi</h1><p><a href="/petshop/giao_dien_chinh/trang_chu.php">Trang chủ</a> · <a href="/petshop/giao_dien_chinh/gio_hang.php">Giỏ hàng</a></p>
<?php if (!$don_hang): ?><div class="empty"><h2>Bạn chưa có đơn hàng</h2><a class="btn" href="/petshop/giao_dien_chinh/san_pham.php">Mua sắm ngay</a></div><?php endif; ?>
<?php foreach ($don_hang as $dh): $tt = $dh['Trang_Thai_Van_Chuyen'] ?: $dh['Trang_Thai']; ?>
<div class="order"><div class="order-head"><strong>Đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?></strong><span><?= xu_ly_du_lieu(date('d/m/Y H:i', strtotime($dh['Ngay_Dat']))) ?></span></div><p><span class="status"><?= xu_ly_du_lieu($trang_thai_text[$tt] ?? $tt) ?></span></p>
<p>Đơn vị vận chuyển: <strong><?= xu_ly_du_lieu($dh['Don_Vi_Van_Chuyen'] ?: 'Chưa phân công') ?></strong></p><p>Mã vận đơn: <strong><?= xu_ly_du_lieu($dh['Ma_Van_Don'] ?: 'Chưa có') ?></strong></p><div class="order-foot"><strong>Tổng thanh toán: <?= number_format((float)$dh['Tong_Thanh_Toan'],0,',','.') ?>đ</strong><a class="btn" href="/petshop/giao_dien_chinh/chi_tiet_don_hang.php?ma_don_hang=<?= (int)$dh['Ma_Don_Hang'] ?>">Xem chi tiết / theo dõi</a></div></div>
<?php endforeach; ?></main></body></html>

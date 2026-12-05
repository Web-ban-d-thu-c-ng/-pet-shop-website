<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);
if ($ma_nguoi_dung <= 0) {
    header('Location: /petshop/giao_dien_chinh/dang_nhap.php');
    exit;
}

$phi_van_chuyen = 30000;
$thong_bao_loi = lay_thong_bao('loi');
$gio_hang = [];
$tong_tien_hang = 0;
$thong_tin_nguoi_dung = [];

try {
    $stmt = $ket_noi->prepare("SELECT Ho_Ten, So_Dien_Thoai FROM nguoi_dung WHERE Ma_Nguoi_Dung = :id LIMIT 1");
    $stmt->execute([':id' => $ma_nguoi_dung]);
    $thong_tin_nguoi_dung = $stmt->fetch() ?: [];

    $stmt = $ket_noi->prepare("SELECT Ma_Gio_Hang FROM gio_hang WHERE Ma_Nguoi_Dung = :id LIMIT 1");
    $stmt->execute([':id' => $ma_nguoi_dung]);
    $gio = $stmt->fetch();

    if ($gio) {
        $stmt = $ket_noi->prepare(
            "SELECT ct.Ma_San_Pham, ct.So_Luong, sp.Ten_San_Pham, sp.Gia_Ban, sp.Hinh_Anh,
                    CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai
             FROM chi_tiet_gio_hang ct
             INNER JOIN san_pham sp ON sp.Ma_San_Pham = ct.Ma_San_Pham
             WHERE ct.Ma_Gio_Hang = :ma_gio_hang
             ORDER BY ct.Ma_Chi_Tiet_Gio_Hang DESC"
        );
        $stmt->execute([':ma_gio_hang' => (int)$gio['Ma_Gio_Hang']]);
        $gio_hang = $stmt->fetchAll();
        foreach ($gio_hang as $sp) {
            if ((int)$sp['Trang_Thai'] !== 1) {
                throw new RuntimeException('Giỏ hàng có sản phẩm đã ngừng kinh doanh. Vui lòng quay lại giỏ hàng để kiểm tra.');
            }
            $tong_tien_hang += (float)$sp['Gia_Ban'] * (int)$sp['So_Luong'];
        }
    }
} catch (Throwable $e) {
    $loi = $e->getMessage();
    error_log($e->getMessage());
}

if (empty($gio_hang) && empty($loi)) {
    $loi = 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi đặt hàng.';
}
$tong_thanh_toan = $tong_tien_hang + $phi_van_chuyen;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đặt hàng | PET PLANET</title>
<link rel="stylesheet" href="/petshop/css/giao_dien.css">
<style>
.checkout{max-width:1050px;margin:35px auto;padding:20px;color:#302820}.checkout h1{text-align:center}.checkout-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:24px}.checkout-card{background:#fff;padding:24px;border:1px solid #eee2d4;border-radius:16px}.checkout label{display:block;font-weight:bold;margin:14px 0 7px}.checkout input,.checkout textarea{width:100%;padding:12px;border:1px solid #e4d5c5;border-radius:8px;font:inherit}.checkout textarea{min-height:90px}.checkout .row-total{display:flex;justify-content:space-between;gap:12px;margin:14px 0}.checkout .total{font-size:24px;color:#df8125;font-weight:bold}.checkout button,.checkout .btn{display:inline-block;border:0;border-radius:9px;background:#f39632;color:white;padding:13px 20px;font:inherit;font-weight:bold;cursor:pointer;text-decoration:none}.checkout button:hover,.checkout .btn:hover{background:#d97b1e}.checkout .error{background:#fff0ed;color:#b42318;padding:14px;border-radius:8px}.checkout img{width:58px;height:58px;object-fit:contain;background:#fff8ef;border-radius:8px}.product-row{display:flex;align-items:center;gap:12px;margin:12px 0}.product-row .grow{flex:1}.muted{color:#887565;font-size:14px}@media(max-width:750px){.checkout-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<main class="checkout">
<h1>Thông tin đặt hàng</h1>
<?php if ($thong_bao_loi): ?><div class="error"><?= xu_ly_du_lieu($thong_bao_loi) ?></div><?php endif; ?>
<?php if (!empty($loi)): ?>
    <div class="error"><?= xu_ly_du_lieu($loi) ?></div>
    <p><a class="btn" href="/petshop/giao_dien_chinh/gio_hang.php">Quay lại giỏ hàng</a></p>
<?php else: ?>
<div class="checkout-grid">
    <section class="checkout-card">
        <h2>Thông tin nhận hàng</h2>
        <form method="POST" action="/petshop/xu_ly/xu_ly_dat_hang.php">
            <input type="hidden" name="ma_bao_mat" value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>">
            <label for="ho_ten">Họ tên người nhận *</label>
            <input id="ho_ten" name="ho_ten" maxlength="100" required value="<?= xu_ly_du_lieu($thong_tin_nguoi_dung['Ho_Ten'] ?? '') ?>">
            <label for="so_dien_thoai">Số điện thoại *</label>
            <input id="so_dien_thoai" name="so_dien_thoai" maxlength="15" required value="<?= xu_ly_du_lieu($thong_tin_nguoi_dung['So_Dien_Thoai'] ?? '') ?>" placeholder="Ví dụ: 0901234567">
            <label for="dia_chi">Địa chỉ giao hàng *</label>
            <textarea id="dia_chi" name="dia_chi" maxlength="500" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"></textarea>
            <label for="ghi_chu">Ghi chú</label>
            <textarea id="ghi_chu" name="ghi_chu" maxlength="1000" placeholder="Ghi chú cho người giao hàng (nếu có)"></textarea>
            <p class="muted">Phương thức thanh toán: Thanh toán khi nhận hàng (COD).</p>
            <button type="submit" onclick="return confirm('Bạn xác nhận đặt đơn hàng này?');">Xác nhận đặt hàng</button>
        </form>
    </section>
    <section class="checkout-card">
        <h2>Đơn hàng của bạn</h2>
        <?php foreach ($gio_hang as $sp): ?>
        <div class="product-row">
            <img src="/petshop/img/<?= rawurlencode(basename((string)($sp['Hinh_Anh'] ?? ''))) ?>" alt="">
            <div class="grow">
                <strong><?= xu_ly_du_lieu($sp['Ten_San_Pham']) ?></strong>
                <div class="muted">Số lượng: <?= (int)$sp['So_Luong'] ?></div>
            </div>
            <strong><?= number_format((float)$sp['Gia_Ban'] * (int)$sp['So_Luong'], 0, ',', '.') ?>đ</strong>
        </div>
        <?php endforeach; ?>
        <hr>
        <div class="row-total"><span>Tiền hàng</span><strong><?= number_format($tong_tien_hang, 0, ',', '.') ?>đ</strong></div>
        <div class="row-total"><span>Phí vận chuyển</span><strong><?= number_format($phi_van_chuyen, 0, ',', '.') ?>đ</strong></div>
        <div class="row-total"><strong>Tổng thanh toán</strong><span class="total"><?= number_format($tong_thanh_toan, 0, ',', '.') ?>đ</span></div>
        <p class="muted">Phí vận chuyển hiện được đặt cố định 30.000đ cho mỗi đơn hàng. Có thể điều chỉnh trong file dat_hang.php và xu_ly_dat_hang.php.</p>
    </section>
</div>
<?php endif; ?>
</main>
</body>
</html>

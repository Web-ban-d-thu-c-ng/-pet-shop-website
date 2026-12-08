
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
require_once __DIR__ . '/../cau_hinh/ham_thanh_toan.php';

if (empty($_SESSION['nguoi_dung']['ma_nguoi_dung'])) {
    header('Location: ../xu_ly/dang_nhap.php');
    exit;
}

$nguoi_dung = $_SESSION['nguoi_dung'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
        exit('Mã bảo mật không hợp lệ.');
    }

    $_SESSION['thanh_toan'] = [
        'ma_nguoi_dung' => $nguoi_dung['ma_nguoi_dung'],
        'danh_sach' => is_array($_POST['danh_sach'] ?? null)
            ? $_POST['danh_sach'] : [],
        'ma_voucher' => is_string($_POST['ma_voucher'] ?? null)
            ? $_POST['ma_voucher'] : ''
    ];
}

$du_lieu = $_SESSION['thanh_toan'] ?? [];

if (($du_lieu['ma_nguoi_dung'] ?? null)
    != $nguoi_dung['ma_nguoi_dung']) {
    header('Location: gio_hang.php');
    exit;
}

$danh_sach = $du_lieu['danh_sach'] ?? [];
$ma_voucher = $du_lieu['ma_voucher'] ?? '';

$san_pham = lay_san_pham_thanh_toan(
    $ket_noi,
    $nguoi_dung['ma_nguoi_dung'],
    $danh_sach
);

if (empty($san_pham)) {
    header('Location: gio_hang.php');
    exit;
}

$tien = tinh_tien_thanh_toan(
    $san_pham,
    $ma_voucher
);

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Thanh toán - PET PLANET</title>

    <link rel="stylesheet"
          href="../css/thanh_toan.css?v=1">
</head>

<body>

<header class="dau_trang">
    <a href="trang_chu.php" class="logo">
        🐾 PET <span>PLANET</span>
    </a>

    <nav>
        <a href="trang_chu.php">Trang chủ</a>
        <a href="san_pham.php">Sản phẩm</a>
        <a href="gio_hang.php">Giỏ hàng</a>
    </nav>
</header>

<section class="banner_thanh_toan">
    <small>THE PET PLANET CHECKOUT</small>
    <h1>Hoàn tất đơn hàng</h1>
    <p>Gửi trọn yêu thương đến những người bạn nhỏ.</p>
</section>

<div class="tien_trinh">
    <span class="da_xong">✓ Giỏ hàng</span>
    <i></i>
    <span class="dang_thuc_hien">02 Thanh toán</span>
    <i></i>
    <span>03 Hoàn tất</span>
</div>

<form action="../xu_ly/xu_ly_dat_hang.php"
      method="POST"
      class="bo_cuc_thanh_toan">

    <input type="hidden"
           name="ma_bao_mat"
           value="<?= htmlspecialchars(tao_ma_bao_mat()) ?>">

    <div class="cot_thong_tin">

        <section class="the_thanh_toan">

            <small class="so_muc">01 — DELIVERY</small>

            <h2>Thông tin nhận hàng</h2>

            <label>Họ và tên người nhận</label>

            <input type="text"
                   name="ten_nguoi_nhan"
                   maxlength="100"
                   value="<?= htmlspecialchars(
                       $nguoi_dung['ho_ten'] ?? ''
                   ) ?>"
                   required>

            <label>Số điện thoại</label>

            <input type="tel"
                   name="so_dien_thoai"
                   pattern="[0-9]{10}"
                   placeholder="Nhập số điện thoại"
                   required>

            <div class="hai_cot">

                <div>
                    <label>Tỉnh / Thành phố</label>

                    <input type="text"
                           name="tinh_thanh_pho"
                           maxlength="100"
                           required>
                </div>

                <div>
                    <label>Phường / Xã</label>

                    <input type="text"
                           name="phuong_xa"
                           maxlength="100"
                           required>
                </div>

            </div>

            <label>Địa chỉ chi tiết</label>

            <input type="text"
                   name="dia_chi_chi_tiet"
                   maxlength="255"
                   placeholder="Số nhà, tên đường..."
                   required>

            <label>Ghi chú đơn hàng</label>

            <textarea name="ghi_chu"
                      rows="4"
                      placeholder="Ghi chú cho người giao hàng"></textarea>

        </section>

        <section class="the_thanh_toan">

            <small class="so_muc">02 — PAYMENT</small>

            <h2>Phương thức thanh toán</h2>

            <label class="phuong_thuc">

                <input type="radio"
                       name="phuong_thuc"
                       value="COD"
                       checked>

                <div>
                    <strong>Thanh toán khi nhận hàng</strong>
                    <p>Thanh toán khi nhận được sản phẩm.</p>
                </div>

            </label>

            <label class="phuong_thuc">

                <input type="radio"
                       name="phuong_thuc"
                       value="ChuyenKhoan">

                <div>
                    <strong>Chuyển khoản ngân hàng</strong>
                    <p>Thanh toán bằng mã QR.</p>
                </div>

            </label>

        </section>

    </div>

    <aside class="the_thanh_toan tom_tat">

        <small class="so_muc">03 — ORDER SUMMARY</small>

        <h2>Chi tiết đơn hàng</h2>

        <?php foreach ($san_pham as $sp): ?>

            <div class="san_pham_thanh_toan">

                <div>
                    <strong>
                        <?= htmlspecialchars(
                            $sp['Ten_San_Pham']
                        ) ?>
                    </strong>

                    <p>Số lượng: <?= (int)$sp['So_Luong'] ?></p>
                </div>

                <strong>
                    <?= dinh_dang_tien_thanh_toan(
                        $sp['Thanh_Tien']
                    ) ?>
                </strong>

            </div>

        <?php endforeach; ?>

        <div class="dong_tien">
            <span>Tạm tính</span>
            <strong>
                <?= dinh_dang_tien_thanh_toan(
                    $tien['tam_tinh']
                ) ?>
            </strong>
        </div>

        <div class="dong_tien">
            <span>Giảm giá</span>
            <strong class="tien_giam">
                -<?= dinh_dang_tien_thanh_toan(
                    $tien['tien_giam']
                ) ?>
            </strong>
        </div>

        <div class="dong_tien">
            <span>Phí vận chuyển</span>
            <strong>
                <?= dinh_dang_tien_thanh_toan(
                    $tien['phi_van_chuyen']
                ) ?>
            </strong>
        </div>

        <div class="tong_thanh_toan">

            <span>TỔNG THANH TOÁN</span>

            <strong>
                <?= dinh_dang_tien_thanh_toan(
                    $tien['tong_tien']
                ) ?>
            </strong>

        </div>

        <button type="submit" class="nut_thanh_toan">
            XÁC NHẬN ĐẶT HÀNG →
        </button>

        <a href="gio_hang.php" class="quay_lai">
            ← Quay lại giỏ hàng
        </a>

    </aside>

</form>

<footer>
    <h2>🐾 PET PLANET</h2>
    <p>Đồng hành cùng thú cưng mỗi ngày.</p>
</footer>

</body>
</html>

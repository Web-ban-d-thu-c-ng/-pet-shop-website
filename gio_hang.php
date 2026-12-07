
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
require_once __DIR__ . '/../cau_hinh/ham_voucher.php';

// KIEM TRA DANG NHAP

if (empty($_SESSION['nguoi_dung']['ma_nguoi_dung'])) {
    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

$ma_nguoi_dung = (int)
    $_SESSION['nguoi_dung']['ma_nguoi_dung'];

// LAY SAN PHAM TRONG GIO HANG

$cau_lenh = "
    SELECT
        ct.Ma_Chi_Tiet_Gio_Hang,
        ct.So_Luong,
        sp.Ma_San_Pham,
        sp.Ten_San_Pham,
        sp.Gia_Ban,
        sp.Hinh_Anh
    FROM GIO_HANG gh
    INNER JOIN CHI_TIET_GIO_HANG ct
        ON gh.Ma_Gio_Hang = ct.Ma_Gio_Hang
    INNER JOIN SAN_PHAM sp
        ON ct.Ma_San_Pham = sp.Ma_San_Pham
    WHERE gh.Ma_Nguoi_Dung = :ma_nguoi_dung
";

$truy_van = $ket_noi->prepare($cau_lenh);

$truy_van->execute([
    'ma_nguoi_dung' => $ma_nguoi_dung
]);

$gio_hang = $truy_van->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta name="ma_bao_mat"
      content="<?= htmlspecialchars(tao_ma_bao_mat()) ?>">

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Giỏ hàng - PET PLANET</title>
<link rel="stylesheet"
      href="../css/gio_hang.css?v=200">
      <link rel="stylesheet"
      href="../css/gio_hang_cao_cap.css?v=202">

    <link rel="stylesheet"
          href="../css/voucher.css?v=1">

</head>

<body>

<header class="dau_trang_gio_hang">

    <a href="trang_chu.php" class="logo_gio_hang">
        🐾 PET <span>PLANET</span>
    </a>

    <nav>
        <a href="trang_chu.php">Trang chủ</a>
        <a href="san_pham.php">Sản phẩm</a>
        <a href="gio_hang.php">Giỏ hàng</a>
    </nav>

</header>

<section class="banner_gio_hang">

    <span>YOUR SHOPPING BAG</span>

    <h1>Giỏ hàng của bạn</h1>

    <p>Gửi trọn yêu thương đến những người bạn nhỏ.</p>

</section>

<main class="khung_gio_hang">
    <div class="tien_trinh_mua_hang">

    
    

</div>

    <?php if (empty($gio_hang)): ?>

        <div class="gio_hang_trong">

            <span>🛒</span>

            <h2>Giỏ hàng đang trống</h2>

            <p>Hãy khám phá những sản phẩm dành cho thú cưng.</p>

            <a href="san_pham.php"
               class="nut_mua_sam">
                Tiếp tục mua sắm
            </a>

        </div>

    <?php else: ?>

        <div class="bo_cuc_gio_hang">

            <section class="danh_sach_gio_hang">

                <div class="thanh_chon_gio_hang">

                    <label>
                        <input type="checkbox"
                               id="chon_tat_ca">

                        Chọn tất cả
                    </label>

                    <button type="button"
                            id="xoa_da_chon"
                            class="nut_xoa">
                        Xóa đã chọn
                    </button>

                </div>

                <?php foreach ($gio_hang as $sp): ?>

                    <?php

                    $hinh_anh = $sp['Hinh_Anh'] ?? '';

                    $duong_dan_anh = preg_match(
                        '~^https://~i',
                        $hinh_anh
                    )
                        ? $hinh_anh
                        : '../img/' . rawurlencode(
                            basename($hinh_anh)
                        );

                    ?>

                    <article
                        class="dong_gio_hang"
                        data-ma="<?= (int)$sp['Ma_Chi_Tiet_Gio_Hang'] ?>"
                        data-gia="<?= (float)$sp['Gia_Ban'] ?>"
                    >

                        <input type="checkbox"
                               class="chon_san_pham">

                        <div class="anh_gio_hang">

                            <?php if ($hinh_anh !== ''): ?>

                                <img
                                    src="<?= htmlspecialchars($duong_dan_anh) ?>"
                                    alt="<?= htmlspecialchars($sp['Ten_San_Pham']) ?>"
                                >

                            <?php else: ?>

                                <span>🐾</span>

                            <?php endif; ?>

                        </div>

                        <div class="thong_tin_gio_hang">

                            <h3>
                                <?= htmlspecialchars(
                                    $sp['Ten_San_Pham']
                                ) ?>
                            </h3>

                            <p class="don_gia">
                                <?= number_format(
                                    $sp['Gia_Ban'],
                                    0, ',', '.'
                                ) ?>đ
                            </p>

                            <div class="bo_dem_so_luong">

                                <button type="button"
                                        class="giam_so_luong">
                                    −
                                </button>

                                <input
                                    type="number"
                                    class="so_luong"
                                    min="1"
                                    value="<?= (int)$sp['So_Luong'] ?>"
                                >

                                <button type="button"
                                        class="tang_so_luong">
                                    +
                                </button>

                            </div>

                        </div>

                        <div class="thanh_tien_gio_hang">

                            <strong class="thanh_tien">

                                <?= number_format(
                                    $sp['Gia_Ban']
                                    * $sp['So_Luong'],
                                    0, ',', '.'
                                ) ?>đ

                            </strong>

                            <button type="button"
                                    class="xoa_san_pham nut_xoa">
                                Xóa
                            </button>

                        </div>

                    </article>

                <?php endforeach; ?>

                <a href="san_pham.php"
                   class="tiep_tuc_mua_sam">
                    ← Tiếp tục mua sắm
                </a>

            </section>

            <aside class="cot_thanh_toan">
<?php require __DIR__ . '/../thanh_phan/voucher.php'; ?>

                <div class="tom_tat_don_hang">

                    <h2>Tóm tắt đơn hàng</h2>

                    <div class="dong_tinh_tien">
                        <span>Sản phẩm đã chọn</span>
                        <strong id="tong_so_luong">0</strong>
                    </div>

                    <div class="dong_tinh_tien">
                        <span>Tạm tính</span>
                        <strong id="tam_tinh">0đ</strong>
                    </div>

                    <div class="dong_tinh_tien">
                        <span>Giảm giá</span>
                        <strong id="tien_giam">0đ</strong>
                    </div>

                    <div class="dong_tinh_tien">
                        <span>Phí vận chuyển</span>
                        <span>Tính khi đặt hàng</span>
                    </div>

                    <hr>

                    <div class="dong_tinh_tien tong_thanh_toan">
                        <span>Tổng tiền hàng</span>
                        <strong id="tong_tien">0đ</strong>
                    </div>

                    <button type="button"
                            id="nut_dat_hang"
                            disabled>
                        Tiến hành đặt hàng
                    </button>

                </div>

            </aside>

        </div>

    <?php endif; ?>

</main>

<footer class="chan_trang_gio_hang">

    <h2>🐾 PET PLANET</h2>

    <p>Đồng hành cùng thú cưng mỗi ngày.</p>

    <p>© <?= date('Y') ?> PET PLANET - Nhóm 6</p>

</footer>

<script src="../js/gio_hang.js"></script>
<script src="../js/voucher.js"></script>
<script src="../js/gio_hang.js?v=203"></script>
<script src="../js/voucher.js?v=203"></script>

</body>
</html>

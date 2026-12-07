<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

if (!isset($_SESSION['nguoi_dung'])) {

    header(
        "Location: ../xu_ly/dang_nhap.php"
    );

    exit;
}

/* =======================
   THỐNG KÊ
======================= */

$tong_san_pham = $ket_noi
->query("
SELECT COUNT(*)
FROM SAN_PHAM
")
->fetchColumn();

$tong_danh_muc = $ket_noi
->query("
SELECT COUNT(*)
FROM DANH_MUC
")
->fetchColumn();

$tong_don_hang = $ket_noi
->query("
SELECT COUNT(*)
FROM DON_HANG
")
->fetchColumn();

$tong_khach_hang = $ket_noi
->query("
SELECT COUNT(*)
FROM NGUOI_DUNG
WHERE Vai_Tro='KhachHang'
")
->fetchColumn();

$tong_ton_kho = $ket_noi
->query("
SELECT IFNULL(
SUM(So_Luong_Ton),0
)
FROM KHO
")
->fetchColumn();

$sap_het_hang = $ket_noi
->query("
SELECT COUNT(*)
FROM KHO
WHERE So_Luong_Ton < 10
")
->fetchColumn();

/* =======================
   SẢN PHẨM MỚI
======================= */

$danh_sach_moi = $ket_noi
->query("
SELECT
Ten_San_Pham,
Gia_Ban

FROM SAN_PHAM

ORDER BY Ma_San_Pham DESC

LIMIT 5
")
->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width,initial-scale=1">

<title>
Trang quản trị
</title>

<link
rel="stylesheet"
href="../css/admin.css">

</head>

<body>

<div class="wrapper">

    <!-- MENU -->

    <div class="menu">

        <div class="menu-box">

            <div class="menu-title">

                Danh mục

            </div>

            <a
            href="dashboard.php"
            class="active">

                Dashboard

            </a>

            <a href="san_pham.php">

                Danh sách sản phẩm

            </a>

            <a href="danh_muc.php">

                Danh mục sản phẩm

            </a>

            <a href="kho.php">

                Kho hàng

            </a>

            <a href="nhap_kho.php">

                Nhập kho

            </a>

            <a href="xuat_kho.php">

                Xuất kho

            </a>

            <a href="giao_dich_kho.php">

                Giao dịch kho

            </a>

            <a href="don_hang.php">

                Đơn hàng

            </a>

            <a href="../giao_dien_chinh/trang_chu.php">

                Quay về trang chủ

            </a>

            <form
                method="POST"
                action="../xu_ly/dang_xuat.php">

                <input
                    type="hidden"
                    name="ma_bao_mat"
                    value="<?= htmlspecialchars(
                    tao_ma_bao_mat()
                    ) ?>">

                <button
                    class="btn-logout"
                    type="submit">

                    Đăng xuất

                </button>

            </form>

        </div>

    </div>

    <!-- CONTENT -->

    <div class="content">

        <div class="page-title">

            <h1>

                Dashboard Quản Trị

            </h1>

            <p>

                Chào mừng đến hệ thống quản lý PET PLANET

            </p>

        </div>

        <!-- THỐNG KÊ -->

        <div class="cards">

            <div class="card">

                <h3>
                    Tổng sản phẩm
                </h3>

                <h2>
                    <?= $tong_san_pham ?>
                </h2>

            </div>

            <div class="card">

                <h3>
                    Danh mục
                </h3>

                <h2>
                    <?= $tong_danh_muc ?>
                </h2>

            </div>

            <div class="card">

                <h3>
                    Đơn hàng
                </h3>

                <h2>
                    <?= $tong_don_hang ?>
                </h2>

            </div>

            <div class="card">

                <h3>
                    Khách hàng
                </h3>

                <h2>
                    <?= $tong_khach_hang ?>
                </h2>

            </div>

        </div>

        <!-- THẺ PHỤ -->

        <div class="cards-bottom">

            <div class="card">

                <h3>

                    Tổng tồn kho

                </h3>

                <h2>

                    <?= $tong_ton_kho ?>

                </h2>

            </div>

            <div class="card">

                <h3>

                    Sản phẩm sắp hết

                </h3>

                <h2>

                    <?= $sap_het_hang ?>

                </h2>

            </div>

        </div>

        <!-- SẢN PHẨM MỚI -->

        <div class="table-box">

            <h2>

                Sản phẩm mới nhất

            </h2>

            <table>

                <thead>

                    <tr>

                        <th>
                            Tên sản phẩm
                        </th>

                        <th>
                            Giá bán
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php
                foreach(
                $danh_sach_moi
                as $sp
                ):
                ?>

                <tr>

                    <td>

                        <?= htmlspecialchars(
                        $sp['Ten_San_Pham']
                        ) ?>

                    </td>

                    <td>

                        <?= number_format(
                        $sp['Gia_Ban']
                        ) ?>

                        đ

                    </td>

                </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- TRUY CẬP NHANH -->

        <div class="quick-actions">

            <a href="kho.php">

                Quản lý kho

            </a>

            <a href="nhap_kho.php">

                Nhập kho

            </a>

            <a href="xuat_kho.php">

                Xuất kho

            </a>

            <a href="don_hang.php">

                Đơn hàng

            </a>

        </div>

    </div>

</div>

</body>

</html>
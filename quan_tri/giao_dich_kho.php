<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

$danh_sach = $ket_noi->query("

SELECT

gdk.Ma_Giao_Dich_Kho,
gdk.Loai_Giao_Dich,
gdk.So_Luong,
gdk.Thoi_Gian,
gdk.Ghi_Chu,

sp.Ten_San_Pham

FROM GIAO_DICH_KHO gdk

INNER JOIN KHO k
ON gdk.Ma_Kho = k.Ma_Kho

INNER JOIN SAN_PHAM sp
ON k.Ma_San_Pham = sp.Ma_San_Pham

ORDER BY
gdk.Thoi_Gian DESC

")->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Giao dịch kho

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

            <a href="dashboard.php">

                Dashboard

            </a>

            <a href="san_pham.php">

                Sản phẩm

            </a>

            <a href="danh_muc.php">

                Danh mục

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

            <a
            href="giao_dich_kho.php"
            class="active">

                Giao dịch kho

            </a>

            <a href="don_hang.php">

                Đơn hàng

            </a>

            <a href="../giao_dien_chinh/trang_chu.php">

                Trang chủ website

            </a>

        </div>

    </div>

    <!-- CONTENT -->

    <div class="content">

        <div class="page-title">

            <h1>

                Lịch sử giao dịch kho

            </h1>

            <p>

                Theo dõi toàn bộ hoạt động nhập và xuất kho

            </p>

        </div>

        <div class="table-box">

            <table>

                <thead>

                    <tr>

                        <th>
                            Mã GD
                        </th>

                        <th>
                            Sản phẩm
                        </th>

                        <th>
                            Loại GD
                        </th>

                        <th>
                            Số lượng
                        </th>

                        <th>
                            Thời gian
                        </th>

                        <th>
                            Ghi chú
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php if(empty($danh_sach)): ?>

                    <tr>

                        <td colspan="6">

                            Chưa có giao dịch.

                        </td>

                    </tr>

                <?php else: ?>

                    <?php
                    foreach(
                    $danh_sach
                    as $gd
                    ):
                    ?>

                    <tr>

                        <td>

                            <?= $gd[
                            'Ma_Giao_Dich_Kho'
                            ] ?>

                        </td>

                        <td>

                            <?= htmlspecialchars(
                            $gd['Ten_San_Pham']
                            ) ?>

                        </td>

                        <td>

                            <?php
                            if(
                            $gd[
                            'Loai_Giao_Dich'
                            ] == 'NHAP'
                            ):
                            ?>

                            <span
                            class="badge con-hang">

                                Nhập kho

                            </span>

                            <?php else: ?>

                            <span
                            class="badge het-hang">

                                Xuất kho

                            </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?= $gd[
                            'So_Luong'
                            ] ?>

                        </td>

                        <td>

                            <?= date(
                            'd/m/Y H:i',
                            strtotime(
                            $gd[
                            'Thoi_Gian'
                            ])
                            ) ?>

                        </td>

                        <td>

                            <?= htmlspecialchars(
                            $gd[
                            'Ghi_Chu'
                            ] ?? ''
                            ) ?>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>

</html>
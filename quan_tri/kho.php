<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

$danh_sach = $ket_noi->query("

SELECT

k.Ma_Kho,
k.So_Luong_Ton,

sp.Ten_San_Pham,
sp.Gia_Ban

FROM KHO k

INNER JOIN SAN_PHAM sp
ON k.Ma_San_Pham = sp.Ma_San_Pham

ORDER BY
sp.Ten_San_Pham

")->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<title>
Kho hàng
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

            <a class="active"
               href="kho.php">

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

        </div>

    </div>

    <!-- CONTENT -->

    <div class="content">

        <div class="page-title">

            <h1>

                Quản lý kho hàng

            </h1>

            <p>

                Theo dõi tình trạng tồn kho sản phẩm

            </p>

        </div>

        <div class="table-box">

            <table>

                <thead>

                <tr>

                    <th>
                        Sản phẩm
                    </th>

                    <th>
                        Giá bán
                    </th>

                    <th>
                        Tồn kho
                    </th>

                    <th>
                        Trạng thái
                    </th>

                </tr>

                </thead>

                <tbody>

                <?php foreach(
                    $danh_sach as $sp
                ): ?>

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

                    <td>

                        <?= $sp[
                        'So_Luong_Ton'
                        ] ?>

                    </td>

                    <td>

                    <?php

                    if(
                    $sp['So_Luong_Ton']
                    == 0
                    ){

                        echo
                        '<span class="badge het-hang">
                        Hết hàng
                        </span>';

                    }

                    elseif(
                    $sp['So_Luong_Ton']
                    < 10
                    ){

                        echo
                        '<span class="badge sap-het">
                        Sắp hết
                        </span>';

                    }

                    else{

                        echo
                        '<span class="badge con-hang">
                        Còn hàng
                        </span>';

                    }

                    ?>

                    </td>

                </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>

</html>
<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

if (!isset($_SESSION['nguoi_dung'])) {

    header(
        "Location: ../xu_ly/dang_nhap.php"
    );

    exit;
}

/* THỐNG KÊ */

$tong_san_pham =
$ket_noi
->query("
SELECT COUNT(*)
FROM SAN_PHAM
")
->fetchColumn();

$tong_danh_muc =
$ket_noi
->query("
SELECT COUNT(*)
FROM DANH_MUC
")
->fetchColumn();

$tong_don_hang =
$ket_noi
->query("
SELECT COUNT(*)
FROM DON_HANG
")
->fetchColumn();

$tong_khach_hang =
$ket_noi
->query("
SELECT COUNT(*)
FROM NGUOI_DUNG
WHERE Vai_Tro='KhachHang'
")
->fetchColumn();

$tong_ton_kho =
$ket_noi
->query("
SELECT IFNULL(
SUM(So_Luong_Ton),0
)
FROM KHO
")
->fetchColumn();

$san_pham_sap_het =
$ket_noi
->query("
SELECT COUNT(*)
FROM KHO
WHERE So_Luong_Ton < 10
")
->fetchColumn();

/* BIỂU ĐỒ DOANH THU */

$du_lieu_bieu_do =
$ket_noi
->query("
SELECT

MONTH(Ngay_Dat) thang,

SUM(Tong_Tien) doanh_thu

FROM DON_HANG

GROUP BY MONTH(Ngay_Dat)

ORDER BY MONTH(Ngay_Dat)

")
->fetchAll();

$labels = [];
$data = [];

foreach(
$du_lieu_bieu_do
as $item
){

    $labels[] =
    "Tháng " . $item['thang'];

    $data[] =
    (float)$item['doanh_thu'];
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>
Dashboard
</title>

<link
rel="stylesheet"
href="../css/admin.css">

<script
src="https://cdn.jsdelivr.net/npm/chart.js">
</script>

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

            <a href="giao_dich_kho.php">
                Giao dịch kho
            </a>

            <a href="don_hang.php">
                Đơn hàng
            </a>

            <a href="../giao_dien_chinh/trang_chu.php">
                Trang chủ website
            </a>

            <form
                action="../xu_ly/dang_xuat.php"
                method="POST">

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

                Tổng quan hệ thống PET PLANET

            </p>

        </div>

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

            <div class="card">

                <h3>
                    Tồn kho
                </h3>

                <h2>
                    <?= $tong_ton_kho ?>
                </h2>

            </div>

            <div class="card">

                <h3>
                    Sắp hết hàng
                </h3>

                <h2>
                    <?= $san_pham_sap_het ?>
                </h2>

            </div>

        </div>

        <!-- BIỂU ĐỒ -->

        <div class="chart-box">

            <h2>

                Doanh thu theo tháng

            </h2>

            <canvas
                id="doanhThuChart">

            </canvas>

        </div>

    </div>

</div>

<script>

new Chart(
document.getElementById(
'doanhThuChart'
),
{
    type:'bar',

    data:{

        labels:
        <?= json_encode(
        $labels
        ) ?>,

        datasets:[
        {

            label:
            'Doanh thu',

            data:
            <?= json_encode(
            $data
            ) ?>,

            backgroundColor:
            '#d4903f'

        }
        ]

    },

    options:{

        indexAxis:'y',

        responsive:true,

        plugins:{

            legend:{

                display:false

            }

        }

    }

});
<div class="activity-box">

    <h2>
        Hoạt động gần đây
    </h2>

    <div class="activity-item">

        Có
        <strong>
            <?= $tong_don_hang ?>
        </strong>

        đơn hàng trong hệ thống

    </div>

    <div class="activity-item">

        Kho hiện đang có

        <strong>
            <?= number_format($tong_ton_kho) ?>
        </strong>

        sản phẩm tồn

    </div>

    <div class="activity-item">

        Có

        <strong>
            <?= $san_pham_sap_het ?>
        </strong>

        sản phẩm cần nhập thêm

    </div>

</div>

</script>

</body>

</html>
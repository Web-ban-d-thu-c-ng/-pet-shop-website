
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// DANH SACH CAC LOAI THU CUNG

$danh_sach_loai = [
    'cho' => [
        'ten' => 'Chó',
        'ten_nhom' => 'Dành cho chó',
        'hinh_anh' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?w=400&fit=crop'
    ],

    'meo' => [
        'ten' => 'Mèo',
        'ten_nhom' => 'Dành cho mèo',
        'hinh_anh' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=400&fit=crop'
    ],

    'chuot' => [
        'ten' => 'Chuột',
        'ten_nhom' => 'Chuột cảnh',
        'hinh_anh' => 'https://images.unsplash.com/photo-1425082661705-1834bfd09dca?w=400&fit=crop'
    ],

    'bo_sat' => [
        'ten' => 'Bò sát',
        'ten_nhom' => 'Bò sát cảnh',
        'hinh_anh' => 'https://images.pexels.com/photos/2364787/pexels-photo-2364787.jpeg?w=400'
    ],

    'chim' => [
        'ten' => 'Chim',
        'ten_nhom' => 'Chim cảnh',
        'hinh_anh' => 'https://images.unsplash.com/photo-1552728089-57bdde30beb3?w=400&fit=crop'
    ]
];

// NHAN DU LIEU LOC SAN PHAM

$loai = $_GET['loai'] ?? '';

if (!is_string($loai) || !isset($danh_sach_loai[$loai])) {
    $loai = '';
}

$ma_danh_muc = max(0, (int)($_GET['danh_muc'] ?? 0));

$ten_loai = $danh_sach_loai[$loai]['ten'] ?? '';

// LAY DANH MUC TU DATABASE

$truy_van_menu = $ket_noi->query(
    "SELECT * FROM DANH_MUC
     ORDER BY Ma_Danh_Muc ASC"
);

$danh_muc_menu = $truy_van_menu->fetchAll();

// LAY DANH SACH SAN PHAM
// HIEN THI CA SAN PHAM DANG KINH DOANH
// VA SAN PHAM NGUNG KINH DOANH

$cau_lenh = "SELECT
                sp.*,
                CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai_Hien_Thi,
                dm.Ten_Danh_Muc
             FROM SAN_PHAM sp
             INNER JOIN DANH_MUC dm
                ON sp.Ma_Danh_Muc = dm.Ma_Danh_Muc
             WHERE 1 = 1";

$tham_so = [];

if ($ten_loai !== '') {

    $cau_lenh .= " AND dm.Ten_Danh_Muc LIKE :ten_loai";

    $tham_so['ten_loai'] = $ten_loai . ' - %';
}

if ($ma_danh_muc > 0) {

    $cau_lenh .= " AND sp.Ma_Danh_Muc = :ma_danh_muc";

    $tham_so['ma_danh_muc'] = $ma_danh_muc;
}

$cau_lenh .= " ORDER BY sp.Ma_San_Pham DESC";

$truy_van = $ket_noi->prepare($cau_lenh);

$truy_van->execute($tham_so);

$danh_sach_san_pham = $truy_van->fetchAll();

// TIEU DE DANH SACH

$tieu_de = 'Tất cả sản phẩm';

if ($ten_loai !== '') {
    $tieu_de = 'Sản phẩm dành cho ' . $ten_loai;
}

if ($ma_danh_muc > 0) {

    foreach ($danh_muc_menu as $dm) {

        if ((int)$dm['Ma_Danh_Muc'] === $ma_danh_muc) {

            $tieu_de = $dm['Ten_Danh_Muc'];

            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">


<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sản phẩm - PET PLANET</title>

    <link rel="stylesheet"
          href="/petshop/css/san_pham.css?v=100">

    <style>

        /* BANNER PET PLANET */

        .banner_luxury {
            position: relative;
            overflow: hidden;
            padding: 28px 6% 45px;
            background: linear-gradient(
                125deg,
                #241b16,
                #38291f,
                #503a2a
            ) !important;
            color: #fff4e6;
            font-family: "Times New Roman", serif;
        }

        .banner_luxury * {
            box-sizing: border-box;
        }

        .khung_banner_luxury {
            position: relative;
            z-index: 2;
            max-width: 1500px;
            margin: auto;
        }

        /* DUONG DAN TRANG */

        .dau_banner_luxury {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #ffffff25;
        }

        .duong_dan_luxury {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
            color: #d4b89b;
        }

        .duong_dan_luxury a {
            color: #d4b89b;
            text-decoration: none;
            transition: 0.3s;
        }

        .duong_dan_luxury a:hover {
            color: white;
        }

        .ma_bo_suu_tap {
            color: #c7a17c;
            font-size: 12px;
            letter-spacing: 3px;
        }

        /* BO CUC HAI COT */

        .bo_cuc_banner_luxury {
            display: grid !important;
            grid-template-columns: 1.15fr 1fr;
            align-items: center;
            gap: 65px;
            padding-top: 35px;
        }

        /* NOI DUNG BEN TRAI */

        .noi_dung_luxury {
            min-width: 0;
            animation: hien_banner_luxury 0.8s ease both;
        }

        .nhan_luxury {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #e5b47e;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .nhan_luxury i {
            display: block;
            width: 45px;
            height: 1px;
            background: #e5b47e;
        }

        .noi_dung_luxury h1 {
            font-size: clamp(45px, 5vw, 85px);
            font-weight: normal;
            line-height: 1.05;
            letter-spacing: -2px;
            margin: 25px 0;
            color: #fff4e6;
        }

        .noi_dung_luxury h1 span {
            display: block;
            color: #e5b47e;
            font-style: italic;
        }

        .noi_dung_luxury p {
            max-width: 580px;
            font-size: 21px;
            line-height: 1.8;
            color: #d6c3b1;
            margin: 20px 0 30px;
        }

        /* THONG TIN THUONG HIEU */

        .thong_ke_luxury {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-top: 35px;
            padding-top: 25px;
            border-top: 1px solid #ffffff25;
        }

        .thong_ke_luxury > div {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-right: 20px;
            border-right: 1px solid #ffffff25;
        }

        .thong_ke_luxury > div:last-child {
            border-right: none;
            padding-right: 0;
        }

        .thong_ke_luxury strong {
            color: #e5b47e;
            font-size: 32px;
            font-weight: normal;
        }

        .thong_ke_luxury span {
            color: #c6b19d;
            font-size: 15px;
        }

        /* HINH ANH BEN PHAI */

        .khu_vuc_anh_luxury {
            position: relative;
            min-width: 0;
            padding: 10px 15px 0 0;
            animation: hien_banner_luxury 1s ease both;
        }

        .vien_anh_luxury {
            position: absolute;
            top: -5px;
            right: 0;
            width: 85%;
            height: calc(100% - 45px);
            border: 1px solid #c79b69;
            border-radius: 180px 180px 15px 15px;
            pointer-events: none;
        }

        .khung_anh_luxury {
            position: relative;
            width: 100%;
            height: 410px;
            overflow: hidden;
            border-radius: 180px 180px 12px 12px;
            background: #8b6a4c;
            box-shadow: 0 20px 45px #00000025;
        }

        .khung_anh_luxury img {
            display: block;
            width: 100% !important;
            height: 100% !important;
            max-width: 100%;
            object-fit: cover !important;
            object-position: center;
            transition: transform 0.8s ease;
        }

        .khung_anh_luxury:hover img {
            transform: scale(1.07);
        }

        /* LOP PHU HINH ANH */

        .lop_phu_anh {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to top,
                #21160fe0,
                transparent 65%
            );
            pointer-events: none;
        }

        .noi_dung_tren_anh {
            position: absolute;
            bottom: 28px;
            left: 30px;
            right: 25px;
            color: white;
        }

        .noi_dung_tren_anh span {
            font-size: 11px;
            color: #efd0ad;
            letter-spacing: 3px;
        }

        .noi_dung_tren_anh h3 {
            font-size: 35px;
            font-style: italic;
            font-weight: normal;
            margin: 10px 0;
            color: white;
        }

        .noi_dung_tren_anh p {
            font-size: 16px;
            color: #e5d3c0;
            margin: 0;
        }

        /* HUY HIEU PET PLANET */

        .huy_hieu_luxury {
            position: absolute;
            top: 25px;
            right: -10px;
            width: 105px;
            height: 105px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #e5b47e;
            border: 5px double #493426;
            border-radius: 50%;
            color: #493426;
            box-shadow: 0 8px 25px #00000030;
            transform: rotate(10deg);
            transition: transform 0.4s ease;
        }

        .huy_hieu_luxury:hover {
            transform: rotate(0deg);
        }

        .huy_hieu_luxury strong {
            font-size: 36px;
            line-height: 1.1;
        }

        .huy_hieu_luxury span {
            font-size: 10px;
            letter-spacing: 2px;
        }

        /* CHU DUOI HINH ANH */

        .chu_duoi_anh {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding-top: 18px;
            color: #c7a17c;
            font-size: 11px;
            letter-spacing: 2px;
        }

        /* HOA TIET TRANG TRI */

        .vong_tron_trang_tri {
            position: absolute;
            width: 750px;
            height: 750px;
            right: -200px;
            top: -300px;
            border: 1px solid #ffffff09;
            border-radius: 50%;
            box-shadow:
                0 0 0 60px #ffffff03,
                0 0 0 120px #ffffff03;
            pointer-events: none;
        }

        .chu_trang_tri {
            position: absolute;
            bottom: -40px;
            left: -20px;
            font-size: clamp(100px, 15vw, 250px);
            font-weight: bold;
            white-space: nowrap;
            color: #ffffff04;
            pointer-events: none;
        }

        /* THANH THUONG HIEU */

        .thanh_thuong_hieu_luxury {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0;
            padding: 23px 6%;
            background: linear-gradient(
                90deg,
                #f0dfc9,
                #ead3b5,
                #f0dfc9
            );
            border-bottom: 1px solid #d6b58e;
            font-family: "Times New Roman", serif;
        }

        .thanh_thuong_hieu_luxury span {
            display: block;
            text-align: center;
            color: #60452f;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 3px;
            padding: 8px 12px;
            border-right: 1px solid #b99570;
            transition: color 0.3s ease;
        }

        .thanh_thuong_hieu_luxury span:last-child {
            border-right: none;
        }

        .thanh_thuong_hieu_luxury span:hover {
            color: #c77a2d;
        }

        /* HIEU UNG XUAT HIEN */

        @keyframes hien_banner_luxury {

            from {
                opacity: 0;
                transform: translateY(25px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }

        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {

            .bo_cuc_banner_luxury {
                gap: 35px;
            }

            .thong_ke_luxury {
                gap: 15px;
            }

            .thong_ke_luxury > div {
                padding-right: 10px;
            }

            .thong_ke_luxury strong {
                font-size: 27px;
            }

            .khung_anh_luxury {
                height: 380px;
            }

        }

        @media (max-width: 800px) {

            .banner_luxury {
                padding: 25px 5% 35px;
            }

            .bo_cuc_banner_luxury {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .ma_bo_suu_tap {
                display: none;
            }

            .noi_dung_luxury h1 {
                font-size: 58px;
            }

            .khung_anh_luxury {
                height: 400px;
            }

        }

        @media (max-width: 500px) {

            .noi_dung_luxury h1 {
                font-size: 48px;
            }

            .noi_dung_luxury p {
                font-size: 17px;
            }

            .nhan_luxury {
                font-size: 10px;
                letter-spacing: 1px;
            }

            .nhan_luxury i {
                width: 25px;
            }

            .khung_anh_luxury {
                height: 300px;
                border-radius: 120px 120px 12px 12px;
            }

            .vien_anh_luxury {
                border-radius: 120px 120px 12px 12px;
            }

            .thong_ke_luxury {
                gap: 10px;
            }

            .thong_ke_luxury strong {
                font-size: 23px;
            }

            .thong_ke_luxury span {
                font-size: 13px;
            }

            .huy_hieu_luxury {
                width: 80px;
                height: 80px;
                right: 0;
            }

            .huy_hieu_luxury strong {
                font-size: 26px;
            }

            .huy_hieu_luxury span {
                font-size: 8px;
            }

            .noi_dung_tren_anh {
                left: 20px;
                bottom: 20px;
            }

            .noi_dung_tren_anh h3 {
                font-size: 27px;
            }

            .chu_duoi_anh {
                font-size: 9px;
                letter-spacing: 1px;
            }

            .thanh_thuong_hieu_luxury {
                padding: 18px 2%;
            }

            .thanh_thuong_hieu_luxury span {
                font-size: 11px;
                letter-spacing: 1px;
                padding: 8px 4px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .noi_dung_luxury,
            .khu_vuc_anh_luxury {
                animation: none;
            }

            .khung_anh_luxury img,
            .huy_hieu_luxury {
                transition: none;
            }

        }

/* THU NHO BANNER PET PLANET */

.banner_luxury {
    padding: 25px 6% 25px;
}

/* BO CUC HAI COT */

.bo_cuc_banner_luxury {
    grid-template-columns: 1.2fr 1fr;
    gap: 50px;
    padding-top: 0;
    align-items: center;
}

/* TIEU DE */

.noi_dung_luxury h1 {
    font-size: clamp(36px, 3.5vw, 58px);
    line-height: 1.05;
    margin: 15px 0;
}

/* DONG CHU THUONG HIEU */

.nhan_luxury {
    font-size: 11px;
    letter-spacing: 2px;
}

/* NOI DUNG MO TA */

.noi_dung_luxury p {
    font-size: 17px;
    line-height: 1.6;
    margin: 12px 0 18px;
}

/* THONG TIN THUONG HIEU */

.thong_ke_luxury {
    margin-top: 18px;
    padding-top: 15px;
    gap: 15px;
}

.thong_ke_luxury strong {
    font-size: 25px;
}

.thong_ke_luxury span {
    font-size: 13px;
}

/* THU NHO HINH ANH */

.khung_anh_luxury {
    height: 280px;
    border-radius: 130px 130px 12px 12px;
}

.vien_anh_luxury {
    border-radius: 130px 130px 12px 12px;
}

.khung_anh_luxury img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}

/* THU NHO HUY HIEU */

.huy_hieu_luxury {
    width: 80px;
    height: 80px;
    top: 15px;
}

.huy_hieu_luxury strong {
    font-size: 26px;
}

.huy_hieu_luxury span {
    font-size: 8px;
}

/* CHU TREN HINH ANH */

.noi_dung_tren_anh {
    bottom: 18px;
    left: 25px;
}

.noi_dung_tren_anh h3 {
    font-size: 27px;
    margin: 6px 0;
}

.noi_dung_tren_anh p {
    font-size: 14px;
}

.chu_duoi_anh {
    padding-top: 10px;
    font-size: 10px;
}

/* THU NHO THANH THUONG HIEU */

.thanh_thuong_hieu_luxury {
    padding: 12px 6%;
}

.thanh_thuong_hieu_luxury span {
    font-size: 14px;
    letter-spacing: 2px;
    padding: 6px 10px;
}

/* GIAO DIEN DIEN THOAI */

@media (max-width: 800px) {
    .bo_cuc_banner_luxury {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .banner_luxury {
        padding: 20px 5%;
    }

    .khung_anh_luxury {
        height: 250px;
    }

    .thanh_thuong_hieu_luxury span {
        font-size: 11px;
        letter-spacing: 0.5px;
        padding: 5px 2px;
    }
}

/* TRANG THAI SAN PHAM NGUNG KINH DOANH */

.san_pham_ngung_kinh_doanh {
    display: flex;
    flex-direction: column;
    gap: 9px;
    margin-top: 10px;
}

.nhan_ngung_kinh_doanh {
    display: inline-block;
    width: fit-content;
    padding: 6px 10px;
    border-radius: 6px;
    background: #fff0ed;
    color: #bd5145;
    font-size: 12px;
    font-weight: 600;
}

.nut_san_pham_ngung {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd5ce;
    border-radius: 8px;
    background: #eeeeee;
    color: #888888;
    cursor: not-allowed;
    font-size: 12px;
}

    </style>

</head>


<body>

<!-- THANH DIEU HUONG -->

<header class="dau_trang_san_pham">

    <a href="trang_chu.php"
       class="logo_san_pham">

        🐾 PET <span>PLANET</span>

    </a>

    <nav>

        <a href="trang_chu.php">
            Trang chủ
        </a>

        <a href="san_pham.php">
            Sản phẩm
        </a>

        <a href="gio_hang.php"
           class="nut_gio_hang_sp">

            🛒 Giỏ hàng

        </a>

    </nav>

</header>


<!-- =================================
     BANNER SAN PHAM PET PLANET
================================== -->

<section class="banner_luxury">

    <!-- HOA TIET TRANG TRI -->

    <div class="vong_tron_trang_tri"></div>

    <div class="chu_trang_tri">
        PET PLANET
    </div>

    <div class="khung_banner_luxury">



        </div>

        <!-- NOI DUNG CHINH -->

        <div class="bo_cuc_banner_luxury">

            <!-- PHAN CHU BEN TRAI -->

            <div class="noi_dung_luxury">


                <h1>

                    Khám phá

                    <span>sản phẩm.</span>

                </h1>

                <p>
                    Một thế giới dành riêng cho những
                    người bạn nhỏ. Nơi mỗi lựa chọn
                    đều bắt đầu từ yêu thương.
                    PET PLANET đồng hành cùng bạn
                    trong từng khoảnh khắc chăm sóc
                    thú cưng mỗi ngày.
                </p>

                <!-- THONG TIN THUONG HIEU -->

                <div class="thong_ke_luxury">

                    <div>

                        <strong>05</strong>

                        <span>Nhóm thú cưng</span>

                    </div>

                    <div>

                        <strong>24/7</strong>

                        <span>Mua sắm trực tuyến</span>

                    </div>

                    <div>

                        <strong>Pet Care</strong>

                        <span>Chăm sóc mỗi ngày</span>

                    </div>

                </div>

            </div>

            <!-- HINH ANH BEN PHAI -->

            <div class="khu_vuc_anh_luxury">

                <div class="vien_anh_luxury"></div>

                <div class="khung_anh_luxury">

                    <img
                        src="https://images.unsplash.com/photo-1450778869180-41d0601e046e?w=1200&fit=crop"
                        alt="Thế giới thú cưng PET PLANET"
                    >

                    <div class="lop_phu_anh"></div>

                    <div class="noi_dung_tren_anh">

                        

                        <p>
                            Every pet deserves love.
                        </p>

                    </div>

                </div>

                <!-- HUY HIEU THUONG HIEU -->

                <div class="huy_hieu_luxury">

                    <span>LOVE</span>

                    <strong>PP</strong>

                    <span>PET CARE</span>

                </div>

                <!-- CHU DUOI HINH ANH -->

                <div class="chu_duoi_anh">

                    
                    <span>
                        PET PLANET
                    </span>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- =================================
     THANH THUONG HIEU
================================== -->

<div class="thanh_thuong_hieu_luxury">

    <span>DINH DƯỠNG</span>

    <span>CHĂM SÓC</span>

    <span>PHỤ KIỆN</span>

    <span>YÊU THƯƠNG</span>

</div>


<main class="khung_trang_san_pham">

    <!-- THANH CHON LOAI THU CUNG -->

    <div class="thanh_loai_thu_cung">

        <a href="san_pham.php"
           class="<?= $loai === '' && $ma_danh_muc === 0 ? 'dang_chon' : '' ?>">

            <span class="bieu_tuong_tat_ca">
                🐾
            </span>

            Tất cả

        </a>

        <?php foreach ($danh_sach_loai as $ma => $thu_cung): ?>

            <a href="san_pham.php?loai=<?= urlencode($ma) ?>"

               class="<?= $loai === $ma ? 'dang_chon' : '' ?>">

                <img
                    src="<?= htmlspecialchars($thu_cung['hinh_anh']) ?>"
                    alt="<?= htmlspecialchars($thu_cung['ten']) ?>"
                    class="anh_loai_thu_cung"
                    width="110"
                    height="110"
                    style="width:110px;height:110px;max-width:100%;object-fit:cover;border-radius:50%;"
                >

                <?= htmlspecialchars($thu_cung['ten']) ?>

            </a>

        <?php endforeach; ?>

    </div>

    <!-- BO CUC TRANG SAN PHAM -->

    <div class="bo_cuc_san_pham">

        <!-- MENU DANH MUC BEN TRAI -->

        <aside class="menu_danh_muc_sp">

            <h2>☰ Danh mục</h2>

            <a href="san_pham.php"

               class="tat_ca_san_pham <?= $loai === '' && $ma_danh_muc === 0 ? 'dang_chon' : '' ?>">

                Tất cả sản phẩm

            </a>

            <?php foreach ($danh_sach_loai as $ma_loai => $nhom): ?>

                <details class="nhom_danh_muc"

                    <?= $loai === $ma_loai ? 'open' : '' ?>>

                    <summary class="ten_nhom_danh_muc">

                        <?= htmlspecialchars($nhom['ten_nhom']) ?>

                        <span class="mui_ten_danh_muc"></span>

                    </summary>

                    <div class="danh_muc_cap_con">

                        <a href="san_pham.php?loai=<?= urlencode($ma_loai) ?>"

                           class="<?= $loai === $ma_loai && $ma_danh_muc === 0 ? 'dang_chon' : '' ?>">

                            Xem tất cả

                        </a>

                        <?php foreach ($danh_muc_menu as $dm): ?>

                            <?php

                            $tien_to = $nhom['ten'] . ' - ';

                            $ten_dm = $dm['Ten_Danh_Muc'];

                            if (strpos($ten_dm, $tien_to) !== 0) {
                                continue;
                            }

                            $ten_hien_thi = substr(
                                $ten_dm,
                                strlen($tien_to)
                            );

                            ?>

                            <a href="san_pham.php?loai=<?= urlencode($ma_loai) ?>&amp;danh_muc=<?= (int)$dm['Ma_Danh_Muc'] ?>"

                               class="<?= $ma_danh_muc === (int)$dm['Ma_Danh_Muc'] ? 'dang_chon' : '' ?>">

                                <?= htmlspecialchars($ten_hien_thi) ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </details>

            <?php endforeach; ?>

        </aside>

        <!-- NOI DUNG SAN PHAM -->

        <section class="noi_dung_san_pham">

            <div class="tieu_de_danh_sach">

                <h2>

                    <?= htmlspecialchars($tieu_de) ?>

                </h2>

                <p>

                    Tìm thấy <?= count($danh_sach_san_pham) ?> sản phẩm

                </p>

            </div>

            <?php if (empty($danh_sach_san_pham)): ?>

                <div class="san_pham_trong">

                    <span>📦</span>

                    <h3>Chưa có sản phẩm</h3>

                    <p>
                        Sản phẩm thuộc danh mục này
                        đang được cập nhật.
                    </p>

                    <a href="san_pham.php">
                        Xem tất cả sản phẩm
                    </a>

                </div>

            <?php else: ?>

                <div class="luoi_san_pham_moi">

                    <?php foreach ($danh_sach_san_pham as $san_pham): ?>

                        <?php

                        $hinh_anh = $san_pham['Hinh_Anh'] ?? '';

                        if (preg_match('~^https://~i', $hinh_anh)) {

                            $duong_dan_anh = $hinh_anh;

                        } else {

                            $duong_dan_anh = '/petshop/img/' .
                                rawurlencode(basename($hinh_anh));
                        }

                        ?>

                        <article class="the_san_pham_moi">

                            <!-- HINH ANH SAN PHAM -->

                            <div class="khung_anh_san_pham">

                                <span class="anh_thay_the">
                                    🐾
                                </span>

                                <?php if ($hinh_anh !== ''): ?>

                                    <img

                                        src="<?= htmlspecialchars($duong_dan_anh) ?>"

                                        alt="<?= htmlspecialchars($san_pham['Ten_San_Pham']) ?>"

                                        loading="lazy"

                                        onerror="this.style.display='none'"

                                    >

                                <?php endif; ?>

                            </div>

                            <!-- THONG TIN SAN PHAM -->

                            <div class="chi_tiet_san_pham">

                                <span class="nhan_danh_muc">

                                    <?= htmlspecialchars($san_pham['Ten_Danh_Muc']) ?>

                                </span>

                                <h3>

                                    <?= htmlspecialchars($san_pham['Ten_San_Pham']) ?>

                                </h3>

                                <p class="mo_ta_san_pham">

                                    <?= htmlspecialchars($san_pham['Mo_Ta'] ?? '') ?>

                                </p>

                                <div class="gia_ban">

                                    <?= number_format($san_pham['Gia_Ban'], 0, ',', '.') ?> đ

                                </div>

                                <!-- THEM VAO GIO HANG NEU SAN PHAM DANG KINH DOANH -->

                                <?php if ((int)$san_pham['Trang_Thai_Hien_Thi'] === 1): ?>

                                    <form method="POST"
                                          action="/petshop/xu_ly/xu_ly_gio_hang.php">

                                        <input type="hidden"
                                               name="ma_bao_mat"
                                               value="<?= htmlspecialchars(tao_ma_bao_mat()) ?>">

                                        <input type="hidden"
                                               name="hanh_dong"
                                               value="them">

                                        <input type="hidden"
                                               name="ma_san_pham"
                                               value="<?= (int)$san_pham['Ma_San_Pham'] ?>">

                                        <input type="hidden"
                                               name="so_luong"
                                               value="1">

                                        <button type="submit"
                                                class="nut_them_gio_hang">

                                            🛒 Thêm vào giỏ hàng

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <!-- SAN PHAM NGUNG KINH DOANH -->

                                    <div class="san_pham_ngung_kinh_doanh">

                                        <span class="nhan_ngung_kinh_doanh">
                                            Ngừng kinh doanh
                                        </span>

                                        <button type="button"
                                                class="nut_san_pham_ngung"
                                                disabled>

                                            Hiện không thể thêm vào giỏ hàng

                                        </button>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

<!-- CHAN TRANG -->

<footer class="chan_trang_san_pham">

    <h2>🐾 PET PLANET</h2>

    <p>
        Đồng hành cùng thú cưng mỗi ngày.
    </p>

    <p>
        © <?= date('Y') ?> PET PLANET - Nhóm 6
    </p>

</footer>


<!-- HIEU UNG CLICK MO DANH MUC -->

<script>

const cac_nhom = document.querySelectorAll('.nhom_danh_muc');

cac_nhom.forEach(function(nhom) {

    nhom.addEventListener('toggle', function() {

        if (nhom.open) {

            cac_nhom.forEach(function(nhom_khac) {

                if (nhom_khac !== nhom) {

                    nhom_khac.open = false;

                }

            });

        }

    });

});

</script>


</body>
</html>

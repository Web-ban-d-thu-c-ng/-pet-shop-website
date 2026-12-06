
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// Lấy thông báo sau khi thêm sản phẩm
$thong_bao_gio_hang = lay_thong_bao('thanh_cong');
$thong_bao_loi_gio_hang = lay_thong_bao('loi');

// Danh sách loại thú cưng
$danh_sach_loai = [
    'cho' => ['ten' => 'Chó', 'bieu_tuong' => '🐶'],
    'meo' => ['ten' => 'Mèo', 'bieu_tuong' => '🐱'],
    'chuot' => ['ten' => 'Chuột', 'bieu_tuong' => '🐹'],
    'bo_sat' => ['ten' => 'Bò sát', 'bieu_tuong' => '🦎'],
    'chim' => ['ten' => 'Chim', 'bieu_tuong' => '🦜']
];

// Lấy loại thú cưng từ URL
$loai = $_GET['loai'] ?? '';

if (!is_string($loai) || !isset($danh_sach_loai[$loai])) {
    $loai = '';
}

$ma_danh_muc = (int)($_GET['danh_muc'] ?? 0);
$ten_loai = $danh_sach_loai[$loai]['ten'] ?? '';

// ========================================
// TRUY VẤN DANH MỤC
// ========================================
$cau_lenh = "SELECT * FROM DANH_MUC WHERE 1 = 1";
$tham_so = [];

if ($ten_loai !== '') {
    $cau_lenh .= " AND Ten_Danh_Muc LIKE :ten_loai";
    $tham_so['ten_loai'] = $ten_loai . ' - %';
} else {
    $cau_lenh .= " AND Ten_Danh_Muc LIKE '% - %'";
}

$cau_lenh .= " ORDER BY Ma_Danh_Muc ASC";

$truy_van = $ket_noi->prepare($cau_lenh);
$truy_van->execute($tham_so);

$danh_sach_danh_muc = $truy_van->fetchAll();

// ========================================
// TRUY VẤN SẢN PHẨM
// ========================================
$cau_lenh = "SELECT sp.*, dm.Ten_Danh_Muc
             FROM SAN_PHAM sp
             INNER JOIN DANH_MUC dm
                ON sp.Ma_Danh_Muc = dm.Ma_Danh_Muc
             WHERE CAST(sp.Trang_Thai AS UNSIGNED) = 1";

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

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Sản phẩm - PET PLANET</title>

    <link rel="stylesheet" href="/petshop/css/giao_dien.css">
    <link rel="stylesheet" href="/petshop/css/san_pham.css">

    <style>
        /* THÔNG BÁO AJAX */
        .thong_bao_ajax {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 99999;
            width: calc(100% - 40px);
            max-width: 380px;
            padding: 16px 20px;
            border-radius: 10px;
            font-family: "Times New Roman", serif;
            font-size: 17px;
            font-weight: bold;
            line-height: 1.5;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
            display: none;
        }

        .thong_bao_ajax.thanh_cong {
            display: block;
            background: #eaf8ef;
            color: #25834b;
            border: 1px solid #c8ecd3;
        }

        .thong_bao_ajax.loi {
            display: block;
            background: #fff0ed;
            color: #c0392b;
            border: 1px solid #ffd4cc;
        }

        .form_them_gio_hang button:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        @media (max-width: 600px) {
            .thong_bao_ajax {
                top: 12px;
                right: 12px;
                width: calc(100% - 24px);
                font-size: 15px;
            }
        }
    </style>

</head>

<body>

<header class="dau_trang_san_pham">

    <a href="trang_chu.php" class="logo_san_pham">
        🐾 PET <span>PLANET</span>
    </a>

    <nav>

        <a href="trang_chu.php">
            Trang chủ
        </a>

        <a href="san_pham.php">
            Sản phẩm
        </a>

        <a href="gio_hang.php" class="nut_gio_hang_sp">
            🛒 Giỏ hàng
        </a>

    </nav>

</header>

<section class="banner_san_pham">

    <span>THẾ GIỚI THÚ CƯNG PET PLANET</span>

    <h1>Khám phá sản phẩm</h1>

    <p>
        Mọi điều thú cưng cần,
        PET PLANET đều có.
    </p>

</section>

<main class="khung_trang_san_pham">

    <!-- HIỂN THỊ THÔNG BÁO TỪ FORM POST THÔNG THƯỜNG -->
    <?php if ($thong_bao_gio_hang || $thong_bao_loi_gio_hang): ?>

        <div style="margin-bottom:20px;">

            <?php if ($thong_bao_gio_hang): ?>

                <div style="
                    padding:15px 20px;
                    border-radius:10px;
                    background:#eaf8ef;
                    color:#25834b;
                    border:1px solid #c8ecd3;
                    font-weight:bold;
                    margin-bottom:10px;
                ">
                    ✓ <?= xu_ly_du_lieu($thong_bao_gio_hang) ?>
                </div>

            <?php endif; ?>

            <?php if ($thong_bao_loi_gio_hang): ?>

                <div style="
                    padding:15px 20px;
                    border-radius:10px;
                    background:#fff0ed;
                    color:#c0392b;
                    border:1px solid #ffd4cc;
                ">
                    <?= xu_ly_du_lieu($thong_bao_loi_gio_hang) ?>
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- LỌC LOẠI THÚ CƯNG -->
    <div class="thanh_loai_thu_cung">

        <a href="san_pham.php"
           class="<?= $loai === '' ? 'dang_chon' : '' ?>">

            <span>🐾</span>
            Tất cả

        </a>

        <?php foreach ($danh_sach_loai as $ma => $thu_cung): ?>

            <a href="san_pham.php?loai=<?= urlencode($ma) ?>"
               class="<?= $loai === $ma ? 'dang_chon' : '' ?>">

                <span>
                    <?= $thu_cung['bieu_tuong'] ?>
                </span>

                <?= xu_ly_du_lieu($thu_cung['ten']) ?>

            </a>

        <?php endforeach; ?>

    </div>

    <div class="bo_cuc_san_pham">

        <!-- MENU DANH MỤC -->
        <aside class="menu_danh_muc_sp">

            <h2>☰ Danh mục</h2>

            <a href="san_pham.php?loai=<?= urlencode($loai) ?>"
               class="<?= $ma_danh_muc === 0 ? 'dang_chon' : '' ?>">

                Tất cả sản phẩm

            </a>

            <?php foreach ($danh_sach_danh_muc as $danh_muc): ?>

                <a href="san_pham.php?loai=<?= urlencode($loai) ?>&amp;danh_muc=<?= (int)$danh_muc['Ma_Danh_Muc'] ?>"
                   class="<?= $ma_danh_muc === (int)$danh_muc['Ma_Danh_Muc'] ? 'dang_chon' : '' ?>">

                    <?php

                    $ten_danh_muc = $danh_muc['Ten_Danh_Muc'];

                    if ($ten_loai !== '') {
                        $ten_danh_muc = str_replace(
                            $ten_loai . ' - ',
                            '',
                            $ten_danh_muc
                        );
                    }

                    echo xu_ly_du_lieu($ten_danh_muc);

                    ?>

                </a>

            <?php endforeach; ?>

        </aside>

        <!-- DANH SÁCH SẢN PHẨM -->
        <section class="noi_dung_san_pham">

            <div class="tieu_de_danh_sach">

                <h2>
                    <?= $ten_loai !== ''
                        ? 'Sản phẩm dành cho ' . xu_ly_du_lieu($ten_loai)
                        : 'Tất cả sản phẩm' ?>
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

                        if (preg_match('~^https?://~i', $hinh_anh)) {

                            $duong_dan_anh = $hinh_anh;

                        } elseif ($hinh_anh !== '') {

                            $duong_dan_anh = '/petshop/img/' .
                                rawurlencode(basename($hinh_anh));

                        } else {

                            $duong_dan_anh = '/petshop/img/no-image.png';

                        }

                        ?>

                        <article class="the_san_pham_moi">

                            <div class="khung_anh_san_pham">

                                <span class="anh_thay_the">🐾</span>

                                <?php if ($hinh_anh !== ''): ?>

                                    <img
                                        src="<?= xu_ly_du_lieu($duong_dan_anh) ?>"
                                        alt="<?= xu_ly_du_lieu($san_pham['Ten_San_Pham']) ?>"
                                        loading="lazy"
                                        onerror="this.style.display='none'">

                                <?php endif; ?>

                            </div>

                            <div class="chi_tiet_san_pham">

                                <span class="nhan_danh_muc">

                                    <?= xu_ly_du_lieu($san_pham['Ten_Danh_Muc']) ?>

                                </span>

                                <h3>

                                    <?= xu_ly_du_lieu($san_pham['Ten_San_Pham']) ?>

                                </h3>

                                <p class="mo_ta_san_pham">

                                    <?= xu_ly_du_lieu($san_pham['Mo_Ta'] ?? '') ?>

                                </p>

                                <div class="gia_ban">

                                    <?= number_format(
                                        (float)$san_pham['Gia_Ban'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ

                                </div>

                                <!-- FORM THÊM SẢN PHẨM -->
                                <form
                                    method="POST"
                                    action="/petshop/xu_ly/xu_ly_gio_hang.php"
                                    class="form_them_gio_hang"
                                >

                                    <input
                                        type="hidden"
                                        name="ma_bao_mat"
                                        value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="hanh_dong"
                                        value="them"
                                    >

                                    <input
                                        type="hidden"
                                        name="ma_san_pham"
                                        value="<?= (int)$san_pham['Ma_San_Pham'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="nut_them_gio_hang"
                                    >
                                        🛒 Thêm vào giỏ hàng
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>

<footer class="chan_trang_san_pham">

    <h2>🐾 PET PLANET</h2>

    <p>Đồng hành cùng thú cưng mỗi ngày.</p>

    <p>
        © <?= date('Y') ?> PET PLANET - Nhóm 6
    </p>

</footer>

<!-- THÔNG BÁO AJAX -->
<div
    id="thong_bao_ajax"
    class="thong_bao_ajax"
    role="status"
    aria-live="polite"
></div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const hopThongBao = document.getElementById(
        'thong_bao_ajax'
    );

    let boDemThongBao = null;

    // Hiển thị thông báo
    function hienThiThongBao(noiDung, thanhCong = true) {

        if (!hopThongBao) return;

        clearTimeout(boDemThongBao);

        hopThongBao.textContent = (
            thanhCong ? '✓ ' : '! '
        ) + noiDung;

        hopThongBao.className = thanhCong
            ? 'thong_bao_ajax thanh_cong'
            : 'thong_bao_ajax loi';

        boDemThongBao = setTimeout(function () {
            hopThongBao.className = 'thong_bao_ajax';
        }, 3000);
    }

    // Bắt sự kiện gửi form thêm giỏ hàng
    document.addEventListener('submit', async function (event) {

        const form = event.target.closest(
            '.form_them_gio_hang'
        );

        // Không phải form thêm giỏ hàng thì bỏ qua
        if (!form) return;

        // Ngăn trình duyệt tải lại trang
        event.preventDefault();

        const nut = form.querySelector(
            'button[type="submit"]'
        );

        if (!nut || nut.disabled) return;

        const noiDungCu = nut.innerHTML;

        // Khóa nút tránh nhấn nhiều lần
        nut.disabled = true;
        nut.textContent = 'Đang thêm...';

        try {

            const phanHoi = await fetch(form.action, {

                method: 'POST',

                body: new FormData(form),

                credentials: 'same-origin',

                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }

            });

            const ketQua = await phanHoi.json();

            // Kiểm tra kết quả từ PHP
            if (!phanHoi.ok || !ketQua.thanh_cong) {

                throw new Error(
                    ketQua.thong_bao ||
                    'Không thể thêm sản phẩm vào giỏ hàng!'
                );
            }

            // Hiển thị thông báo thành công
            hienThiThongBao(
                ketQua.thong_bao,
                true
            );

        } catch (loi) {

            // Hiển thị thông báo lỗi
            hienThiThongBao(
                loi.message || 'Có lỗi xảy ra. Vui lòng thử lại!',
                false
            );

        } finally {

            // Mở lại nút sau khi hoàn tất
            nut.disabled = false;
            nut.innerHTML = noiDungCu;

        }

    });

});
</script>

</body>
</html>

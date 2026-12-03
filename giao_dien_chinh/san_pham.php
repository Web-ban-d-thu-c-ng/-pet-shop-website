
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';


$danh_sach_loai = [
    'cho' => ['ten' => 'Chó', 'bieu_tuong' => '🐶'],
    'meo' => ['ten' => 'Mèo', 'bieu_tuong' => '🐱'],
    'chuot' => ['ten' => 'Chuột', 'bieu_tuong' => '🐹'],
    'bo_sat' => ['ten' => 'Bò sát', 'bieu_tuong' => '🦎'],
    'chim' => ['ten' => 'Chim', 'bieu_tuong' => '🦜']
];


$loai = $_GET['loai'] ?? '';

if (!is_string($loai) || !isset($danh_sach_loai[$loai])) {
    $loai = '';
}

$ma_danh_muc = (int)($_GET['danh_muc'] ?? 0);
$ten_loai = $danh_sach_loai[$loai]['ten'] ?? '';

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
</head>

<body>



<header class="dau_trang_san_pham">

    <a href="trang_chu.php" class="logo_san_pham">
        🐾 PET <span>PLANET</span>
    </a>

    <nav>
        <a href="trang_chu.php">Trang chủ</a>
        <a href="san_pham.php">Sản phẩm</a>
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


    <div class="thanh_loai_thu_cung">

        <a href="san_pham.php"
           class="<?= $loai === '' ? 'dang_chon' : '' ?>">

            <span>🐾</span>
            Tất cả

        </a>

        <?php foreach ($danh_sach_loai as $ma => $thu_cung): ?>

            <a href="san_pham.php?loai=<?= urlencode($ma) ?>"
               class="<?= $loai === $ma ? 'dang_chon' : '' ?>">

                <span><?= $thu_cung['bieu_tuong'] ?></span>

                <?= htmlspecialchars($thu_cung['ten']) ?>

            </a>

        <?php endforeach; ?>

    </div>

    <div class="bo_cuc_san_pham">

     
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

                    echo htmlspecialchars($ten_danh_muc);
                    ?>

                </a>

            <?php endforeach; ?>

        </aside>


        <section class="noi_dung_san_pham">

            <div class="tieu_de_danh_sach">

                <h2>
                    <?= $ten_loai !== ''
                        ? 'Sản phẩm dành cho ' . htmlspecialchars($ten_loai)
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

                        if (preg_match('~^https://~i', $hinh_anh)) {
                            $duong_dan_anh = $hinh_anh;
                        } else {
                            $duong_dan_anh = '/petshop/img/' .
                                rawurlencode(basename($hinh_anh));
                        }
                        ?>

                        <article class="the_san_pham_moi">

                            <div class="khung_anh_san_pham">

                                <span class="anh_thay_the">🐾</span>

                                <?php if ($hinh_anh !== ''): ?>

                                    <img
                                        src="<?= htmlspecialchars($duong_dan_anh) ?>"
                                        alt="<?= htmlspecialchars($san_pham['Ten_San_Pham']) ?>"
                                        loading="lazy"
                                        onerror="this.style.display='none'">

                                <?php endif; ?>

                            </div>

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

                                    <button type="submit"
                                            class="nut_them_gio_hang">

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
    <p>© <?= date('Y') ?> PET PLANET - Nhóm 6</p>
</footer>

</body>
</html>

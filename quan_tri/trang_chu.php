
<?php

require_once __DIR__ . '/kiem_tra_quyen.php';


/* =========================================
   TEN VAI TRO HIEN THI
========================================= */

$ten_vai_tro_hien_thi = [

    'admin' => 'Quản trị viên',
    'quantri' => 'Quản trị viên',

    'nhanvienkho' => 'Nhân viên kho',

    'thungan' => 'Thu ngân',

    'nhanvien' => 'Nhân viên',

    'nhanvienhotro' => 'Nhân viên hỗ trợ'

];

$vai_tro_hien_thi = $ten_vai_tro_hien_thi[$vai_tro]
    ?? 'Nhân viên';


/* =========================================
   CAC HAM HO TRO
========================================= */

function hien_thi($gia_tri)
{
    return htmlspecialchars(
        (string)$gia_tri,
        ENT_QUOTES,
        'UTF-8'
    );
}

function dinh_dang_tien($so_tien)
{
    return number_format(
        $so_tien, 0, ',', '.'
    ) . 'đ';
}

$loi_du_lieu = false;

function lay_so_lieu($ket_noi, $sql, $tham_so = [])
{
    global $loi_du_lieu;

    try {

        $truy_van = $ket_noi->prepare($sql);
        $truy_van->execute($tham_so);

        return $truy_van->fetchColumn();

    } catch (PDOException $loi) {

        error_log($loi->getMessage());
        $loi_du_lieu = true;

        return null;
    }
}

function lay_danh_sach($ket_noi, $sql, $tham_so = [])
{
    global $loi_du_lieu;

    try {

        $truy_van = $ket_noi->prepare($sql);
        $truy_van->execute($tham_so);

        return $truy_van->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $loi) {

        error_log($loi->getMessage());
        $loi_du_lieu = true;

        return [];
    }
}

function hien_thi_so($so)
{
    return $so === null
        ? '—'
        : number_format($so, 0, ',', '.');
}

/* =========================================
   THONG KE TONG QUAN
========================================= */

$tong_doanh_thu = lay_so_lieu(
    $ket_noi,
    "SELECT COALESCE(SUM(tt.So_Tien), 0)
     FROM THANH_TOAN tt
     INNER JOIN DON_HANG dh
        ON tt.Ma_Don_Hang = dh.Ma_Don_Hang
     WHERE tt.Trang_Thai = 'DaThanhToan'
     AND dh.Trang_Thai <> 'DaHuy'"
);

$tong_don_hang = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DON_HANG"
);

$tong_san_pham = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM SAN_PHAM
     WHERE CAST(Trang_Thai AS UNSIGNED) = 1"
);

$tong_khach_hang = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM NGUOI_DUNG
     WHERE LOWER(Vai_Tro) IN ('khachhang', 'customer')"
);

$tong_danh_muc = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DANH_MUC"
);

$don_cho_xac_nhan = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DON_HANG
     WHERE Trang_Thai = 'ChoXacNhan'"
);

$thanh_toan_cho = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*)
     FROM THANH_TOAN tt
     INNER JOIN DON_HANG dh
        ON tt.Ma_Don_Hang = dh.Ma_Don_Hang
     WHERE tt.Phuong_Thuc = 'ChuyenKhoan'
     AND tt.Trang_Thai = 'ChoThanhToan'
     AND dh.Trang_Thai <> 'DaHuy'"
);

$don_dang_giao = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DON_HANG
     WHERE Trang_Thai = 'DangGiao'"
);

$don_hoan_tat = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DON_HANG
     WHERE Trang_Thai = 'HoanTat'"
);

$don_da_huy = lay_so_lieu(
    $ket_noi,
    "SELECT COUNT(*) FROM DON_HANG
     WHERE Trang_Thai = 'DaHuy'"
);

/* =========================================
   DON HANG GAN DAY
========================================= */

$don_hang_gan_day = lay_danh_sach(
    $ket_noi,
    "SELECT dh.Ma_Don_Hang,
            dh.Tong_Tien,
            dh.Trang_Thai,
            nd.Ho_Ten,
            tt.Phuong_Thuc,
            tt.Trang_Thai AS Trang_Thai_Thanh_Toan
     FROM DON_HANG dh
     INNER JOIN NGUOI_DUNG nd
        ON dh.Ma_Nguoi_Dung = nd.Ma_Nguoi_Dung
     LEFT JOIN THANH_TOAN tt
        ON dh.Ma_Don_Hang = tt.Ma_Don_Hang
     ORDER BY dh.Ma_Don_Hang DESC
     LIMIT 8"
);

/* =========================================
   SAN PHAM MOI NHAT
========================================= */

$san_pham_moi = lay_danh_sach(
    $ket_noi,
    "SELECT Ma_San_Pham,
            Ten_San_Pham,
            Gia_Ban,
            Hinh_Anh
     FROM SAN_PHAM
     WHERE CAST(Trang_Thai AS UNSIGNED) = 1
     ORDER BY Ma_San_Pham DESC
     LIMIT 5"
);

/* =========================================
   TRANG THAI DON HANG
========================================= */

$danh_sach_trang_thai = [

    'ChoXacNhan' => [
        'ten' => 'Chờ xác nhận',
        'mau' => 'vang'
    ],

    'ChoThanhToan' => [
        'ten' => 'Chờ thanh toán',
        'mau' => 'cam'
    ],

    'DaXacNhan' => [
        'ten' => 'Đã xác nhận',
        'mau' => 'xanh_duong'
    ],

    'DangGiao' => [
        'ten' => 'Đang giao hàng',
        'mau' => 'xanh_duong'
    ],

    'HoanTat' => [
        'ten' => 'Hoàn tất',
        'mau' => 'xanh'
    ],

    'DaHuy' => [
        'ten' => 'Đã hủy',
        'mau' => 'do'
    ]

];

/* =========================================
   MENU QUAN TRI
========================================= */

$menu_quan_tri = [

    'TỔNG QUAN' => [

        ['layout-dashboard', 'Trang chủ', 'trang_chu.php'],
        ['chart-no-axes-combined', 'Thống kê', 'thong_ke.php']

    ],

    'QUẢN LÝ CỬA HÀNG' => [

        ['shopping-bag', 'Đơn hàng', 'don_hang.php'],
        ['package', 'Sản phẩm', 'san_pham.php'],
        ['layers', 'Danh mục', 'danh_muc.php'],
        ['warehouse', 'Kho hàng', 'kho_hang.php'],
        ['package-plus', 'Nhập hàng', 'nhap_hang.php'],
        ['wallet', 'Thanh toán', 'thanh_toan.php'],
        ['truck', 'Vận chuyển', 'van_chuyen.php']

    ],

    'NGƯỜI DÙNG VÀ HỖ TRỢ' => [

        ['users', 'Khách hàng', 'khach_hang.php'],
        ['contact', 'Nhân viên', 'nhan_vien.php'],
        ['star', 'Đánh giá', 'danh_gia.php'],
        ['messages-square', 'Hỗ trợ khách hàng', 'ho_tro.php']

    ]

];


/* =========================================
   LOC MENU THEO QUYEN NHAN VIEN
========================================= */

$menu_quan_tri_hien_thi = [];

foreach ($menu_quan_tri as $nhom => $danh_sach) {

    $danh_sach_duoc_phep = array_filter(
        $danh_sach,
        function ($muc) use ($danh_sach_trang_duoc_phep) {

            return in_array(
                '*',
                $danh_sach_trang_duoc_phep,
                true
            ) || in_array(
                $muc[2],
                $danh_sach_trang_duoc_phep,
                true
            );
        }
    );

    if (!empty($danh_sach_duoc_phep)) {

        $menu_quan_tri_hien_thi[$nhom] = $danh_sach_duoc_phep;

    }

}


$the_thong_ke = [

    [
        'bieu_tuong' => 'wallet',
        'ten' => 'Doanh thu đã thanh toán',
        'gia_tri' => $tong_doanh_thu === null
            ? '—'
            : dinh_dang_tien($tong_doanh_thu),
        'mo_ta' => 'Không tính đơn đã hủy',
        'mau' => 'cam'
    ],

    [
        'bieu_tuong' => 'shopping-bag',
        'ten' => 'Tổng đơn hàng',
        'gia_tri' => hien_thi_so($tong_don_hang),
        'mo_ta' => 'Tất cả đơn hàng',
        'mau' => 'nau'
    ],

    [
        'bieu_tuong' => 'package',
        'ten' => 'Sản phẩm',
        'gia_tri' => hien_thi_so($tong_san_pham),
        'mo_ta' => 'Đang kinh doanh',
        'mau' => 'xanh'
    ],

    [
        'bieu_tuong' => 'users',
        'ten' => 'Khách hàng',
        'gia_tri' => hien_thi_so($tong_khach_hang),
        'mo_ta' => 'Tài khoản đã đăng ký',
        'mau' => 'tim'
    ]

];

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản trị hệ thống | PET PLANET</title>

    <link rel="stylesheet"
      href="/petshop/css/quan_tri.css?v=2">

</head>

<body>

<div class="lop_phu" id="lop_phu"></div>

<!-- =====================================
     THANH MENU BEN TRAI
====================================== -->

<aside class="thanh_ben" id="thanh_ben">

    <a href="trang_chu.php" class="thuong_hieu">

        <div class="logo_bieu_tuong">
            <i data-lucide="paw-print"></i>
        </div>

        <div>

            <h2>PET <span>PLANET</span></h2>

            <p>ADMIN MANAGEMENT</p>

        </div>

    </a>

    <div class="menu_quan_tri">

        <?php foreach ($menu_quan_tri_hien_thi as $nhom => $danh_sach): ?>

            <div class="ten_nhom_menu">
                <?= hien_thi($nhom) ?>
            </div>

            <?php foreach ($danh_sach as $muc): ?>

                <?php
                $da_co_trang = is_file(
                    __DIR__ . '/' . $muc[2]
                );
                ?>

                <a href="<?= $da_co_trang
                    ? hien_thi($muc[2])
                    : '#' ?>"

                   class="muc_menu
                   <?= $muc[2] === 'trang_chu.php'
                       ? 'dang_chon' : '' ?>"

                   <?= !$da_co_trang
                       ? 'data-chua-co="true"' : '' ?>>

                    <i data-lucide="<?= hien_thi($muc[0]) ?>"></i>

                    <span>
                        <?= hien_thi($muc[1]) ?>
                    </span>

                    <?php if ($muc[2] === 'don_hang.php'
                        && $don_cho_xac_nhan > 0): ?>

                        <small class="so_thong_bao">
                            <?= (int)$don_cho_xac_nhan ?>
                        </small>

                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        <?php endforeach; ?>

    </div>

    <div class="cuoi_thanh_ben">

        <a href="../giao_dien_chinh/trang_chu.php"
           class="muc_menu"
           target="_blank"
           rel="noopener">

            <i data-lucide="external-link"></i>

            <span>Xem cửa hàng</span>

        </a>

        <form action="../xu_ly/dang_xuat.php"
              method="POST">

            <input type="hidden"
                   name="ma_bao_mat"
                   value="<?= hien_thi(tao_ma_bao_mat()) ?>">

            <button type="submit" class="nut_dang_xuat">

                <i data-lucide="log-out"></i>

                Đăng xuất

            </button>

        </form>

    </div>

</aside>

<!-- =====================================
     NOI DUNG CHINH
====================================== -->

<div class="khu_vuc_chinh">

    <header class="thanh_tren">

        <div class="ben_trai_thanh_tren">

            <button class="nut_bieu_tuong"
                    id="nut_menu"
                    type="button"
                    aria-label="Mở hoặc đóng menu">

                <i data-lucide="menu"></i>

            </button>

            <div>

                <h3>Bảng điều khiển</h3>

                <p>Trang chủ / Tổng quan</p>

            </div>

        </div>

        <div class="ben_phai_thanh_tren">

            <div class="ngay_hien_tai">

                <i data-lucide="calendar-days"></i>

                <span id="ngay_hien_tai"></span>

            </div>

            <button class="nut_bieu_tuong"
                    id="nut_thong_bao"
                    type="button"
                    aria-label="Thông báo">

                <i data-lucide="bell"></i>

                <?php if (
                    $don_cho_xac_nhan > 0 ||
                    $thanh_toan_cho > 0
                ): ?>

                    <span class="cham_thong_bao"></span>

                <?php endif; ?>

            </button>

            <div class="tai_khoan_admin">

                <div class="anh_dai_dien">

                    <i data-lucide="user-round"></i>

                </div>

                <div class="ten_admin">

                    <strong>
                        <?= hien_thi(
                            $quan_tri_vien['Ho_Ten']
                        ) ?>
                    </strong>

                    <small>
                        <?= hien_thi($vai_tro_hien_thi) ?>
                    </small>

                </div>

            </div>

        </div>

    </header>

    <main class="noi_dung">

        <?php if ($loi_du_lieu): ?>

            <div class="canh_bao_du_lieu">

                Một số dữ liệu chưa thể tải.
                Vui lòng kiểm tra cấu trúc database.

            </div>

        <?php endif; ?>

        <!-- BANNER CHAO MUNG -->

        <section class="banner_admin">

            <div>

                <span class="nhan_banner">
                    PET PLANET MANAGEMENT SYSTEM
                </span>

                <h1>
                    Chào mừng trở lại,
                    <?= hien_thi(
                        $quan_tri_vien['Ho_Ten']
                    ) ?>!
                </h1>

                <p>
                    Quản lý cửa hàng, theo dõi đơn hàng
                    và hoạt động kinh doanh tại một nơi.
                </p>

                <a href="../giao_dien_chinh/trang_chu.php"
                   class="nut_banner"
                   target="_blank"
                   rel="noopener">

                    Xem website

                    <i data-lucide="arrow-up-right"></i>

                </a>

            </div>

            <div class="trang_tri_banner">

                <i data-lucide="paw-print"></i>

            </div>

        </section>

        <!-- THE THONG KE -->

        <section class="luoi_thong_ke">

            <?php foreach ($the_thong_ke as $the): ?>

                <article class="the_thong_ke">

                    <div class="dau_the">

                        <span>
                            <?= hien_thi($the['ten']) ?>
                        </span>

                        <div class="bieu_tuong_the
                                    <?= hien_thi($the['mau']) ?>">

                            <i data-lucide="<?= hien_thi(
                                $the['bieu_tuong']
                            ) ?>"></i>

                        </div>

                    </div>

                    <h2>
                        <?= hien_thi($the['gia_tri']) ?>
                    </h2>

                    <p>
                        <?= hien_thi($the['mo_ta']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        </section>

        <!-- BIEU DO VA CONG VIEC -->

        <section class="luoi_tong_quan">

            <article class="the_noi_dung">

                <div class="tieu_de_the">

                    <div>

                        <h2>Thống kê đơn hàng</h2>

                        <p>Tổng quan trạng thái xử lý</p>

                    </div>

                    <i data-lucide="chart-pie"></i>

                </div>

                <div class="khung_bieu_do">

                    <canvas id="bieu_do_don_hang"></canvas>

                </div>

                <div class="chu_thich_bieu_do">

                    Tổng số đơn hàng:
                    <strong>
                        <?= hien_thi_so($tong_don_hang) ?>
                    </strong>

                </div>

            </article>

            <article class="the_noi_dung"
                     id="cong_viec">

                <div class="tieu_de_the">

                    <div>

                        <h2>Công việc cần xử lý</h2>

                        <p>Theo dõi hoạt động cửa hàng</p>

                    </div>

                    <i data-lucide="list-checks"></i>

                </div>

                <?php

                $cong_viec = [

                    [
                        'shopping-bag',
                        'Đơn hàng chờ xác nhận',
                        $don_cho_xac_nhan,
                        'cam',
                        'don_hang.php'
                    ],

                    [
                        'wallet',
                        'Chuyển khoản chờ đối soát',
                        $thanh_toan_cho,
                        'nau',
                        'thanh_toan.php'
                    ],

                    [
                        'truck',
                        'Đơn hàng đang giao',
                        $don_dang_giao,
                        'xanh',
                        'van_chuyen.php'
                    ],

                    [
                        'layers',
                        'Danh mục sản phẩm',
                        $tong_danh_muc,
                        'tim',
                        'danh_muc.php'
                    ]

                ];

                ?>

                <?php foreach ($cong_viec as $viec): ?>

                    <?php
                    $da_co = is_file(
                        __DIR__ . '/' . $viec[4]
                    );
                    ?>

                    <a class="dong_cong_viec"
                       href="<?= $da_co
                           ? hien_thi($viec[4])
                           : '#' ?>"
                       <?= !$da_co
                           ? 'data-chua-co="true"' : '' ?>>

                        <div class="bieu_tuong_the
                                    <?= hien_thi($viec[3]) ?>">

                            <i data-lucide="<?= hien_thi(
                                $viec[0]
                            ) ?>"></i>

                        </div>

                        <span>
                            <?= hien_thi($viec[1]) ?>
                        </span>

                        <strong>
                            <?= hien_thi_so($viec[2]) ?>
                        </strong>

                        <i data-lucide="chevron-right"></i>

                    </a>

                <?php endforeach; ?>

            </article>

        </section>

        <!-- DON HANG GAN DAY -->

        <section class="the_noi_dung khu_vuc_don_hang">

            <div class="tieu_de_the">

                <div>

                    <h2>Đơn hàng gần đây</h2>

                    <p>
                        Theo dõi các đơn hàng mới nhất
                        từ website
                    </p>

                </div>

                <a href="<?= is_file(__DIR__ . '/don_hang.php')
                    ? 'don_hang.php' : '#' ?>"

                   <?= !is_file(__DIR__ . '/don_hang.php')
                       ? 'data-chua-co="true"' : '' ?>

                   class="nut_vien">

                    Xem tất cả

                    <i data-lucide="arrow-right"></i>

                </a>

            </div>

            <div class="thanh_cong_cu">

                <div class="khung_tim_kiem">

                    <i data-lucide="search"></i>

                    <input type="search"
                           id="tim_kiem_don_hang"
                           placeholder="Tìm mã đơn, khách hàng...">

                </div>

                <select id="loc_trang_thai">

                    <option value="">Tất cả trạng thái</option>

                    <?php foreach (
                        $danh_sach_trang_thai as $ma => $tt
                    ): ?>

                        <option value="<?= hien_thi($ma) ?>">

                            <?= hien_thi($tt['ten']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="khung_bang">

                <table class="bang_du_lieu">

                    <thead>

                        <tr>

                            <th>Mã đơn hàng</th>
                            <th>Khách hàng</th>
                            <th>Tổng tiền</th>
                            <th>Thanh toán</th>
                            <th>Trạng thái</th>

                        </tr>

                    </thead>

                    <tbody id="danh_sach_don_hang">

                        <?php foreach ($don_hang_gan_day as $don): ?>

                            <?php

                            $tt = $danh_sach_trang_thai[
                                $don['Trang_Thai']
                            ] ?? [
                                'ten' => $don['Trang_Thai'],
                                'mau' => 'vang'
                            ];

                            ?>

                            <tr data-trang-thai="<?= hien_thi(
                                $don['Trang_Thai']
                            ) ?>">

                                <td class="ma_don_hang">

                                    PET<?= (int)$don['Ma_Don_Hang'] ?>

                                </td>

                                <td>

                                    <?= hien_thi($don['Ho_Ten']) ?>

                                </td>

                                <td>

                                    <strong>
                                        <?= dinh_dang_tien(
                                            $don['Tong_Tien']
                                        ) ?>
                                    </strong>

                                </td>

                                <td>

                                    <?= $don['Phuong_Thuc'] === 'COD'
                                        ? 'COD'
                                        : ($don['Phuong_Thuc'] === 'ChuyenKhoan'
                                            ? 'Chuyển khoản'
                                            : 'Chưa có') ?>

                                    <small class="trang_thai_phu">

                                        <?= $don['Trang_Thai_Thanh_Toan']
                                            === 'DaThanhToan'
                                            ? 'Đã thanh toán'
                                            : 'Chưa thanh toán' ?>

                                    </small>

                                </td>

                                <td>

                                    <span class="nhan_trang_thai
                                                <?= hien_thi($tt['mau']) ?>">

                                        <?= hien_thi($tt['ten']) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <p id="khong_co_don_hang"
                   class="du_lieu_trong"
                   <?= !empty($don_hang_gan_day)
                       ? 'hidden' : '' ?>>

                    Không có đơn hàng phù hợp.

                </p>

            </div>

        </section>

        <!-- SAN PHAM MOI -->

        <section class="the_noi_dung">

            <div class="tieu_de_the">

                <div>

                    <h2>Sản phẩm mới nhất</h2>

                    <p>Các sản phẩm đang kinh doanh</p>

                </div>

                <a href="../giao_dien_chinh/san_pham.php"
                   class="nut_vien">

                    Xem cửa hàng

                    <i data-lucide="arrow-right"></i>

                </a>

            </div>

            <div class="luoi_san_pham">

                <?php foreach ($san_pham_moi as $sp): ?>

                    <?php

                    $anh = basename(
                        str_replace(
                            '\\',
                            '/',
                            $sp['Hinh_Anh'] ?? ''
                        )
                    );

                    ?>

                    <article class="the_san_pham">

                        <div class="anh_san_pham">

                            <?php if (
                                $anh !== '' &&
                                is_file(__DIR__ . '/../img/' . $anh)
                            ): ?>

                                <img src="../img/<?= rawurlencode($anh) ?>"
                                     alt="<?= hien_thi(
                                         $sp['Ten_San_Pham']
                                     ) ?>">

                            <?php else: ?>

                                <i data-lucide="package"></i>

                            <?php endif; ?>

                        </div>

                        <h3>
                            <?= hien_thi($sp['Ten_San_Pham']) ?>
                        </h3>

                        <strong>
                            <?= dinh_dang_tien($sp['Gia_Ban']) ?>
                        </strong>

                    </article>

                <?php endforeach; ?>

                <?php if (empty($san_pham_moi)): ?>

                    <p>Chưa có dữ liệu sản phẩm.</p>

                <?php endif; ?>

            </div>

        </section>

        <footer class="chan_trang_admin">

            <span>
                © <?= date('Y') ?> PET PLANET
            </span>

            <span>Hệ thống quản trị cửa hàng</span>

        </footer>

    </main>

</div>

<div class="thong_bao_nhanh"
     id="thong_bao_nhanh"
     role="status"
     hidden>
</div>

<script id="du_lieu_bieu_do" type="application/json">
<?= json_encode([
    'nhan' => [
        'Chờ xác nhận',
        'Đang giao',
        'Hoàn tất',
        'Đã hủy',
        'Trạng thái khác'
    ],
    'gia_tri' => [
        (int)$don_cho_xac_nhan,
        (int)$don_dang_giao,
        (int)$don_hoan_tat,
        (int)$don_da_huy,
        max(
            0,
            (int)$tong_don_hang
            - (int)$don_cho_xac_nhan
            - (int)$don_dang_giao
            - (int)$don_hoan_tat
            - (int)$don_da_huy
        )
    ]
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
</script>

<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script src="../js/quan_tri.js?v=1"></script>

</body>
</html>
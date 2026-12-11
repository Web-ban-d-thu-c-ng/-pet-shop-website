
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

function kh_html($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function kh_tien($v) {
    return number_format((float)$v, 0, ',', '.') . ' đ';
}

function kh_phan_loai($so_don) {
    if ($so_don >= 10) return 'Thân thiết';
    if ($so_don >= 5) return 'Thường xuyên';
    if ($so_don >= 1) return 'Tiêu chuẩn';
    return 'Khách mới';
}

// LAY DANH SACH KHACH HANG

$sql = "
    SELECT
        nd.Ma_Nguoi_Dung,
        nd.Ho_Ten,
        nd.Ten_Dang_Nhap,
        nd.Email,
        nd.So_Dien_Thoai,
        nd.Ngay_Tao,
        CAST(nd.Trang_Thai AS UNSIGNED) AS Trang_Thai,

        COALESCE(dh.Tong_Don, 0) AS Tong_Don,
        COALESCE(dh.Don_Hoan_Tat, 0) AS Don_Hoan_Tat,
        COALESCE(dh.Tong_Chi_Tieu, 0) AS Tong_Chi_Tieu,

        COALESCE(tn.Chua_Doc, 0) AS Chua_Doc

    FROM nguoi_dung nd

    LEFT JOIN (
        SELECT
            Ma_Nguoi_Dung,
            COUNT(*) AS Tong_Don,
            SUM(
                CASE WHEN Trang_Thai = 'HoanTat'
                THEN 1 ELSE 0 END
            ) AS Don_Hoan_Tat,
            SUM(
                CASE WHEN Trang_Thai = 'HoanTat'
                THEN Tong_Tien ELSE 0 END
            ) AS Tong_Chi_Tieu
        FROM don_hang
        GROUP BY Ma_Nguoi_Dung
    ) dh ON dh.Ma_Nguoi_Dung = nd.Ma_Nguoi_Dung

    LEFT JOIN (
        SELECT
            ct.Ma_Khach_Hang,
            COUNT(t.Ma_Tin_Nhan) AS Chua_Doc
        FROM cuoc_tro_chuyen ct
        INNER JOIN tin_nhan t
            ON t.Ma_Cuoc_Tro_Chuyen = ct.Ma_Cuoc_Tro_Chuyen
        WHERE t.Da_Doc = 0
            AND t.Ma_Nguoi_Gui = ct.Ma_Khach_Hang
        GROUP BY ct.Ma_Khach_Hang
    ) tn ON tn.Ma_Khach_Hang = nd.Ma_Nguoi_Dung

    WHERE LOWER(nd.Vai_Tro) = 'khachhang'

    ORDER BY nd.Ma_Nguoi_Dung DESC
";

$khach_hang = $ket_noi->query($sql)
    ->fetchAll(PDO::FETCH_ASSOC);

// THONG KE

$tong_khach = count($khach_hang);
$hoat_dong = 0;
$bi_khoa = 0;
$khach_moi = 0;
$than_thiet = 0;
$tong_chi_tieu = 0;
$tong_don = 0;
$tin_chua_doc = 0;

foreach ($khach_hang as $kh) {
    if ((int)$kh['Trang_Thai'] === 1) {
        $hoat_dong++;
    } else {
        $bi_khoa++;
    }

    if ($kh['Don_Hoan_Tat'] == 0) {
        $khach_moi++;
    }

    if ($kh['Don_Hoan_Tat'] >= 10) {
        $than_thiet++;
    }

    $tong_chi_tieu += $kh['Tong_Chi_Tieu'];
    $tong_don += $kh['Don_Hoan_Tat'];
    $tin_chua_doc += $kh['Chua_Doc'];
}

// TIM KIEM VA LOC

$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$loc = $_GET['loc'] ?? '';

$danh_sach = array_values(array_filter(
    $khach_hang,
    function ($kh) use ($tu_khoa, $loc) {

        $chuoi = implode(' ', [
            'KH' . $kh['Ma_Nguoi_Dung'],
            $kh['Ho_Ten'],
            $kh['Ten_Dang_Nhap'],
            $kh['Email'],
            $kh['So_Dien_Thoai']
        ]);

        if (
            $tu_khoa !== '' &&
            mb_stripos($chuoi, $tu_khoa) === false
        ) {
            return false;
        }

        switch ($loc) {
            case 'hoat_dong':
                return (int)$kh['Trang_Thai'] === 1;

            case 'bi_khoa':
                return (int)$kh['Trang_Thai'] === 0;

            case 'khach_moi':
                return $kh['Don_Hoan_Tat'] == 0;

            case 'than_thiet':
                return $kh['Don_Hoan_Tat'] >= 10;

            case 'tin_nhan':
                return $kh['Chua_Doc'] > 0;
        }

        return true;
    }
));

// PHAN TRANG

$tong_ket_qua = count($danh_sach);
$gioi_han = 10;
$tong_trang = max(1, (int)ceil($tong_ket_qua / $gioi_han));

$trang = min(
    $tong_trang,
    max(1, (int)($_GET['trang'] ?? 1))
);

$danh_sach = array_slice(
    $danh_sach,
    ($trang - 1) * $gioi_han,
    $gioi_han
);

// MENU QUAN TRI

$menu = [
    ['grid', 'Tổng quan', 'trang_chu.php'],
    ['bar-chart', 'Phân tích & Báo cáo', 'thong_ke.php'],
    ['bag', 'Đơn hàng', 'don_hang.php'],
    ['box-seam', 'Sản phẩm', 'san_pham.php'],
    ['collection', 'Danh mục', 'danh_muc.php'],
    ['boxes', 'Kho hàng', 'kho_hang.php'],
    ['clipboard-plus', 'Nhập hàng', 'nhap_hang.php'],
    ['wallet2', 'Thanh toán', 'thanh_toan.php'],
    ['truck', 'Vận chuyển', 'van_chuyen.php'],
    ['people', 'Khách hàng', 'khach_hang.php'],
    ['person-badge', 'Nhân viên', 'nhan_vien.php'],
    ['star', 'Đánh giá', 'danh_gia.php'],
    ['headset', 'Hỗ trợ', 'ho_tro.php']
];

$the = [
    ['Tổng khách hàng', $tong_khach, '', 'people'],
    ['Đang hoạt động', $hoat_dong, 'hoat_dong', 'person-check'],
    ['Khách mới', $khach_moi, 'khach_moi', 'person-plus'],
    ['Khách thân thiết', $than_thiet, 'than_thiet', 'award'],
    ['Tài khoản bị khóa', $bi_khoa, 'bi_khoa', 'lock'],
    ['Tin chưa đọc', $tin_chua_doc, 'tin_nhan', 'chat-dots']
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Khách hàng | PET PLANET</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
          href="../css/quan_tri_khach_hang.css?v=1">
</head>

<body>

<aside class="thanh_ben">

    <div class="thuong_hieu">PET PLANET</div>
    <div class="phu_de">MANAGEMENT SYSTEM</div>

    <div class="ten_nhom">QUẢN TRỊ HỆ THỐNG</div>

    <?php foreach ($menu as $m): ?>

        <a href="<?= kh_html($m[2]) ?>"
           class="<?= $m[2] === 'khach_hang.php'
               ? 'dang_chon' : '' ?>">

            <i class="bi bi-<?= kh_html($m[0]) ?>"></i>

            <?= kh_html($m[1]) ?>

        </a>

    <?php endforeach; ?>
    <div class="khu_vuc_dang_xuat">
    <a href="/petshop/xu_ly/dang_xuat.php"
       class="nut_dang_xuat"
       onclick="return confirm('Bạn có muốn đăng xuất không?');">

        <i data-lucide="log-out"></i>
        <span>Đăng xuất</span>

    </a>
</div>

</aside>

<main class="noi_dung">

    <header class="thanh_tren">

        <span>Quản trị / <b>Khách hàng</b></span>

        <div class="tai_khoan">

            <i class="bi bi-person-circle"></i>

            <?= kh_html(
                $quan_tri_vien['Ho_Ten'] ?? 'Administrator'
            ) ?>

        </div>

    </header>

    <section class="dau_trang">

        <div>
            <span class="nhan_nho">
                CUSTOMER RELATIONSHIP MANAGEMENT
            </span>

            <h1>Quản lý khách hàng</h1>

            <p>
                Quản lý hồ sơ, tài khoản và chăm sóc khách hàng.
            </p>
        </div>

        <a href="ho_tro.php" class="nut_chinh">
            <i class="bi bi-chat-dots"></i>
            Hộp thư hỗ trợ
        </a>

    </section>

    <section class="banner_khach_hang">

        <div class="noi_dung_banner">

            <span>PET PLANET CUSTOMER EXPERIENCE</span>

            <h2>Thấu hiểu để phục vụ tốt hơn.</h2>

            <p>
                Kết nối khách hàng và xây dựng trải nghiệm
                mua sắm chuyên nghiệp.
            </p>

            <div class="so_lieu_banner">

                <div>
                    <small>Tổng giá trị đơn hoàn tất</small>
                    <strong><?= kh_tien($tong_chi_tieu) ?></strong>
                </div>

                <div>
                    <small>Tổng đơn hoàn tất</small>
                    <strong><?= $tong_don ?></strong>
                </div>

            </div>

        </div>

        <i class="bi bi-people hinh_banner"></i>

    </section>

    <section class="luoi_thong_ke">

        <?php foreach ($the as $t): ?>

            <a href="?loc=<?= kh_html($t[2]) ?>"
               class="the_thong_ke
               <?= $loc === $t[2] ? 'the_dang_chon' : '' ?>">

                <div class="icon_thong_ke">
                    <i class="bi bi-<?= kh_html($t[3]) ?>"></i>
                </div>

                <span><?= kh_html($t[0]) ?></span>

                <strong><?= $t[1] ?></strong>

            </a>

        <?php endforeach; ?>

    </section>

    <section class="khung_danh_sach">

        <div class="tieu_de_khung">

            <div>
                <h2>Danh sách khách hàng</h2>

                <p>
                    Thông tin tài khoản đã đăng ký trên hệ thống
                </p>
            </div>

            <span class="nhan_so_luong">
                <?= $tong_ket_qua ?> khách hàng
            </span>

        </div>

        <form method="GET" class="bo_loc">

            <div class="o_tim_kiem">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="tu_khoa"
                       value="<?= kh_html($tu_khoa) ?>"
                       placeholder="Tên, tài khoản, email, SĐT...">

            </div>

            <select name="loc">

                <?php foreach ($the as $t): ?>

                    <option value="<?= kh_html($t[2]) ?>"
                        <?= $loc === $t[2] ? 'selected' : '' ?>>

                        <?= kh_html($t[0]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button class="nut_chinh" type="submit">
                Tìm kiếm
            </button>

            <a class="nut_phu" href="khach_hang.php">
                Đặt lại
            </a>

        </form>

        <div class="bang_cuon">

            <table>

                <thead>
                    <tr>
                        <th>Khách hàng</th>
                        <th>Thông tin liên hệ</th>
                        <th>Đơn hoàn tất</th>
                        <th>Tổng chi tiêu</th>
                        <th>Phân nhóm</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($danh_sach as $kh): ?>

                    <tr>

                        <td>

                            <div class="o_khach_hang">

                                <div class="anh_dai_dien">

                                    <?= kh_html(
                                        mb_strtoupper(
                                            mb_substr($kh['Ho_Ten'], 0, 1)
                                        )
                                    ) ?>

                                </div>

                                <div>

                                    <b><?= kh_html($kh['Ho_Ten']) ?></b>

                                    <small>
                                        KH<?= str_pad(
                                            $kh['Ma_Nguoi_Dung'],
                                            5, '0', STR_PAD_LEFT
                                        ) ?>
                                    </small>

                                    <small>
                                        @<?= kh_html($kh['Ten_Dang_Nhap']) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <div><?= kh_html($kh['Email']) ?></div>

                            <small>
                                <?= kh_html(
                                    $kh['So_Dien_Thoai'] ?: 'Chưa cập nhật'
                                ) ?>
                            </small>

                        </td>

                        <td>

                            <b><?= (int)$kh['Don_Hoan_Tat'] ?></b>

                            <small>
                                Tổng <?= (int)$kh['Tong_Don'] ?> đơn đặt
                            </small>

                        </td>

                        <td class="tien">
                            <?= kh_tien($kh['Tong_Chi_Tieu']) ?>
                        </td>

                        <td>

                            <span class="phan_nhom">

                                <?= kh_phan_loai($kh['Don_Hoan_Tat']) ?>

                            </span>

                        </td>

                        <td>

                            <span class="trang_thai
                                <?= $kh['Trang_Thai']
                                    ? 'hoat_dong' : 'bi_khoa' ?>">

                                <?= $kh['Trang_Thai']
                                    ? 'Hoạt động' : 'Đã khóa' ?>

                            </span>

                        </td>

                        <td>

                            <div class="thao_tac">

                                <a class="nut_icon"
                                   title="Xem hồ sơ"
                                   href="chi_tiet_khach_hang.php?id=<?= (int)$kh['Ma_Nguoi_Dung'] ?>">

                                    <i class="bi bi-eye"></i>

                                </a>

                                <a class="nut_icon nut_chat"
                                   title="Trò chuyện"
                                   href="ho_tro.php?ma_khach_hang=<?= (int)$kh['Ma_Nguoi_Dung'] ?>">

                                    <i class="bi bi-chat-dots"></i>

                                    <?php if ($kh['Chua_Doc'] > 0): ?>

                                        <span class="so_tin_nhan">
                                            <?= (int)$kh['Chua_Doc'] ?>
                                        </span>

                                    <?php endif; ?>

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$danh_sach): ?>

                    <tr>
                        <td colspan="7" class="du_lieu_trong">
                            <i class="bi bi-people"></i>
                            <p>Không tìm thấy khách hàng.</p>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="chan_bang">

            <span>
                Hiển thị <?= count($danh_sach) ?>
                / <?= $tong_ket_qua ?> khách hàng
            </span>

            <div class="phan_trang">

                <?php for (
                    $i = max(1, $trang - 2);
                    $i <= min($tong_trang, $trang + 2);
                    $i++
                ): ?>

                    <a href="?<?= kh_html(http_build_query([
                        'trang' => $i,
                        'loc' => $loc,
                        'tu_khoa' => $tu_khoa
                    ])) ?>"
                       class="<?= $i === $trang ? 'hien_tai' : '' ?>">

                        <?= $i ?>

                    </a>

                <?php endfor; ?>

            </div>

        </div>

    </section>

    <footer>
        PET PLANET © 2026 — Customer Management
    </footer>

</main>

</body>
</html>

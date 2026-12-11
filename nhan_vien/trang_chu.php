
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';
$ma_nhan_vien = (int)($nhan_vien['Ma_Nguoi_Dung'] ?? 0);

if ($ma_nhan_vien <= 0) {
    http_response_code(403);
    exit('Không xác định được tài khoản nhân viên.');
}

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$token = tao_ma_bao_mat();

$trang_thai = [
    'ChoTiepNhan' => 'Chờ tiếp nhận',
    'DangThucHien' => 'Đang thực hiện',
    'ChoKiemTra' => 'Chờ kiểm tra',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy'
];

$uu_tien = [
    'Thap' => 'Thấp',
    'TrungBinh' => 'Trung bình',
    'Cao' => 'Cao',
    'KhanCap' => 'Khẩn cấp'
];

// PHAN QUYEN THEO CHUC VU

$vai_tro = strtolower(trim($nhan_vien['Vai_Tro']));

$nghiep_vu = [

    // NHAN VIEN KHO

    'nhanvienkho' => [

        'ton_kho' => [
            'Tồn kho',
            'bi-box-seam',
            "SELECT
                sp.Ten_San_Pham AS `Sản phẩm`,
                COALESCE(k.So_Luong_Ton, 0) AS `Tồn kho`,
                k.Nguong_Canh_Bao AS `Ngưỡng cảnh báo`
            FROM san_pham sp
            LEFT JOIN kho k
                ON k.Ma_San_Pham = sp.Ma_San_Pham
            ORDER BY sp.Ten_San_Pham"
        ],

        'nhap_hang' => [
            'Nhập hàng',
            'bi-truck',
            "SELECT
                Ma_Phieu_Nhap AS `Mã phiếu`,
                Trang_Thai AS `Trạng thái`,
                Ngay_Tao AS `Ngày tạo`
            FROM phieu_nhap
            WHERE Trang_Thai IN ('DaDuyet', 'DangKiemNhan')
            ORDER BY Ngay_Tao DESC"
        ],

        'lich_su_kho' => [
            'Lịch sử kho',
            'bi-clock-history',
            "SELECT
                sp.Ten_San_Pham AS `Sản phẩm`,
                gd.Loai_Giao_Dich AS `Loại`,
                gd.So_Luong AS `Số lượng`,
                gd.Ngay_Tao AS `Ngày`
            FROM giao_dich_kho gd
            JOIN san_pham sp
                ON sp.Ma_San_Pham = gd.Ma_San_Pham
            ORDER BY gd.Ngay_Tao DESC"
        ]
    ],

    // THU NGAN

    'thungan' => [

        'thanh_toan' => [
            'Thanh toán',
            'bi-wallet2',
            "SELECT
                Ma_Don_Hang AS `Đơn hàng`,
                Phuong_Thuc AS `Phương thức`,
                So_Tien AS `Số tiền`,
                Trang_Thai AS `Trạng thái`
            FROM thanh_toan
            WHERE Trang_Thai = 'ChoThanhToan'
            ORDER BY Ngay_Tao DESC"
        ],

        'giao_dich' => [
            'Giao dịch',
            'bi-receipt',
            "SELECT
                Ma_Don_Hang AS `Đơn hàng`,
                Phuong_Thuc AS `Phương thức`,
                So_Tien AS `Số tiền`,
                Trang_Thai AS `Trạng thái`,
                Ngay_Thanh_Toan AS `Ngày thanh toán`
            FROM thanh_toan
            ORDER BY Ngay_Tao DESC"
        ]
    ],

    // NHAN VIEN HO TRO

    'nhanvienhotro' => [

        'tro_chuyen' => [
            'Trò chuyện',
            'bi-chat-dots',
            "SELECT
                ct.Ma_Cuoc_Tro_Chuyen AS `Mã cuộc trò chuyện`,
                nd.Ho_Ten AS `Khách hàng`,
                ct.Trang_Thai AS `Trạng thái`,
                ct.Ngay_Cap_Nhat AS `Cập nhật`
            FROM cuoc_tro_chuyen ct
            JOIN nguoi_dung nd
                ON nd.Ma_Nguoi_Dung = ct.Ma_Khach_Hang
            ORDER BY ct.Ngay_Cap_Nhat DESC"
        ],

        'khach_hang' => [
            'Khách hàng',
            'bi-people',
            "SELECT
                Ho_Ten AS `Họ tên`,
                Ten_Dang_Nhap AS `Tài khoản`
            FROM nguoi_dung
            WHERE LOWER(TRIM(Vai_Tro)) = 'khachhang'
            ORDER BY Ho_Ten"
        ],

        'danh_gia' => [
            'Đánh giá',
            'bi-star',
            "SELECT
                dg.Ma_Danh_Gia AS `Mã`,
                sp.Ten_San_Pham AS `Sản phẩm`,
                dg.So_Sao AS `Số sao`,
                dg.Noi_Dung AS `Nội dung`,
                dg.Phan_Hoi AS `Phản hồi`,
                dg.Trang_Thai AS `Trạng thái`
            FROM danh_gia dg
            JOIN chi_tiet_don_hang ct
                ON ct.Ma_Chi_Tiet_Don_Hang =
                   dg.Ma_Chi_Tiet_Don_Hang
            JOIN san_pham sp
                ON sp.Ma_San_Pham = ct.Ma_San_Pham
            ORDER BY dg.Ngay_Tao DESC"
        ]
    ],

    // NHAN VIEN BAN HANG

    'nhanvien' => [

        'san_pham' => [
            'Sản phẩm',
            'bi-bag',
            "SELECT
                Ten_San_Pham AS `Sản phẩm`,
                Gia_Ban AS `Giá bán`
            FROM san_pham
            WHERE CAST(Trang_Thai AS UNSIGNED) = 1
            ORDER BY Ten_San_Pham"
        ],

        'don_hang' => [
            'Đơn hàng',
            'bi-cart-check',
            "SELECT
                Ma_Don_Hang AS `Mã đơn`,
                Ngay_Dat AS `Ngày đặt`,
                Tong_Tien AS `Tổng tiền`,
                Trang_Thai AS `Trạng thái`
            FROM don_hang
            ORDER BY Ngay_Dat DESC"
        ],

        'van_chuyen' => [
            'Vận chuyển',
            'bi-truck',
            "SELECT
                Ma_Don_Hang AS `Mã đơn`,
                Trang_Thai AS `Trạng thái`
            FROM van_chuyen
            ORDER BY Ma_Don_Hang DESC"
        ]
    ]
];

// MENU RIENG CUA NHAN VIEN

$menu_rieng = $nghiep_vu[$vai_tro] ?? [];

$tab = $_GET['tab'] ?? 'tong_quan';

// CHAN TRUY CAP CHUC NANG NGOAI QUYEN

if (
    !is_string($tab) ||
    (
        !isset($menu_rieng[$tab]) &&
        !in_array($tab, [
            'tong_quan',
            'cong_viec',
            'thong_bao',
            'tai_khoan'
        ], true)
    )
) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

// LAY DU LIEU NGHIEP VU

$du_lieu_nghiep_vu = [];
$loi_nghiep_vu = '';

if (isset($menu_rieng[$tab])) {

    try {

        $du_lieu_nghiep_vu = $ket_noi
            ->query($menu_rieng[$tab][2] . ' LIMIT 100')
            ->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $loi_nghiep_vu =
            'Không tải được dữ liệu. Hãy kiểm tra cấu trúc bảng trong MySQL.';
    }
}

// THONG BAO HE THONG

$thong_bao = $_SESSION['thong_bao_nv'] ?? '';
$loi = $_SESSION['loi_nv'] ?? '';

unset(
    $_SESSION['thong_bao_nv'],
    $_SESSION['loi_nv']
);

// LAY CONG VIEC CUA NHAN VIEN DANG DANG NHAP

$stmt = $ket_noi->prepare("
    SELECT
        cv.*,
        nd.Ho_Ten AS Ten_Nguoi_Giao,

        CASE
            WHEN cv.Han_Hoan_Thanh < NOW()
            AND cv.Trang_Thai NOT IN ('HoanThanh','DaHuy')
            THEN 1 ELSE 0
        END AS Qua_Han

    FROM cong_viec cv

    JOIN nguoi_dung nd
        ON nd.Ma_Nguoi_Dung = cv.Nguoi_Giao

    WHERE cv.Nguoi_Nhan = ?

    ORDER BY cv.Ngay_Giao DESC
");

$stmt->execute([$ma_nhan_vien]);

$cong_viec = $stmt->fetchAll(PDO::FETCH_ASSOC);

// THONG KE CONG VIEC

$thong_ke = array_fill_keys(
    array_keys($trang_thai),
    0
);

foreach ($cong_viec as $cv) {

    $thong_ke[$cv['Trang_Thai']]++;

}

// THONG BAO CA NHAN

$stmt = $ket_noi->prepare("
    SELECT *
    FROM thong_bao_cong_viec
    WHERE Ma_Nguoi_Dung = ?
    ORDER BY Ngay_Tao DESC
");

$stmt->execute([$ma_nhan_vien]);

$danh_sach_tb = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chua_doc = 0;

foreach ($danh_sach_tb as $tb) {

    if (!(int)$tb['Da_Doc']) {
        $chua_doc++;
    }

}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= h($chuc_vu) ?> | PET PLANET</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
          href="../css/nhan_vien.css?v=1">

</head>

<body>

<!-- THANH MENU BEN TRAI -->

<aside class="thanh_ben">

    <div class="thuong_hieu">
        PET PLANET
    </div>

    <div class="phu_de">
        EMPLOYEE WORKSPACE
    </div>

    <div class="ho_so_ben">

        <div class="avatar">
            <?= h(mb_substr($nhan_vien['Ho_Ten'], 0, 1)) ?>
        </div>

        <h3><?= h($nhan_vien['Ho_Ten']) ?></h3>

        <span><?= h($chuc_vu) ?></span>

    </div>

    <div class="ten_menu">
        KHÔNG GIAN LÀM VIỆC
    </div>

    <a href="?tab=tong_quan"
       class="<?= $tab === 'tong_quan' ? 'dang_chon' : '' ?>">

        <i class="bi bi-grid"></i>
        Tổng quan

    </a>

    <!-- MENU TU DONG THEO CHUC VU -->

    <?php foreach ($menu_rieng as $ma => $m): ?>

        <a href="?tab=<?= h($ma) ?>"
           class="<?= $tab === $ma ? 'dang_chon' : '' ?>">

            <i class="bi <?= h($m[1]) ?>"></i>

            <?= h($m[0]) ?>

        </a>

    <?php endforeach; ?>

    <a href="?tab=cong_viec"
       class="<?= $tab === 'cong_viec' ? 'dang_chon' : '' ?>">

        <i class="bi bi-clipboard-check"></i>

        Công việc của tôi

    </a>

    <a href="?tab=thong_bao"
       class="<?= $tab === 'thong_bao' ? 'dang_chon' : '' ?>">

        <i class="bi bi-bell"></i>

        Thông báo

        <?php if ($chua_doc): ?>

            <b class="so_thong_bao">
                <?= $chua_doc ?>
            </b>

        <?php endif; ?>

    </a>

    <a href="?tab=tai_khoan"
       class="<?= $tab === 'tai_khoan' ? 'dang_chon' : '' ?>">

        <i class="bi bi-person"></i>

        Hồ sơ cá nhân

    </a>

    <form action="xu_ly_cong_viec.php" method="POST">

        <input type="hidden"
               name="ma_bao_mat"
               value="<?= h($token) ?>">

        <button class="nut_dang_xuat"
                name="hanh_dong"
                value="dang_xuat">

            <i class="bi bi-box-arrow-right"></i>

            Đăng xuất

        </button>

    </form>

</aside>

<!-- NOI DUNG CHINH -->

<main class="noi_dung">

    <header class="thanh_tren">

        <span>
            Nhân viên / <?= h($chuc_vu) ?>
        </span>

        <a href="?tab=thong_bao">

            <i class="bi bi-bell"></i>

            <?= $chua_doc ?> thông báo mới

        </a>

    </header>

    <!-- BANNER -->

    <section class="banner">

        <span>YOUR PERSONAL WORKSPACE</span>

        <h1>
            Xin chào, <?= h($nhan_vien['Ho_Ten']) ?>
        </h1>

        <p>
            Chúc bạn một ngày làm việc hiệu quả cùng PET PLANET.
        </p>

        <div class="chuc_vu">
            <?= h($chuc_vu) ?>
        </div>

    </section>

    <?php if ($thong_bao): ?>

        <div class="thanh_cong">
            <?= h($thong_bao) ?>
        </div>

    <?php endif; ?>

    <?php if ($loi): ?>

        <div class="that_bai">
            <?= h($loi) ?>
        </div>

    <?php endif; ?>

    <!-- THONG KE CONG VIEC -->

    <section class="luoi_thong_ke">

        <?php foreach ($trang_thai as $k => $v): ?>

            <a class="the_thong_ke"
               href="?tab=cong_viec&loc=<?= h($k) ?>">

                <span><?= h($v) ?></span>

                <strong><?= $thong_ke[$k] ?></strong>

            </a>

        <?php endforeach; ?>

    </section>

    <!-- NOI DUNG NGHIEP VU RIENG -->

    <?php if (isset($menu_rieng[$tab])): ?>

        <section class="khung">

            <h2><?= h($menu_rieng[$tab][0]) ?></h2>

            <p>
                Tra cứu dữ liệu thực tế • Tối đa 100 bản ghi
            </p>

            <?php if ($loi_nghiep_vu): ?>

                <div class="that_bai">
                    <?= h($loi_nghiep_vu) ?>
                </div>

            <?php elseif (!$du_lieu_nghiep_vu): ?>

                <div class="du_lieu_trong">

                    <i class="bi bi-inbox"></i>

                    <h3>Chưa có dữ liệu phù hợp</h3>

                </div>

            <?php else: ?>

                <div style="overflow-x:auto">

                    <table style="
                        width:100%;
                        border-collapse:collapse;
                        text-align:left;
                    ">

                        <thead>

                            <tr>

                                <?php foreach (
                                    array_keys($du_lieu_nghiep_vu[0])
                                    as $cot
                                ): ?>

                                    <th style="
                                        padding:12px;
                                        background:#f1e5d6;
                                        color:#38291f;
                                    ">

                                        <?= h($cot) ?>

                                    </th>

                                <?php endforeach; ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $du_lieu_nghiep_vu as $dong
                            ): ?>

                                <tr>

                                    <?php foreach (
                                        $dong as $gia_tri
                                    ): ?>

                                        <td style="
                                            padding:12px;
                                            border-bottom:1px solid #e9e1d7;
                                            overflow-wrap:anywhere;
                                        ">

                                            <?= h($gia_tri ?? '—') ?>

                                        </td>

                                    <?php endforeach; ?>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    <!-- TRANG TONG QUAN -->

    <?php elseif ($tab === 'tong_quan'): ?>

        <section class="khung">

            <h2>Nghiệp vụ của bạn</h2>

            <div style="
                display:grid;
                grid-template-columns:repeat(
                    auto-fit,
                    minmax(180px,1fr)
                );
                gap:14px;
            ">

                <?php foreach ($menu_rieng as $ma => $m): ?>

                    <a class="the_thong_ke"
                       href="?tab=<?= h($ma) ?>">

                        <i class="bi <?= h($m[1]) ?>"></i>

                        <?= h($m[0]) ?> →

                    </a>

                <?php endforeach; ?>

            </div>

            <p>
                <a href="?tab=cong_viec">
                    Xem công việc Admin giao →
                </a>
            </p>

        </section>

    <!-- HO SO CA NHAN -->

    <?php elseif ($tab === 'tai_khoan'): ?>

        <section class="khung">

            <h2>Hồ sơ cá nhân</h2>

            <p>
                <b>Họ tên:</b>
                <?= h($nhan_vien['Ho_Ten']) ?>
            </p>

            <p>
                <b>Tài khoản:</b>
                <?= h($nhan_vien['Ten_Dang_Nhap']) ?>
            </p>

            <p>
                <b>Chức vụ:</b>
                <?= h($chuc_vu) ?>
            </p>

            <p>
                <b>Email:</b>
                <?= h($nhan_vien['Email']) ?>
            </p>

            <p>
                <b>Điện thoại:</b>

                <?= h(
                    $nhan_vien['So_Dien_Thoai']
                    ?: 'Chưa cập nhật'
                ) ?>
            </p>

            <hr>

            <h2>Đổi mật khẩu</h2>

            <form method="POST"
                  action="xu_ly_cong_viec.php">

                <input type="hidden"
                       name="ma_bao_mat"
                       value="<?= h($token) ?>">

                <label>Mật khẩu hiện tại</label>

                <input type="password"
                       name="mat_khau_cu"
                       required>

                <label>Mật khẩu mới</label>

                <input type="password"
                       name="mat_khau_moi"
                       minlength="12"
                       maxlength="72"
                       required>

                <label>Xác nhận mật khẩu mới</label>

                <input type="password"
                       name="xac_nhan_mat_khau"
                       required>

                <button name="hanh_dong"
                        value="doi_mat_khau">

                    Đổi mật khẩu

                </button>

            </form>

        </section>

    <!-- THONG BAO -->

    <?php elseif ($tab === 'thong_bao'): ?>

        <section class="khung">

            <h2>Thông báo của tôi</h2>

            <?php if (!$danh_sach_tb): ?>

                <p>Chưa có thông báo mới.</p>

            <?php endif; ?>

            <?php foreach ($danh_sach_tb as $tb): ?>

                <article class="cong_viec">

                    <h3><?= h($tb['Tieu_De']) ?></h3>

                    <p>
                        <?= nl2br(h($tb['Noi_Dung'])) ?>
                    </p>

                    <small><?= h($tb['Ngay_Tao']) ?></small>

                    <?php if (!$tb['Da_Doc']): ?>

                        <form method="POST"
                              action="xu_ly_cong_viec.php">

                            <input type="hidden"
                                   name="ma_bao_mat"
                                   value="<?= h($token) ?>">

                            <input type="hidden"
                                   name="ma_thong_bao"
                                   value="<?= (int)$tb['Ma_Thong_Bao'] ?>">

                            <button name="hanh_dong"
                                    value="da_doc">

                                Đánh dấu đã đọc

                            </button>

                        </form>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </section>

    <!-- CONG VIEC DUOC GIAO -->

    <?php else: ?>

        <section class="khung">

            <div class="dau_khung">

                <h2>Công việc được giao</h2>

                <a href="?tab=cong_viec">
                    Xem tất cả
                </a>

            </div>

            <?php

            $loc = $_GET['loc'] ?? '';
            $co_viec = false;

            ?>

            <?php foreach ($cong_viec as $cv): ?>

                <?php

                if (
                    $loc !== '' &&
                    $cv['Trang_Thai'] !== $loc
                ) {
                    continue;
                }

                $co_viec = true;

                ?>

                <article class="cong_viec">

                    <div class="dau_cong_viec">

                        <small>

                            CV<?= str_pad(
                                $cv['Ma_Cong_Viec'],
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) ?>

                        </small>

                        <span class="trang_thai <?= h($cv['Trang_Thai']) ?>">

                            <?= h(
                                $trang_thai[$cv['Trang_Thai']]
                            ) ?>

                        </span>

                    </div>

                    <h3><?= h($cv['Tieu_De']) ?></h3>

                    <p><?= nl2br(h($cv['Mo_Ta'])) ?></p>

                    <div class="thong_tin_viec">

                        <span>

                            <i class="bi bi-person"></i>

                            Người giao:
                            <?= h($cv['Ten_Nguoi_Giao']) ?>

                        </span>

                        <span>

                            <i class="bi bi-calendar"></i>

                            Hạn:
                            <?= h($cv['Han_Hoan_Thanh']) ?>

                        </span>

                        <span>

                            Ưu tiên:

                            <?= h(
                                $uu_tien[$cv['Muc_Do_Uu_Tien']]
                            ) ?>

                        </span>

                    </div>

                    <?php if ($cv['Qua_Han']): ?>

                        <p class="qua_han">
                            Công việc đã quá hạn!
                        </p>

                    <?php endif; ?>

                    <p>
                        Tiến độ: <?= (int)$cv['Tien_Do'] ?>%
                    </p>

                    <div class="thanh_tien_do">

                        <div style="
                            width:<?= (int)$cv['Tien_Do'] ?>%
                        "></div>

                    </div>

                    <?php if ($cv['Nhan_Xet']): ?>

                        <div class="nhan_xet">

                            <b>Nhận xét của Admin:</b>

                            <p>
                                <?= nl2br(h($cv['Nhan_Xet'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <?php if ($cv['Ket_Qua']): ?>

                        <div class="nhan_xet">

                            <b>Báo cáo đã lưu:</b>

                            <p>
                                <?= nl2br(h($cv['Ket_Qua'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <?php if ($cv['Diem_Danh_Gia']): ?>

                        <p class="diem">

                            Đánh giá:

                            <?= (int)$cv['Diem_Danh_Gia'] ?>/5 ★

                        </p>

                    <?php endif; ?>

                    <!-- TIEP NHAN CONG VIEC -->

                    <?php if (
                        $cv['Trang_Thai'] === 'ChoTiepNhan'
                    ): ?>

                        <form method="POST"
                              action="xu_ly_cong_viec.php">

                            <input type="hidden"
                                   name="ma_bao_mat"
                                   value="<?= h($token) ?>">

                            <input type="hidden"
                                   name="ma_cong_viec"
                                   value="<?= (int)$cv['Ma_Cong_Viec'] ?>">

                            <button name="hanh_dong"
                                    value="tiep_nhan">

                                Tiếp nhận công việc

                            </button>

                        </form>

                    <!-- CAP NHAT TIEN DO -->

                    <?php elseif (
                        $cv['Trang_Thai'] === 'DangThucHien'
                    ): ?>

                        <form method="POST"
                              action="xu_ly_cong_viec.php">

                            <input type="hidden"
                                   name="ma_bao_mat"
                                   value="<?= h($token) ?>">

                            <input type="hidden"
                                   name="ma_cong_viec"
                                   value="<?= (int)$cv['Ma_Cong_Viec'] ?>">

                            <label>
                                Cập nhật tiến độ (%)
                            </label>

                            <input type="number"
                                   name="tien_do"
                                   min="0"
                                   max="99"
                                   value="<?= min(99, (int)$cv['Tien_Do']) ?>"
                                   required>

                            <label>
                                Báo cáo kết quả công việc
                            </label>

                            <textarea name="ket_qua"
                                      rows="4"
                                      maxlength="5000"
                                      placeholder="Nhập nội dung công việc đã thực hiện..."><?= h($cv['Ket_Qua'] ?? '') ?></textarea>

                            <div class="thao_tac">

                                <button name="hanh_dong"
                                        value="cap_nhat">

                                    Lưu tiến độ

                                </button>

                                <button name="hanh_dong"
                                        value="gui_ket_qua"
                                        class="nut_xanh">

                                    Gửi kết quả cho Admin

                                </button>

                            </div>

                        </form>

                    <?php elseif (
                        $cv['Trang_Thai'] === 'ChoKiemTra'
                    ): ?>

                        <p class="nhan_xet">

                            Đã gửi kết quả.
                            Đang chờ Admin kiểm tra.

                        </p>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

            <?php if (!$co_viec): ?>

                <div class="du_lieu_trong">

                    <i class="bi bi-clipboard"></i>

                    <h3>Chưa có công việc phù hợp</h3>

                    <p>
                        Nhiệm vụ Admin giao sẽ xuất hiện tại đây.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <footer>
        PET PLANET © 2026 — Employee Workspace
    </footer>

</main>

</body>
</html>

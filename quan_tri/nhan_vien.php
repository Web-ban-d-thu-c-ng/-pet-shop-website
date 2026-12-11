
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

date_default_timezone_set('Asia/Ho_Chi_Minh');

function nv_html($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$token = tao_ma_bao_mat();

$thong_bao = $_SESSION['thong_bao_cong_viec'] ?? '';
$loi = $_SESSION['loi_cong_viec'] ?? '';

unset(
    $_SESSION['thong_bao_cong_viec'],
    $_SESSION['loi_cong_viec']
);

$vai_tro = [
    'NhanVienKho' => 'Nhân viên kho',
    'ThuNgan' => 'Thu ngân',
    'NhanVien' => 'Nhân viên bán hàng',
    'NhanVienHoTro' => 'Nhân viên hỗ trợ'
];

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

// LAY DANH SACH NHAN VIEN

$nhan_vien = $ket_noi->query("
    SELECT
        nd.Ma_Nguoi_Dung,
        nd.Ho_Ten,
        nd.Ten_Dang_Nhap,
        nd.Email,
        nd.So_Dien_Thoai,
        nd.Vai_Tro,
        CAST(nd.Trang_Thai AS UNSIGNED) AS Hoat_Dong,

        COUNT(cv.Ma_Cong_Viec) AS Tong_Viec,

        SUM(CASE
            WHEN cv.Trang_Thai = 'HoanThanh'
            THEN 1 ELSE 0 END) AS Hoan_Thanh,

        SUM(CASE
            WHEN cv.Trang_Thai = 'DangThucHien'
            THEN 1 ELSE 0 END) AS Dang_Lam,

        SUM(CASE
            WHEN cv.Trang_Thai = 'DaHuy'
            THEN 1 ELSE 0 END) AS Da_Huy,

        SUM(CASE
            WHEN cv.Han_Hoan_Thanh < NOW()
            AND cv.Trang_Thai NOT IN ('HoanThanh','DaHuy')
            THEN 1 ELSE 0 END) AS Qua_Han,

        AVG(cv.Diem_Danh_Gia) AS Diem_Trung_Binh

    FROM nguoi_dung nd

    LEFT JOIN cong_viec cv
        ON cv.Nguoi_Nhan = nd.Ma_Nguoi_Dung

    WHERE nd.Vai_Tro IN (
        'NhanVienKho',
        'ThuNgan',
        'NhanVien',
        'NhanVienHoTro'
    )

    GROUP BY
        nd.Ma_Nguoi_Dung,
        nd.Ho_Ten,
        nd.Ten_Dang_Nhap,
        nd.Email,
        nd.So_Dien_Thoai,
        nd.Vai_Tro,
        nd.Trang_Thai

    ORDER BY nd.Ma_Nguoi_Dung

")->fetchAll(PDO::FETCH_ASSOC);

// THONG KE CONG VIEC

$thong_ke = $ket_noi->query("
    SELECT
        COUNT(*) AS Tong,

        COUNT(CASE WHEN Trang_Thai = 'ChoTiepNhan'
            THEN 1 END) AS Cho_Nhan,

        COUNT(CASE WHEN Trang_Thai = 'DangThucHien'
            THEN 1 END) AS Dang_Lam,

        COUNT(CASE WHEN Trang_Thai = 'ChoKiemTra'
            THEN 1 END) AS Cho_Kiem_Tra,

        COUNT(CASE WHEN Trang_Thai = 'HoanThanh'
            THEN 1 END) AS Hoan_Thanh,

        COUNT(CASE WHEN Trang_Thai = 'DaHuy'
            THEN 1 END) AS Da_Huy,

        COUNT(CASE
            WHEN Han_Hoan_Thanh < NOW()
            AND Trang_Thai NOT IN ('HoanThanh','DaHuy')
            THEN 1 END) AS Qua_Han

    FROM cong_viec

")->fetch(PDO::FETCH_ASSOC);

$tong_hop_le = $thong_ke['Tong'] - $thong_ke['Da_Huy'];

$ty_le = $tong_hop_le > 0
    ? round($thong_ke['Hoan_Thanh'] / $tong_hop_le * 100)
    : 0;

// TIM KIEM VA LOC

$tab = $_GET['tab'] ?? 'cong_viec';

if (!in_array($tab, ['cong_viec','nhan_vien','hieu_suat'], true)) {
    $tab = 'cong_viec';
}

$loc = $_GET['loc'] ?? 'TatCa';
$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$ma_nv = (int)($_GET['ma_nv'] ?? 0);

$dieu_kien = ['1 = 1'];
$tham_so = [];

if (isset($trang_thai[$loc])) {
    $dieu_kien[] = 'cv.Trang_Thai = ?';
    $tham_so[] = $loc;
}

if ($loc === 'QuaHan') {
    $dieu_kien[] = "
        cv.Han_Hoan_Thanh < NOW()
        AND cv.Trang_Thai NOT IN ('HoanThanh','DaHuy')
    ";
}

if ($ma_nv > 0) {
    $dieu_kien[] = 'cv.Nguoi_Nhan = ?';
    $tham_so[] = $ma_nv;
}

if ($tu_khoa !== '') {
    $dieu_kien[] = "
        (cv.Tieu_De LIKE ?
        OR cv.Mo_Ta LIKE ?
        OR nd.Ho_Ten LIKE ?)
    ";

    $tim = '%' . $tu_khoa . '%';

    array_push($tham_so, $tim, $tim, $tim);
}

$stmt = $ket_noi->prepare("
    SELECT
        cv.*,
        nd.Ho_Ten AS Ten_Nhan_Vien,
        nd.Vai_Tro,
        ng.Ho_Ten AS Ten_Nguoi_Giao,

        CASE
            WHEN cv.Han_Hoan_Thanh < NOW()
            AND cv.Trang_Thai NOT IN ('HoanThanh','DaHuy')
            THEN 1 ELSE 0
        END AS Qua_Han

    FROM cong_viec cv

    INNER JOIN nguoi_dung nd
        ON nd.Ma_Nguoi_Dung = cv.Nguoi_Nhan

    INNER JOIN nguoi_dung ng
        ON ng.Ma_Nguoi_Dung = cv.Nguoi_Giao

    WHERE " . implode(' AND ', $dieu_kien) . "

    ORDER BY
        FIELD(cv.Trang_Thai,
            'ChoKiemTra',
            'DangThucHien',
            'ChoTiepNhan',
            'HoanThanh',
            'DaHuy'
        ),
        cv.Han_Hoan_Thanh ASC
");

$stmt->execute($tham_so);

$cong_viec = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cac_the = [
    ['Tổng công việc','Tong','TatCa','clipboard-data'],
    ['Chờ tiếp nhận','Cho_Nhan','ChoTiepNhan','inbox'],
    ['Đang thực hiện','Dang_Lam','DangThucHien','hourglass-split'],
    ['Chờ kiểm tra','Cho_Kiem_Tra','ChoKiemTra','clipboard-check'],
    ['Hoàn thành','Hoan_Thanh','HoanThanh','check-circle'],
    ['Quá hạn','Qua_Han','QuaHan','exclamation-circle']
];

$menu = [
    ['grid','Tổng quan','trang_chu.php'],
    ['bar-chart','Phân tích & Báo cáo','thong_ke.php'],
    ['bag','Đơn hàng','don_hang.php'],
    ['box-seam','Sản phẩm','san_pham.php'],
    ['collection','Danh mục','danh_muc.php'],
    ['boxes','Kho hàng','kho_hang.php'],
    ['clipboard-plus','Nhập hàng','nhap_hang.php'],
    ['wallet2','Thanh toán','thanh_toan.php'],
    ['truck','Vận chuyển','van_chuyen.php'],
    ['people','Khách hàng','khach_hang.php'],
    ['person-badge','Nhân viên','nhan_vien.php'],
    ['star','Đánh giá','danh_gia.php'],
    ['headset','Hỗ trợ','ho_tro.php']
];

$co_nhan_vien = false;

foreach ($nhan_vien as $nv) {
    if ((int)$nv['Hoat_Dong'] === 1) {
        $co_nhan_vien = true;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Quản lý nhân viên | PET PLANET</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
          href="../css/quan_tri_nhan_vien.css?v=1">

</head>

<body>

<aside class="thanh_ben">

    <div class="thuong_hieu">PET PLANET</div>
    <div class="phu_de">MANAGEMENT SYSTEM</div>

    <div class="ten_nhom">QUẢN TRỊ HỆ THỐNG</div>

    <?php foreach ($menu as $m): ?>

        <a href="<?= nv_html($m[2]) ?>"
           class="<?= $m[2] === 'nhan_vien.php' ? 'dang_chon' : '' ?>">

            <i class="bi bi-<?= nv_html($m[0]) ?>"></i>

            <?= nv_html($m[1]) ?>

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

        <span>Quản trị / Nhân sự & Điều phối</span>

        <span>
            <i class="bi bi-person-circle"></i>
            <?= nv_html($quan_tri_vien['Ho_Ten'] ?? 'Admin') ?>
        </span>

    </header>

    <section class="dau_trang">

        <div>

            <span class="nhan_nho">WORKFORCE MANAGEMENT</span>

            <h1>Quản lý nhân sự & Công việc</h1>

            <p>Điều phối đội ngũ, theo dõi tiến độ và hiệu suất làm việc.</p>

        </div>

        <button class="nut_chinh"
                onclick="moGiaoViec()"
                <?= !$co_nhan_vien ? 'disabled' : '' ?>>

            <i class="bi bi-plus-lg"></i>
            Giao công việc

        </button>

    </section>

    <?php if ($thong_bao): ?>

        <div class="thong_bao thanh_cong">
            <?= nv_html($thong_bao) ?>
        </div>

    <?php endif; ?>

    <?php if ($loi): ?>

        <div class="thong_bao that_bai">
            <?= nv_html($loi) ?>
        </div>

    <?php endif; ?>

    <section class="banner_nhan_su">

        <div>

            <span>OPERATION MANAGEMENT CENTER</span>

            <h2>Hiệu suất vận hành đội ngũ</h2>

            <p>Quản lý tập trung mọi nhiệm vụ của PET PLANET.</p>

            <div class="so_lieu_banner">

                <div>
                    <strong><?= count($nhan_vien) ?></strong>
                    <small>Nhân viên</small>
                </div>

                <div>
                    <strong><?= (int)$thong_ke['Tong'] ?></strong>
                    <small>Công việc</small>
                </div>

                <div>
                    <strong><?= $ty_le ?>%</strong>
                    <small>Hoàn thành</small>
                </div>

            </div>

        </div>

        <div class="vong_tien_do"
             style="--phan_tram: <?= $ty_le ?>%">

            <div>
                <strong><?= $ty_le ?>%</strong>
                <small>Tiến độ chung</small>
            </div>

        </div>

    </section>

    <section class="luoi_thong_ke">

        <?php foreach ($cac_the as $the): ?>

            <a href="?tab=cong_viec&loc=<?= $the[2] ?>"
               class="the_thong_ke <?= $loc === $the[2] ? 'the_dang_chon' : '' ?>">

                <div class="icon_thong_ke">
                    <i class="bi bi-<?= $the[3] ?>"></i>
                </div>

                <span><?= $the[0] ?></span>

                <strong><?= (int)$thong_ke[$the[1]] ?></strong>

            </a>

        <?php endforeach; ?>

    </section>

    <nav class="thanh_tab">

        <a href="?tab=cong_viec"
           class="<?= $tab === 'cong_viec' ? 'tab_chon' : '' ?>">

            <i class="bi bi-kanban"></i>
            Quản lý công việc

        </a>

        <a href="?tab=nhan_vien"
           class="<?= $tab === 'nhan_vien' ? 'tab_chon' : '' ?>">

            <i class="bi bi-people"></i>
            Đội ngũ nhân viên

        </a>

        <a href="?tab=hieu_suat"
           class="<?= $tab === 'hieu_suat' ? 'tab_chon' : '' ?>">

            <i class="bi bi-graph-up-arrow"></i>
            Hiệu suất làm việc

        </a>

    </nav>

    <?php if ($tab === 'cong_viec'): ?>

        <section class="khung_danh_sach">

            <div class="dau_danh_sach">

                <div>
                    <h2>Danh sách công việc</h2>
                    <p><?= count($cong_viec) ?> công việc phù hợp</p>
                </div>

            </div>

            <form method="GET" class="bo_loc">

                <input type="hidden"
                       name="tab"
                       value="cong_viec">

                <input type="search"
                       name="tu_khoa"
                       value="<?= nv_html($tu_khoa) ?>"
                       placeholder="Tìm công việc, nhân viên...">

                <select name="ma_nv">

                    <option value="0">Tất cả nhân viên</option>

                    <?php foreach ($nhan_vien as $nv): ?>

                        <option value="<?= $nv['Ma_Nguoi_Dung'] ?>"
                            <?= $ma_nv === (int)$nv['Ma_Nguoi_Dung'] ? 'selected' : '' ?>>

                            <?= nv_html($nv['Ho_Ten']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <select name="loc">

                    <option value="TatCa">Tất cả trạng thái</option>

                    <?php foreach ($trang_thai + ['QuaHan'=>'Quá hạn'] as $k=>$v): ?>

                        <option value="<?= $k ?>"
                            <?= $loc === $k ? 'selected' : '' ?>>

                            <?= $v ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="nut_chinh">
                    <i class="bi bi-search"></i> Tìm kiếm
                </button>

            </form>

            <?php if (!$cong_viec): ?>

                <div class="du_lieu_trong">

                    <i class="bi bi-clipboard-plus"></i>

                    <h3>Chưa có công việc phù hợp</h3>

                    <p>Hãy giao nhiệm vụ mới cho nhân viên.</p>

                </div>

            <?php endif; ?>

            <div class="bang_cuon">

                <table>

                    <thead>

                        <tr>
                            <th>Công việc</th>
                            <th>Nhân viên phụ trách</th>
                            <th>Ưu tiên</th>
                            <th>Thời hạn</th>
                            <th>Tiến độ</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($cong_viec as $cv): ?>

                        <?php $ma = (int)$cv['Ma_Cong_Viec']; ?>

                        <tr>

                            <td>

                                <small class="ma_cong_viec">
                                    CV<?= str_pad($ma, 4, '0', STR_PAD_LEFT) ?>
                                </small>

                                <strong>
                                    <?= nv_html($cv['Tieu_De']) ?>
                                </strong>

                            </td>

                            <td>

                                <?= nv_html($cv['Ten_Nhan_Vien']) ?>

                                <small>
                                    <?= nv_html($vai_tro[$cv['Vai_Tro']] ?? '') ?>
                                </small>

                            </td>

                            <td>

                                <span class="uu_tien <?= nv_html($cv['Muc_Do_Uu_Tien']) ?>">

                                    <?= nv_html($uu_tien[$cv['Muc_Do_Uu_Tien']] ?? '') ?>

                                </span>

                            </td>

                            <td>

                                <?= date('d/m/Y', strtotime($cv['Han_Hoan_Thanh'])) ?>

                                <small>
                                    <?= date('H:i', strtotime($cv['Han_Hoan_Thanh'])) ?>
                                </small>

                                <?php if ($cv['Qua_Han']): ?>

                                    <small class="qua_han">Đã quá hạn</small>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="thanh_tien_do">

                                    <div style="width:<?= (int)$cv['Tien_Do'] ?>%"></div>

                                </div>

                                <small><?= (int)$cv['Tien_Do'] ?>%</small>

                            </td>

                            <td>

                                <span class="trang_thai <?= nv_html($cv['Trang_Thai']) ?>">

                                    <?= nv_html($trang_thai[$cv['Trang_Thai']] ?? '') ?>

                                </span>

                            </td>

                            <td>

                                <button class="nut_phu"
                                        onclick="moHop('cv_<?= $ma ?>')">

                                    <i class="bi bi-eye"></i>
                                    Chi tiết

                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php else: ?>

        <section class="luoi_nhan_vien">

            <?php foreach ($nhan_vien as $nv): ?>

                <?php
                $tong = $nv['Tong_Viec'] - $nv['Da_Huy'];

                $phan_tram = $tong > 0
                    ? round($nv['Hoan_Thanh'] / $tong * 100)
                    : 0;
                ?>

                <article class="the_nhan_vien">

                    <div class="dau_nhan_vien">

                        <div class="avatar">
                            <?= nv_html(mb_substr($nv['Ho_Ten'],0,1)) ?>
                        </div>

                        <span class="trang_thai <?= $nv['Hoat_Dong'] ? 'HoanThanh' : 'DaHuy' ?>">

                            <?= $nv['Hoat_Dong'] ? 'Hoạt động' : 'Đã khóa' ?>

                        </span>

                    </div>

                    <h3><?= nv_html($nv['Ho_Ten']) ?></h3>

                    <span class="chuc_vu">
                        <?= nv_html($vai_tro[$nv['Vai_Tro']] ?? '') ?>
                    </span>

                    <div class="thong_tin_nv">

                        <p>
                            <i class="bi bi-person"></i>
                            <?= nv_html($nv['Ten_Dang_Nhap']) ?>
                        </p>

                        <p>
                            <i class="bi bi-envelope"></i>
                            <?= nv_html($nv['Email']) ?>
                        </p>

                        <p>
                            <i class="bi bi-telephone"></i>
                            <?= nv_html($nv['So_Dien_Thoai'] ?: 'Chưa cập nhật') ?>
                        </p>

                    </div>

                    <div class="thong_ke_nv">

                        <div>
                            <strong><?= (int)$tong ?></strong>
                            <small>Được giao</small>
                        </div>

                        <div>
                            <strong><?= (int)$nv['Dang_Lam'] ?></strong>
                            <small>Đang làm</small>
                        </div>

                        <div>
                            <strong><?= (int)$nv['Hoan_Thanh'] ?></strong>
                            <small>Hoàn thành</small>
                        </div>

                    </div>

                    <div class="dong_hieu_suat">
                        <span>Tỷ lệ hoàn thành</span>
                        <b><?= $phan_tram ?>%</b>
                    </div>

                    <div class="thanh_tien_do">
                        <div style="width:<?= $phan_tram ?>%"></div>
                    </div>

                    <p class="qua_han">
                        <?= (int)$nv['Qua_Han'] ?> công việc quá hạn
                    </p>

                    <p class="diem_danh_gia">

                        ★ <?= $nv['Diem_Trung_Binh'] !== null
                            ? number_format($nv['Diem_Trung_Binh'],1) . '/5'
                            : 'Chưa được đánh giá' ?>

                    </p>

                    <div class="thao_tac">

                        <a class="nut_phu"
                           href="?tab=cong_viec&ma_nv=<?= $nv['Ma_Nguoi_Dung'] ?>">

                            Xem công việc

                        </a>

                        <button class="nut_chinh"
                                onclick="moGiaoViec(<?= $nv['Ma_Nguoi_Dung'] ?>)"
                                <?= !$nv['Hoat_Dong'] ? 'disabled' : '' ?>>

                            Giao việc

                        </button>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

    <footer>
        PET PLANET © 2026 — Workforce Management
    </footer>

</main>

<!-- HOP GIAO CONG VIEC -->

<dialog id="hop_giao_viec" class="hop_thoai">

    <div class="dau_hop">

        <div>
            <span class="nhan_nho">NEW ASSIGNMENT</span>
            <h2>Giao công việc mới</h2>
        </div>

        <button onclick="dongHop(this)">×</button>

    </div>

    <form method="POST" action="xu_ly_cong_viec.php">

        <input type="hidden"
               name="ma_bao_mat"
               value="<?= nv_html($token) ?>">

        <input type="hidden"
               name="hanh_dong"
               value="giao_viec">

        <label>Tên công việc</label>

        <input name="tieu_de"
               maxlength="200"
               placeholder="Ví dụ: Kiểm kê kho hàng tháng 12"
               required>

        <label>Nhân viên phụ trách</label>

        <select name="nguoi_nhan"
                id="nguoi_nhan"
                required>

            <option value="">Chọn nhân viên</option>

            <?php foreach ($nhan_vien as $nv): ?>

                <?php if ($nv['Hoat_Dong']): ?>

                    <option value="<?= $nv['Ma_Nguoi_Dung'] ?>">

                        <?= nv_html($nv['Ho_Ten']) ?>
                        — <?= nv_html($vai_tro[$nv['Vai_Tro']] ?? '') ?>

                    </option>

                <?php endif; ?>

            <?php endforeach; ?>

        </select>

        <div class="luoi_form">

            <div>

                <label>Loại công việc</label>

                <select name="loai_cong_viec">

                    <option value="KhoHang">Kho hàng</option>
                    <option value="ThanhToan">Thanh toán</option>
                    <option value="BanHang">Bán hàng</option>
                    <option value="HoTro">Hỗ trợ khách hàng</option>
                    <option value="Khac">Công việc khác</option>

                </select>

            </div>

            <div>

                <label>Mức độ ưu tiên</label>

                <select name="muc_do_uu_tien">

                    <?php foreach ($uu_tien as $k=>$v): ?>

                        <option value="<?= $k ?>"
                            <?= $k === 'TrungBinh' ? 'selected' : '' ?>>

                            <?= $v ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <label>Hạn hoàn thành</label>

        <input type="datetime-local"
               name="han_hoan_thanh"
               min="<?= date('Y-m-d\TH:i') ?>"
               required>

        <label>Yêu cầu công việc</label>

        <textarea name="mo_ta"
                  rows="5"
                  maxlength="5000"
                  placeholder="Mô tả chi tiết nhiệm vụ và kết quả cần đạt..."
                  required></textarea>

        <div class="chan_hop">

            <button type="button"
                    class="nut_phu"
                    onclick="dongHop(this)">

                Hủy

            </button>

            <button type="submit" class="nut_chinh">

                <i class="bi bi-send"></i>
                Giao công việc

            </button>

        </div>

    </form>

</dialog>

<!-- CHI TIET CONG VIEC -->

<?php foreach ($cong_viec as $cv): ?>

    <dialog id="cv_<?= (int)$cv['Ma_Cong_Viec'] ?>"
            class="hop_thoai">

        <div class="dau_hop">

            <h2>Chi tiết công việc</h2>

            <button onclick="dongHop(this)">×</button>

        </div>

        <h3><?= nv_html($cv['Tieu_De']) ?></h3>

        <div class="chi_tiet">

            <p>
                <b>Người giao:</b>
                <?= nv_html($cv['Ten_Nguoi_Giao']) ?>
            </p>

            <p>
                <b>Người phụ trách:</b>
                <?= nv_html($cv['Ten_Nhan_Vien']) ?>
            </p>

            <p>
                <b>Trạng thái:</b>
                <?= nv_html($trang_thai[$cv['Trang_Thai']] ?? '') ?>
            </p>

            <p>
                <b>Tiến độ:</b>
                <?= (int)$cv['Tien_Do'] ?>%
            </p>

            <p>
                <b>Ngày giao:</b>
                <?= date('d/m/Y H:i', strtotime($cv['Ngay_Giao'])) ?>
            </p>

            <p>
                <b>Hạn hoàn thành:</b>
                <?= date('d/m/Y H:i', strtotime($cv['Han_Hoan_Thanh'])) ?>
            </p>

        </div>

        <h4>Yêu cầu công việc</h4>

        <div class="noi_dung_bao_cao">
            <?= nl2br(nv_html($cv['Mo_Ta'])) ?>
        </div>

        <h4>Báo cáo của nhân viên</h4>

        <div class="noi_dung_bao_cao">
            <?= nl2br(nv_html($cv['Ket_Qua'] ?: 'Chưa gửi kết quả.')) ?>
        </div>

        <?php if (!empty($cv['Nhan_Xet'])): ?>

            <h4>Nhận xét của quản trị viên</h4>

            <div class="noi_dung_bao_cao">
                <?= nl2br(nv_html($cv['Nhan_Xet'])) ?>
            </div>

        <?php endif; ?>

        <?php if ($cv['Trang_Thai'] === 'ChoKiemTra'): ?>

            <form method="POST"
                  action="xu_ly_cong_viec.php">

                <input type="hidden"
                       name="ma_bao_mat"
                       value="<?= nv_html($token) ?>">

                <input type="hidden"
                       name="ma_cong_viec"
                       value="<?= $cv['Ma_Cong_Viec'] ?>">

                <label>Nhận xét kết quả</label>

                <textarea name="nhan_xet"
                          maxlength="2000"
                          rows="3"
                          required></textarea>

                <label>Điểm đánh giá</label>

                <select name="diem_danh_gia">

                    <option value="5">5 sao — Xuất sắc</option>
                    <option value="4">4 sao — Tốt</option>
                    <option value="3">3 sao — Đạt yêu cầu</option>
                    <option value="2">2 sao — Cần cải thiện</option>
                    <option value="1">1 sao — Chưa tốt</option>

                </select>

                <div class="chan_hop">

                    <button class="nut_phu"
                            name="hanh_dong"
                            value="lam_lai">

                        Yêu cầu làm lại

                    </button>

                    <button class="nut_chinh"
                            name="hanh_dong"
                            value="duyet">

                        Duyệt hoàn thành

                    </button>

                </div>

            </form>

        <?php endif; ?>

        <?php if (in_array($cv['Trang_Thai'],
            ['ChoTiepNhan','DangThucHien','ChoKiemTra'],true)): ?>

            <form method="POST"
                  action="xu_ly_cong_viec.php"
                  class="form_huy">

                <input type="hidden"
                       name="ma_bao_mat"
                       value="<?= nv_html($token) ?>">

                <input type="hidden"
                       name="ma_cong_viec"
                       value="<?= $cv['Ma_Cong_Viec'] ?>">

                <input type="hidden"
                       name="hanh_dong"
                       value="huy">

                <label>Lý do hủy công việc</label>

                <textarea name="nhan_xet"
                          maxlength="2000"
                          rows="2"
                          required></textarea>

                <button class="nut_huy"
                        onclick="return confirm('Xác nhận hủy công việc này?')">

                    Hủy công việc

                </button>

            </form>

        <?php endif; ?>

    </dialog>

<?php endforeach; ?>

<script src="../js/quan_tri_nhan_vien.js?v=1"></script>

</body>
</html>

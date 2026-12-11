
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

function dg_html($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$token = tao_ma_bao_mat();

$thong_bao = $_SESSION['thong_bao_danh_gia'] ?? '';
$loi = $_SESSION['loi_danh_gia'] ?? '';

unset(
    $_SESSION['thong_bao_danh_gia'],
    $_SESSION['loi_danh_gia']
);

// THONG KE DANH GIA

$thong_ke = $ket_noi->query("
    SELECT
        COUNT(*) AS Tong,
        COALESCE(AVG(So_Sao), 0) AS Trung_Binh,
        COUNT(CASE WHEN Trang_Thai = 'ChoDuyet' THEN 1 END) AS Cho_Duyet,
        COUNT(CASE WHEN Trang_Thai = 'HienThi' THEN 1 END) AS Hien_Thi,
        COUNT(CASE WHEN Trang_Thai = 'DaAn' THEN 1 END) AS Da_An,
        COUNT(CASE WHEN So_Sao <= 2 THEN 1 END) AS Tieu_Cuc,
        COUNT(CASE WHEN Phan_Hoi IS NULL OR Phan_Hoi = '' THEN 1 END) AS Chua_Phan_Hoi
    FROM danh_gia
")->fetch(PDO::FETCH_ASSOC);

$phan_bo = array_fill(1, 5, 0);

$du_lieu_sao = $ket_noi->query("
    SELECT So_Sao, COUNT(*) AS So_Luong
    FROM danh_gia
    GROUP BY So_Sao
")->fetchAll(PDO::FETCH_ASSOC);

foreach ($du_lieu_sao as $s) {
    $phan_bo[(int)$s['So_Sao']] = (int)$s['So_Luong'];
}

// BO LOC

$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$loc = $_GET['loc'] ?? 'TatCa';
$so_sao = (int)($_GET['so_sao'] ?? 0);

$dieu_kien = ['1 = 1'];
$tham_so = [];

if ($tu_khoa !== '') {
    $dieu_kien[] = "(
        nd.Ho_Ten LIKE ?
        OR sp.Ten_San_Pham LIKE ?
        OR dg.Noi_Dung LIKE ?
    )";

    $tim = '%' . $tu_khoa . '%';

    array_push($tham_so, $tim, $tim, $tim);
}

if (in_array($loc, ['ChoDuyet', 'HienThi', 'DaAn'], true)) {
    $dieu_kien[] = 'dg.Trang_Thai = ?';
    $tham_so[] = $loc;
}

if ($loc === 'TieuCuc') {
    $dieu_kien[] = 'dg.So_Sao <= 2';
}

if ($loc === 'ChuaPhanHoi') {
    $dieu_kien[] = "(dg.Phan_Hoi IS NULL OR dg.Phan_Hoi = '')";
}

if ($so_sao >= 1 && $so_sao <= 5) {
    $dieu_kien[] = 'dg.So_Sao = ?';
    $tham_so[] = $so_sao;
}

$sql = "
    SELECT
        dg.*,
        nd.Ho_Ten,
        nd.Email,
        sp.Ten_San_Pham,
        sp.Hinh_Anh,
        dh.Ma_Don_Hang,
        dh.Trang_Thai AS Trang_Thai_Don,
        dh.Ma_Nguoi_Dung AS Chu_Don_Hang
    FROM danh_gia dg
    INNER JOIN nguoi_dung nd
        ON nd.Ma_Nguoi_Dung = dg.Ma_Nguoi_Dung
    INNER JOIN chi_tiet_don_hang ct
        ON ct.Ma_Chi_Tiet_Don_Hang = dg.Ma_Chi_Tiet_Don_Hang
    INNER JOIN san_pham sp
        ON sp.Ma_San_Pham = ct.Ma_San_Pham
    INNER JOIN don_hang dh
        ON dh.Ma_Don_Hang = ct.Ma_Don_Hang
    WHERE " . implode(' AND ', $dieu_kien) . "
    ORDER BY dg.Ngay_Tao DESC, dg.Ma_Danh_Gia DESC
";

$stmt = $ket_noi->prepare($sql);
$stmt->execute($tham_so);

$danh_sach = $stmt->fetchAll(PDO::FETCH_ASSOC);

// PHAN TRANG

$tong_ket_qua = count($danh_sach);
$so_dong = 10;
$tong_trang = max(1, (int)ceil($tong_ket_qua / $so_dong));
$trang = min($tong_trang, max(1, (int)($_GET['trang'] ?? 1)));

$danh_sach = array_slice(
    $danh_sach,
    ($trang - 1) * $so_dong,
    $so_dong
);

// HINH ANH DANH GIA

$anh_danh_gia = [];

if ($danh_sach) {
    $ids = array_column($danh_sach, 'Ma_Danh_Gia');
    $vi_tri = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $ket_noi->prepare("
        SELECT Ma_Danh_Gia, Hinh_Anh
        FROM hinh_anh_danh_gia
        WHERE Ma_Danh_Gia IN ($vi_tri)
    ");

    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $anh) {
        $anh_danh_gia[$anh['Ma_Danh_Gia']][] = $anh['Hinh_Anh'];
    }
}

$nhan_trang_thai = [
    'ChoDuyet' => 'Chờ duyệt',
    'HienThi' => 'Đang hiển thị',
    'DaAn' => 'Đã ẩn'
];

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

$cac_the = [
    ['Tổng đánh giá', 'Tong', 'TatCa', 'star'],
    ['Chờ kiểm duyệt', 'Cho_Duyet', 'ChoDuyet', 'clock-history'],
    ['Đang hiển thị', 'Hien_Thi', 'HienThi', 'eye'],
    ['Chưa phản hồi', 'Chua_Phan_Hoi', 'ChuaPhanHoi', 'chat-dots'],
    ['Đánh giá tiêu cực', 'Tieu_Cuc', 'TieuCuc', 'exclamation-circle'],
    ['Đã ẩn', 'Da_An', 'DaAn', 'eye-slash']
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Đánh giá khách hàng | PET PLANET</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
          href="../css/quan_tri_danh_gia.css?v=1">
</head>

<body>

<aside class="thanh_ben">

    <div class="thuong_hieu">PET PLANET</div>
    <div class="phu_de">MANAGEMENT SYSTEM</div>

    <div class="ten_nhom">QUẢN TRỊ HỆ THỐNG</div>

    <?php foreach ($menu as $m): ?>

        <a href="<?= dg_html($m[2]) ?>"
           class="<?= $m[2] === 'danh_gia.php' ? 'dang_chon' : '' ?>">

            <i class="bi bi-<?= dg_html($m[0]) ?>"></i>
            <?= dg_html($m[1]) ?>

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

        <span>Quản trị / <b>Đánh giá khách hàng</b></span>

        <span>
            <i class="bi bi-person-circle"></i>
            <?= dg_html($quan_tri_vien['Ho_Ten'] ?? 'Admin') ?>
        </span>

    </header>

    <section class="dau_trang">

        <div>
            <span class="nhan_nho">CUSTOMER EXPERIENCE</span>

            <h1>Quản lý đánh giá khách hàng</h1>

            <p>Theo dõi chất lượng sản phẩm và mức độ hài lòng của khách hàng.</p>
        </div>

        <a class="nut_phu" href="ho_tro.php">
            <i class="bi bi-headset"></i>
            Trung tâm hỗ trợ
        </a>

    </section>

    <?php if ($thong_bao): ?>
        <div class="thong_bao thanh_cong">
            <?= dg_html($thong_bao) ?>
        </div>
    <?php endif; ?>

    <?php if ($loi): ?>
        <div class="thong_bao that_bai">
            <?= dg_html($loi) ?>
        </div>
    <?php endif; ?>

    <!-- TONG QUAN SO SAO -->

    <section class="tong_quan_sao">

        <div class="diem_trung_binh">

            <span>CUSTOMER SATISFACTION</span>

            <div class="diem_lon">
                <?= number_format($thong_ke['Trung_Binh'], 1) ?>
                <small>/ 5.0</small>
            </div>

            <div class="ngoi_sao_lon">
                <?php
                $diem_lam_tron = (int)round($thong_ke['Trung_Binh']);
                echo str_repeat('★', $diem_lam_tron);
                echo str_repeat('☆', 5 - $diem_lam_tron);
                ?>
            </div>

            <p>
                Dựa trên <?= (int)$thong_ke['Tong'] ?> lượt đánh giá
            </p>

        </div>

        <div class="phan_bo_sao">

            <h3>Phân bố mức độ hài lòng</h3>

            <?php for ($i = 5; $i >= 1; $i--): ?>

                <?php
                $ty_le = $thong_ke['Tong'] > 0
                    ? $phan_bo[$i] / $thong_ke['Tong'] * 100
                    : 0;
                ?>

                <div class="dong_sao">

                    <span><?= $i ?> ★</span>

                    <div class="thanh_sao">
                        <div style="width: <?= $ty_le ?>%"></div>
                    </div>

                    <span><?= $phan_bo[$i] ?></span>

                </div>

            <?php endfor; ?>

        </div>

    </section>

    <!-- CAC THE THONG KE -->

    <section class="luoi_thong_ke">

        <?php foreach ($cac_the as $the): ?>

            <a href="?loc=<?= dg_html($the[2]) ?>"
               class="the_thong_ke <?= $loc === $the[2] ? 'the_dang_chon' : '' ?>">

                <div class="icon_thong_ke">
                    <i class="bi bi-<?= dg_html($the[3]) ?>"></i>
                </div>

                <span><?= dg_html($the[0]) ?></span>

                <strong>
                    <?= (int)$thong_ke[$the[1]] ?>
                </strong>

            </a>

        <?php endforeach; ?>

    </section>

    <!-- DANH SACH DANH GIA -->

    <section class="khung_danh_sach">

        <div class="dau_danh_sach">
            <div>
                <h2>Danh sách đánh giá</h2>
                <p><?= $tong_ket_qua ?> kết quả phù hợp</p>
            </div>
        </div>

        <form method="GET" class="bo_loc">

            <input type="search"
                   name="tu_khoa"
                   value="<?= dg_html($tu_khoa) ?>"
                   placeholder="Tìm khách hàng, sản phẩm...">

            <select name="loc">

                <?php foreach ([
                    'TatCa' => 'Tất cả trạng thái',
                    'ChoDuyet' => 'Chờ duyệt',
                    'HienThi' => 'Đang hiển thị',
                    'DaAn' => 'Đã ẩn',
                    'TieuCuc' => 'Đánh giá tiêu cực',
                    'ChuaPhanHoi' => 'Chưa phản hồi'
                ] as $k => $v): ?>

                    <option value="<?= $k ?>"
                        <?= $loc === $k ? 'selected' : '' ?>>
                        <?= $v ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select name="so_sao">

                <option value="0">Tất cả số sao</option>

                <?php for ($i = 5; $i >= 1; $i--): ?>

                    <option value="<?= $i ?>"
                        <?= $so_sao === $i ? 'selected' : '' ?>>
                        <?= $i ?> sao
                    </option>

                <?php endfor; ?>

            </select>

            <button class="nut_chinh" type="submit">
                <i class="bi bi-search"></i> Tìm kiếm
            </button>

            <a class="nut_phu" href="danh_gia.php">
                <i class="bi bi-arrow-clockwise"></i>
            </a>

        </form>

        <?php if (!$danh_sach): ?>

            <div class="du_lieu_trong">
                <i class="bi bi-chat-square-heart"></i>
                <h3>Chưa có đánh giá phù hợp</h3>
                <p>Đánh giá của khách hàng sẽ được hiển thị tại đây.</p>
            </div>

        <?php endif; ?>

        <?php foreach ($danh_sach as $dg): ?>

            <?php
            $ma = (int)$dg['Ma_Danh_Gia'];

            $da_mua =
                $dg['Trang_Thai_Don'] === 'HoanTat'
                && (int)$dg['Chu_Don_Hang'] === (int)$dg['Ma_Nguoi_Dung'];
            ?>

            <article class="the_danh_gia">

                <div class="dau_danh_gia">

                    <div class="avatar">
                        <?= dg_html(mb_substr($dg['Ho_Ten'], 0, 1)) ?>
                    </div>

                    <div class="thong_tin_khach">

                        <strong><?= dg_html($dg['Ho_Ten']) ?></strong>

                        <small><?= dg_html($dg['Email']) ?></small>

                        <?php if ($da_mua): ?>

                            <span class="xac_minh">
                                <i class="bi bi-patch-check-fill"></i>
                                Đã mua hàng
                            </span>

                        <?php endif; ?>

                    </div>

                    <div class="thoi_gian">

                        <span class="trang_thai <?= dg_html($dg['Trang_Thai']) ?>">
                            <?= dg_html($nhan_trang_thai[$dg['Trang_Thai']] ?? '') ?>
                        </span>

                        <small>
                            <?= date('d/m/Y H:i', strtotime($dg['Ngay_Tao'])) ?>
                        </small>

                    </div>

                </div>

                <div class="san_pham_danh_gia">

                    <?php if (!empty($dg['Hinh_Anh'])): ?>

                        <img src="../img/<?= rawurlencode(basename($dg['Hinh_Anh'])) ?>"
                             alt="Sản phẩm">

                    <?php endif; ?>

                    <div>
                        <strong><?= dg_html($dg['Ten_San_Pham']) ?></strong>

                        <a href="don_hang.php?chi_tiet=<?= (int)$dg['Ma_Don_Hang'] ?>">
                            Đơn hàng PET<?= (int)$dg['Ma_Don_Hang'] ?>
                        </a>
                    </div>

                </div>

                <div class="sao_danh_gia">
                    <?= str_repeat('★', (int)$dg['So_Sao']) ?>
                    <?= str_repeat('☆', 5 - (int)$dg['So_Sao']) ?>
                </div>

                <p class="noi_dung_danh_gia">
                    <?= nl2br(dg_html($dg['Noi_Dung'] ?? '')) ?>
                </p>

                <?php if (!empty($anh_danh_gia[$ma])): ?>

                    <div class="anh_danh_gia">

                        <?php foreach ($anh_danh_gia[$ma] as $anh): ?>

                            <img src="../img/danh_gia/<?= rawurlencode(basename($anh)) ?>"
                                 alt="Ảnh đánh giá"
                                 onclick="xemAnh(this.src)">

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if (!empty($dg['Phan_Hoi'])): ?>

                    <div class="phan_hoi_shop">

                        <strong>
                            <i class="bi bi-shop"></i>
                            Phản hồi từ PET PLANET
                        </strong>

                        <p><?= nl2br(dg_html($dg['Phan_Hoi'])) ?></p>

                    </div>

                <?php endif; ?>

                <?php if ($dg['Trang_Thai'] === 'DaAn'): ?>

                    <p class="ly_do_an">
                        Lý do ẩn: <?= dg_html($dg['Ly_Do_An']) ?>
                    </p>

                <?php endif; ?>

                <div class="thao_tac">

                    <a class="nut_phu"
                       href="ho_tro.php?ma_khach_hang=<?= (int)$dg['Ma_Nguoi_Dung'] ?>">

                        <i class="bi bi-chat-dots"></i>
                        Trò chuyện

                    </a>

                    <button class="nut_phu"
                            type="button"
                            onclick="moHop('phan_hoi_<?= $ma ?>')">

                        <i class="bi bi-reply"></i>
                        <?= $dg['Phan_Hoi'] ? 'Sửa phản hồi' : 'Phản hồi' ?>

                    </button>

                    <?php if ($dg['Trang_Thai'] !== 'HienThi'): ?>

                        <form action="xu_ly_danh_gia.php" method="POST">

                            <input type="hidden" name="ma_bao_mat"
                                   value="<?= dg_html($token) ?>">

                            <input type="hidden" name="ma_danh_gia"
                                   value="<?= $ma ?>">

                            <button class="nut_duyet"
                                    name="hanh_dong"
                                    value="duyet"
                                    onclick="return confirm('Hiển thị đánh giá này?')">

                                <i class="bi bi-check-circle"></i>

                                <?= $dg['Trang_Thai'] === 'DaAn'
                                    ? 'Khôi phục' : 'Duyệt' ?>

                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if ($dg['Trang_Thai'] !== 'DaAn'): ?>

                        <button class="nut_an"
                                type="button"
                                onclick="moHop('an_<?= $ma ?>')">

                            <i class="bi bi-eye-slash"></i>
                            Ẩn đánh giá

                        </button>

                    <?php endif; ?>

                </div>

            </article>

            <!-- HOP PHAN HOI -->

            <dialog id="phan_hoi_<?= $ma ?>" class="hop_thoai">

                <div class="dau_hop">

                    <h2>Phản hồi khách hàng</h2>

                    <button type="button" onclick="dongHop(this)">×</button>

                </div>

                <form action="xu_ly_danh_gia.php" method="POST">

                    <input type="hidden" name="ma_bao_mat"
                           value="<?= dg_html($token) ?>">

                    <input type="hidden" name="ma_danh_gia"
                           value="<?= $ma ?>">

                    <input type="hidden" name="hanh_dong"
                           value="phan_hoi">

                    <label>Nội dung phản hồi công khai</label>

                    <textarea name="noi_dung"
                              rows="5"
                              maxlength="2000"
                              required
                              placeholder="Cảm ơn khách hàng đã đánh giá..."><?= dg_html($dg['Phan_Hoi'] ?? '') ?></textarea>

                    <div class="chan_hop">

                        <button type="button"
                                class="nut_phu"
                                onclick="dongHop(this)">Hủy</button>

                        <button class="nut_chinh" type="submit">
                            Gửi phản hồi
                        </button>

                    </div>

                </form>

            </dialog>

            <!-- HOP AN DANH GIA -->

            <dialog id="an_<?= $ma ?>" class="hop_thoai">

                <div class="dau_hop">
                    <h2>Ẩn đánh giá</h2>
                    <button type="button" onclick="dongHop(this)">×</button>
                </div>

                <form action="xu_ly_danh_gia.php" method="POST">

                    <input type="hidden" name="ma_bao_mat"
                           value="<?= dg_html($token) ?>">

                    <input type="hidden" name="ma_danh_gia"
                           value="<?= $ma ?>">

                    <input type="hidden" name="hanh_dong" value="an">

                    <label>Lý do ẩn đánh giá</label>

                    <textarea name="ly_do"
                              maxlength="255"
                              rows="4"
                              required
                              placeholder="Nêu rõ nội dung vi phạm..."></textarea>

                    <div class="chan_hop">

                        <button type="button"
                                class="nut_phu"
                                onclick="dongHop(this)">Hủy</button>

                        <button class="nut_an" type="submit">
                            Xác nhận ẩn
                        </button>

                    </div>

                </form>

            </dialog>

        <?php endforeach; ?>

        <div class="phan_trang">

            <?php for ($i = 1; $i <= $tong_trang; $i++): ?>

                <a class="<?= $trang === $i ? 'hien_tai' : '' ?>"
                   href="?<?= dg_html(http_build_query([
                       'tu_khoa' => $tu_khoa,
                       'loc' => $loc,
                       'so_sao' => $so_sao,
                       'trang' => $i
                   ])) ?>">

                    <?= $i ?>

                </a>

            <?php endfor; ?>

        </div>

    </section>

    <footer>PET PLANET © 2026 — Customer Experience</footer>

</main>

<dialog id="hop_xem_anh" class="hop_xem_anh">

    <button type="button" onclick="dongHop(this)">×</button>

    <img id="anh_phong_to" alt="Ảnh đánh giá">

</dialog>

<script src="../js/quan_tri_danh_gia.js?v=1"></script>

</body>
</html>

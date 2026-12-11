
<?php

require_once __DIR__ . '/kiem_tra_quyen.php';
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

function dm_html($gia_tri) {
    return htmlspecialchars(
        (string)$gia_tri,
        ENT_QUOTES,
        'UTF-8'
    );
}

// THONG BAO

$thong_bao = $_SESSION['thong_bao_danh_muc'] ?? '';
$loi = $_SESSION['loi_danh_muc'] ?? '';

unset(
    $_SESSION['thong_bao_danh_muc'],
    $_SESSION['loi_danh_muc']
);

// LAY DANH MUC VA SO LUONG SAN PHAM

$sql = "SELECT dm.*,
        cha.Ten_Danh_Muc AS Ten_Danh_Muc_Cha,
        (
            SELECT COUNT(*)
            FROM san_pham sp
            WHERE sp.Ma_Danh_Muc = dm.Ma_Danh_Muc
        ) AS So_San_Pham
        FROM danh_muc dm
        LEFT JOIN danh_muc cha
        ON dm.Ma_Danh_Muc_Cha = cha.Ma_Danh_Muc
        ORDER BY
        COALESCE(dm.Ma_Danh_Muc_Cha, dm.Ma_Danh_Muc),
        dm.Ma_Danh_Muc_Cha IS NOT NULL,
        dm.Ma_Danh_Muc";

$danh_sach = $ket_noi->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// THONG KE

$tong = count($danh_sach);
$hoat_dong = 0;
$ngung = 0;
$chua_co = 0;

foreach ($danh_sach as $dm) {

    if ((int)$dm['Trang_Thai'] === 1) {
        $hoat_dong++;
    } else {
        $ngung++;
    }

    if ((int)$dm['So_San_Pham'] === 0) {
        $chua_co++;
    }
}

// TIM KIEM VA LOC

$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$bo_loc = $_GET['loc'] ?? 'tat_ca';

$ket_qua = array_values(array_filter(
    $danh_sach,
    function ($dm) use ($tu_khoa, $bo_loc) {

        $noi_dung = $dm['Ten_Danh_Muc']
            . ' DM'
            . str_pad(
                $dm['Ma_Danh_Muc'],
                3,
                '0',
                STR_PAD_LEFT
            );

        if (
            $tu_khoa !== '' &&
            mb_stripos($noi_dung, $tu_khoa) === false
        ) {
            return false;
        }

        if ($bo_loc === 'hoat_dong') {
            return (int)$dm['Trang_Thai'] === 1;
        }

        if ($bo_loc === 'ngung') {
            return (int)$dm['Trang_Thai'] === 0;
        }

        if ($bo_loc === 'chua_co') {
            return (int)$dm['So_San_Pham'] === 0;
        }

        return true;
    }
));

// PHAN TRANG

$gioi_han = 10;

$tong_trang = max(
    1,
    (int)ceil(count($ket_qua) / $gioi_han)
);

$trang = min(
    $tong_trang,
    max(1, (int)($_GET['trang'] ?? 1))
);

$du_lieu = array_slice(
    $ket_qua,
    ($trang - 1) * $gioi_han,
    $gioi_han
);

// LAY DANH MUC CAN SUA

$ma_sua = (int)($_GET['sua'] ?? 0);
$danh_muc_sua = null;

foreach ($danh_sach as $dm) {

    if ((int)$dm['Ma_Danh_Muc'] === $ma_sua) {
        $danh_muc_sua = $dm;
        break;
    }
}

$mo_form = isset($_GET['them']) || $danh_muc_sua;

// MENU QUAN TRI

$menu = [
    'trang_chu.php' => 'Tổng quan',
    'thong_ke.php' => 'Phân tích & Báo cáo',
    'don_hang.php' => 'Đơn hàng',
    'san_pham.php' => 'Sản phẩm',
    'danh_muc.php' => 'Danh mục',
    'kho_hang.php' => 'Kho hàng',
    'nhap_hang.php' => 'Nhập hàng',
    'thanh_toan.php' => 'Thanh toán',
    'van_chuyen.php' => 'Vận chuyển',
    'khach_hang.php' => 'Khách hàng',
    'nhan_vien.php' => 'Nhân viên',
    'danh_gia.php' => 'Đánh giá',
    'ho_tro.php' => 'Hỗ trợ khách hàng'
];

$thong_ke = [
    ['tat_ca', 'Tổng danh mục', $tong, 'tong'],
    ['hoat_dong', 'Đang hoạt động', $hoat_dong, 'xanh'],
    ['ngung', 'Ngừng hoạt động', $ngung, 'do'],
    ['chua_co', 'Chưa có sản phẩm', $chua_co, 'cam']
];

?>
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý danh mục | PET PLANET</title>

    <link rel="stylesheet"
          href="../css/quan_tri_danh_muc.css?v=1">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

</head>

<body>

<aside class="thanh_ben">

    <div class="thuong_hieu">PET PLANET</div>


    <div class="nhom_menu">QUẢN LÝ HỆ THỐNG</div>

    <?php foreach ($menu as $file => $ten): ?>

        <a href="<?= dm_html($file) ?>"
           class="<?= $file === 'danh_muc.php'
               ? 'dang_chon' : '' ?>">

            <?= dm_html($ten) ?>

        </a>

    <?php endforeach; ?>

    <div class="chan_menu">
        <a href="../giao_dien_chinh/trang_chu.php">
            <i class="bi bi-box-arrow-up-right"></i>
            Xem cửa hàng
        </a>
    </div>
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

       

        <div class="tai_khoan">
            <div class="anh_dai_dien">A</div>
            <div>
                <strong>
                    <?= dm_html(
                        $quan_tri_vien['Ho_Ten']
                        ?? 'Quản trị viên'
                    ) ?>
                </strong>
                <small>Administrator</small>
            </div>
        </div>

    </header>

    <section class="dau_trang">

        <div>

            <div class="nhan_nho">PRODUCT ORGANIZATION</div>

            <h1>Danh mục sản phẩm</h1>

            <p>
                Tổ chức, phân loại và quản lý
                hệ thống danh mục cửa hàng.
            </p>

        </div>

        <a href="?them=1" class="nut_chinh">
            <i class="bi bi-plus-lg"></i>
            Thêm danh mục
        </a>

    </section>

    <?php if ($thong_bao): ?>

        <div class="thong_bao thanh_cong">
            <?= dm_html($thong_bao) ?>
        </div>

    <?php endif; ?>

    <?php if ($loi): ?>

        <div class="thong_bao bao_loi">
            <?= dm_html($loi) ?>
        </div>

    <?php endif; ?>

    <section class="luoi_thong_ke">

        <?php foreach ($thong_ke as $tk): ?>

            <a href="?loc=<?= dm_html($tk[0]) ?>"
               class="the_thong_ke <?= dm_html($tk[3]) ?>
               <?= $bo_loc === $tk[0] ? 'dang_loc' : '' ?>">

                <span><?= dm_html($tk[1]) ?></span>

                <strong>
                    <?= str_pad(
                        $tk[2],
                        2,
                        '0',
                        STR_PAD_LEFT
                    ) ?>
                </strong>

                <small>
                    Xem danh sách
                    <i class="bi bi-arrow-right"></i>
                </small>

            </a>

        <?php endforeach; ?>

    </section>

    <section class="khung_danh_sach">

        <div class="dau_danh_sach">

            <div>
                <h2>Danh sách danh mục</h2>
                <p>
                    Tìm thấy <?= count($ket_qua) ?> danh mục
                </p>
            </div>

        </div>

        <form method="GET" class="bo_loc">

            <div class="o_tim_kiem">

                <i class="bi bi-search"></i>

                <input type="text"
                       name="tu_khoa"
                       placeholder="Tìm tên hoặc mã danh mục..."
                       value="<?= dm_html($tu_khoa) ?>">

            </div>

            <select name="loc">

                <?php foreach ($thong_ke as $tk): ?>

                    <option value="<?= dm_html($tk[0]) ?>"
                        <?= $bo_loc === $tk[0]
                            ? 'selected' : '' ?>>

                        <?= dm_html($tk[1]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <button class="nut_chinh" type="submit">
                Tìm kiếm
            </button>

            <a href="danh_muc.php" class="nut_phu">
                Đặt lại
            </a>

        </form>

        <div class="bang_cuon">

            <table>

                <thead>

                    <tr>
                        <th>Danh mục</th>
                        <th>Phân loại</th>
                        <th>Sản phẩm</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($du_lieu as $dm): ?>

                    <tr>

                        <td>

                            <div class="o_danh_muc">

                                <?php if (!empty($dm['Hinh_Anh'])): ?>

                                    <img class="anh_danh_muc"
                                         src="../img/<?= rawurlencode(
                                             basename($dm['Hinh_Anh'])
                                         ) ?>"
                                         alt="<?= dm_html(
                                             $dm['Ten_Danh_Muc']
                                         ) ?>">

                                <?php else: ?>

                                    <div class="anh_mac_dinh">
                                        <i class="bi bi-grid"></i>
                                    </div>

                                <?php endif; ?>

                                <div>

                                    <strong>
                                        <?= dm_html(
                                            $dm['Ten_Danh_Muc']
                                        ) ?>
                                    </strong>

                                    <small class="ma_danh_muc">
                                        DM<?= str_pad(
                                            $dm['Ma_Danh_Muc'],
                                            3,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </small>

                                    <small class="mo_ta">
                                        <?= dm_html(
                                            $dm['Mo_Ta'] ?? ''
                                        ) ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <?php if ($dm['Ma_Danh_Muc_Cha']): ?>

                                <span class="phan_loai">
                                    Danh mục con
                                </span>

                                <small class="chu_phu">
                                    <?= dm_html(
                                        $dm['Ten_Danh_Muc_Cha']
                                    ) ?>
                                </small>

                            <?php else: ?>

                                <span class="phan_loai">
                                    Danh mục chính
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <strong>
                                <?= (int)$dm['So_San_Pham'] ?>
                            </strong>

                            <small class="chu_phu">Sản phẩm</small>

                        </td>

                        <td>

                            <?php if ((int)$dm['Trang_Thai'] === 1): ?>

                                <span class="trang_thai dang_ban">
                                    Đang hoạt động
                                </span>

                            <?php else: ?>

                                <span class="trang_thai ngung_ban">
                                    Ngừng hoạt động
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <div class="thao_tac">

                                <a class="nut_icon"
                                   title="Chỉnh sửa"
                                   href="?sua=<?= (int)$dm['Ma_Danh_Muc'] ?>">

                                    <i class="bi bi-pencil-square"></i>

                                </a>

                                <form action="xu_ly_danh_muc.php"
                                      method="POST"
                                      onsubmit="return confirm('Bạn có muốn thay đổi trạng thái danh mục?');">

                                    <input type="hidden"
                                           name="ma_bao_mat"
                                           value="<?= dm_html(
                                               tao_ma_bao_mat()
                                           ) ?>">

                                    <input type="hidden"
                                           name="ma_danh_muc"
                                           value="<?= (int)$dm['Ma_Danh_Muc'] ?>">

                                    <input type="hidden"
                                           name="hanh_dong"
                                           value="<?= (int)$dm['Trang_Thai'] === 1
                                               ? 'ngung' : 'khoi_phuc' ?>">

                                    <button type="submit"
                                            class="nut_icon"
                                            title="<?= (int)$dm['Trang_Thai'] === 1
                                                ? 'Ngừng hoạt động'
                                                : 'Khôi phục' ?>">

                                        <i class="bi <?= (int)$dm['Trang_Thai'] === 1
                                            ? 'bi-eye-slash'
                                            : 'bi-eye' ?>"></i>

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$du_lieu): ?>

                    <tr>
                        <td colspan="5" class="du_lieu_trong">
                            Không tìm thấy danh mục phù hợp.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="phan_trang">

            <span>
                Trang <?= $trang ?> / <?= $tong_trang ?>
            </span>

            <div>

                <?php for ($i = 1; $i <= $tong_trang; $i++): ?>

                    <a class="<?= $i === $trang
                        ? 'trang_hien_tai' : '' ?>"
                       href="?<?= dm_html(http_build_query([
                           'loc' => $bo_loc,
                           'tu_khoa' => $tu_khoa,
                           'trang' => $i
                       ])) ?>">

                        <?= $i ?>

                    </a>

                <?php endfor; ?>

            </div>

        </div>

    </section>

    <footer>
        PET PLANET © <?= date('Y') ?> — Hệ thống quản trị cửa hàng
    </footer>

</main>

<?php if ($mo_form): ?>

<div class="lop_phu">

    <section class="hop_form">

        <div class="dau_form">

            <div>

                <div class="nhan_nho">CATEGORY MANAGEMENT</div>

                <h2>
                    <?= $danh_muc_sua
                        ? 'Chỉnh sửa danh mục'
                        : 'Thêm danh mục mới' ?>
                </h2>

            </div>

            <a href="danh_muc.php" class="nut_dong">
                <i class="bi bi-x-lg"></i>
            </a>

        </div>

        <form action="xu_ly_danh_muc.php"
              method="POST"
              enctype="multipart/form-data">

            <input type="hidden"
                   name="ma_bao_mat"
                   value="<?= dm_html(tao_ma_bao_mat()) ?>">

            <input type="hidden"
                   name="hanh_dong"
                   value="<?= $danh_muc_sua ? 'sua' : 'them' ?>">

            <input type="hidden"
                   name="ma_danh_muc"
                   value="<?= (int)($danh_muc_sua['Ma_Danh_Muc'] ?? 0) ?>">

            <label>Tên danh mục *</label>

            <input type="text"
                   name="ten_danh_muc"
                   maxlength="100"
                   required
                   placeholder="Nhập tên danh mục"
                   value="<?= dm_html(
                       $danh_muc_sua['Ten_Danh_Muc'] ?? ''
                   ) ?>">

            <label>Danh mục cha</label>

            <select name="ma_danh_muc_cha">

                <option value="">
                    Không có — Danh mục chính
                </option>

                <?php foreach ($danh_sach as $dm): ?>

                    <?php if (
                        $dm['Ma_Danh_Muc_Cha'] ||
                        (int)$dm['Ma_Danh_Muc'] === $ma_sua
                    ) continue; ?>

                    <option value="<?= (int)$dm['Ma_Danh_Muc'] ?>"
                        <?= (int)($danh_muc_sua['Ma_Danh_Muc_Cha'] ?? 0)
                            === (int)$dm['Ma_Danh_Muc']
                            ? 'selected' : '' ?>>

                        <?= dm_html($dm['Ten_Danh_Muc']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label>Mô tả danh mục</label>

            <textarea name="mo_ta"
                      rows="4"
                      placeholder="Nhập mô tả danh mục..."><?= dm_html(
                          $danh_muc_sua['Mo_Ta'] ?? ''
                      ) ?></textarea>

            <label>Hình ảnh đại diện</label>

            <div class="khung_tai_anh">

                <?php if (!empty($danh_muc_sua['Hinh_Anh'])): ?>

                    <img id="xem_truoc"
                         src="../img/<?= rawurlencode(
                             basename($danh_muc_sua['Hinh_Anh'])
                         ) ?>">

                <?php else: ?>

                    <img id="xem_truoc" hidden>

                <?php endif; ?>

                <i class="bi bi-cloud-arrow-up"></i>

                <input type="file"
                       name="hinh_anh"
                       accept="image/jpeg,image/png,image/webp"
                       onchange="xemAnh(this)">

                <small>JPG, PNG, WEBP — tối đa 5MB</small>

            </div>

            <div class="chan_form">

                <a href="danh_muc.php" class="nut_phu">
                    Hủy bỏ
                </a>

                <button type="submit" class="nut_chinh">
                    <i class="bi bi-check-lg"></i>
                    Lưu danh mục
                </button>

            </div>

        </form>

    </section>

</div>

<?php endif; ?>

<script>

function xemAnh(input) {

    const anh = document.getElementById('xem_truoc');

    if (input.files && input.files[0]) {

        const doc = new FileReader();

        doc.onload = function(e) {
            anh.src = e.target.result;
            anh.hidden = false;
        };

        doc.readAsDataURL(input.files[0]);

    }
}

</script>

</body>
</html>

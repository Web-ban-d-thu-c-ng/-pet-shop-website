
<?php

require_once __DIR__ . '/kiem_tra_quyen.php';

yeu_cau_quyen('xem_san_pham');

// ==========================================
// 1. PHAN QUYEN SAN PHAM
// ==========================================

if (!$la_admin) {

    if (
        !in_array(
            $_SERVER['REQUEST_METHOD'] ?? '',
            ['GET', 'HEAD'],
            true
        ) ||
        isset($_GET['them']) ||
        isset($_GET['sua'])
    ) {
        http_response_code(403);
        exit('Bạn chỉ được phép tra cứu sản phẩm.');
    }
}

// ==========================================
// 2. HAM HO TRO
// ==========================================

function sp_hien_thi($gia_tri)
{
    return htmlspecialchars(
        (string)$gia_tri,
        ENT_QUOTES,
        'UTF-8'
    );
}

function sp_tien($gia)
{
    return number_format(
        $gia, 0, ',', '.'
    ) . ' đ';
}

$thong_bao = $_SESSION['thong_bao_san_pham'] ?? '';

unset($_SESSION['thong_bao_san_pham']);

$loi = '';

if (empty($_SESSION['ma_bao_mat_san_pham'])) {

    $_SESSION['ma_bao_mat_san_pham'] =
        bin2hex(random_bytes(32));

}

$ma_bao_mat = $_SESSION['ma_bao_mat_san_pham'];

// ==========================================
// 3. LAY DANH MUC
// ==========================================

$danh_muc = $ket_noi->query("
    SELECT Ma_Danh_Muc, Ten_Danh_Muc
    FROM danh_muc
    ORDER BY Ten_Danh_Muc ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 4. XU LY TAI ANH
// ==========================================

function tai_anh_san_pham($tep)
{
    if (
        !isset($tep) ||
        $tep['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($tep['error'] !== UPLOAD_ERR_OK) {

        throw new RuntimeException(
            'Không thể tải ảnh lên.'
        );
    }

    if ($tep['size'] > 5 * 1024 * 1024) {

        throw new RuntimeException(
            'Ảnh không được vượt quá 5MB.'
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $loai_tep = $finfo->file($tep['tmp_name']);

    $dinh_dang = [

        'image/jpeg' => 'jpg',

        'image/png' => 'png',

        'image/webp' => 'webp'

    ];

    if (
        !isset($dinh_dang[$loai_tep]) ||
        !getimagesize($tep['tmp_name'])
    ) {

        throw new RuntimeException(
            'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'
        );
    }

    $thu_muc = __DIR__ . '/../img/';

    if (!is_dir($thu_muc)) {

        throw new RuntimeException(
            'Không tìm thấy thư mục img.'
        );
    }

    $ten_anh = 'san_pham_'
        . bin2hex(random_bytes(12))
        . '.'
        . $dinh_dang[$loai_tep];

    if (!move_uploaded_file(
        $tep['tmp_name'],
        $thu_muc . $ten_anh
    )) {

        throw new RuntimeException(
            'Không thể lưu ảnh sản phẩm.'
        );
    }

    return $ten_anh;
}

// ==========================================
// 5. THEM SUA XOA SAN PHAM
// CHI DANH CHO ADMIN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$la_admin) {

        http_response_code(403);

        exit(
            'Bạn không có quyền thay đổi sản phẩm.'
        );
    }

    $anh_moi = null;

    try {

        if (
            !is_string($_POST['ma_bao_mat'] ?? null) ||
            !hash_equals(
                $ma_bao_mat,
                $_POST['ma_bao_mat']
            )
        ) {

            throw new RuntimeException(
                'Phiên làm việc không hợp lệ.'
            );
        }

        $hanh_dong = $_POST['hanh_dong'] ?? '';

        $ma_san_pham = (int)(
            $_POST['ma_san_pham'] ?? 0
        );

        // THEM VA SUA SAN PHAM

        if (in_array(
            $hanh_dong,
            ['them', 'sua'],
            true
        )) {

            $ten = trim(
                $_POST['ten_san_pham'] ?? ''
            );

            $ma_danh_muc = (int)(
                $_POST['ma_danh_muc'] ?? 0
            );

            $gia = trim(
                $_POST['gia_ban'] ?? ''
            );

            $mo_ta = trim(
                $_POST['mo_ta'] ?? ''
            );

            $trang_thai =
                isset($_POST['trang_thai']) ? 1 : 0;

            if (
                $ten === '' ||
                mb_strlen($ten) > 200 ||
                $ma_danh_muc <= 0 ||
                !is_numeric($gia) ||
                (float)$gia <= 0 ||
                (float)$gia > 9999999999
            ) {

                throw new RuntimeException(
                    'Vui lòng nhập đầy đủ thông tin hợp lệ.'
                );
            }

            $kiem_tra = $ket_noi->prepare("
                SELECT COUNT(*)
                FROM danh_muc
                WHERE Ma_Danh_Muc = ?
            ");

            $kiem_tra->execute([$ma_danh_muc]);

            if (!$kiem_tra->fetchColumn()) {

                throw new RuntimeException(
                    'Danh mục không tồn tại.'
                );
            }

            $anh_cu = '';

            if ($hanh_dong === 'sua') {

                $truy_van = $ket_noi->prepare("
                    SELECT Hinh_Anh
                    FROM san_pham
                    WHERE Ma_San_Pham = ?
                ");

                $truy_van->execute([$ma_san_pham]);

                $san_pham_cu = $truy_van->fetch(
                    PDO::FETCH_ASSOC
                );

                if (!$san_pham_cu) {

                    throw new RuntimeException(
                        'Sản phẩm không tồn tại.'
                    );
                }

                $anh_cu = $san_pham_cu['Hinh_Anh'];

            }

            $anh_moi = tai_anh_san_pham(
                $_FILES['hinh_anh'] ?? null
            );

            $hinh_anh = $anh_moi ?? $anh_cu;

            if (
                $hanh_dong === 'them' &&
                empty($hinh_anh)
            ) {

                throw new RuntimeException(
                    'Vui lòng chọn ảnh sản phẩm.'
                );
            }

            // THEM SAN PHAM MOI

            if ($hanh_dong === 'them') {

                $sql = "
                    INSERT INTO san_pham (
                        Ma_Danh_Muc,
                        Ten_San_Pham,
                        Mo_Ta,
                        Gia_Ban,
                        Hinh_Anh,
                        Trang_Thai,
                        Ngay_Tao
                    )
                    VALUES (
                        ?, ?, ?, ?, ?,
                        CAST(? AS UNSIGNED),
                        NOW()
                    )
                ";

                $truy_van = $ket_noi->prepare($sql);

                $truy_van->execute([

                    $ma_danh_muc,

                    $ten,

                    $mo_ta,

                    $gia,

                    $hinh_anh,

                    $trang_thai

                ]);

                $thong_bao =
                    'Thêm sản phẩm thành công!';

            } else {

                // CAP NHAT SAN PHAM

                $sql = "
                    UPDATE san_pham
                    SET Ma_Danh_Muc = ?,
                        Ten_San_Pham = ?,
                        Mo_Ta = ?,
                        Gia_Ban = ?,
                        Hinh_Anh = ?,
                        Trang_Thai = CAST(? AS UNSIGNED)
                    WHERE Ma_San_Pham = ?
                ";

                $truy_van = $ket_noi->prepare($sql);

                $truy_van->execute([

                    $ma_danh_muc,

                    $ten,

                    $mo_ta,

                    $gia,

                    $hinh_anh,

                    $trang_thai,

                    $ma_san_pham

                ]);

                $thong_bao =
                    'Cập nhật sản phẩm thành công!';

            }

        } elseif (in_array(
            $hanh_dong,
            ['xoa', 'khoi_phuc'],
            true
        )) {

            // AN VA KHOI PHUC SAN PHAM

            $trang_thai =
                $hanh_dong === 'xoa' ? 0 : 1;

            $truy_van = $ket_noi->prepare("
                UPDATE san_pham
                SET Trang_Thai = CAST(? AS UNSIGNED)
                WHERE Ma_San_Pham = ?
            ");

            $truy_van->execute([

                $trang_thai,

                $ma_san_pham

            ]);

            $thong_bao = $hanh_dong === 'xoa'

                ? 'Đã ẩn sản phẩm khỏi cửa hàng!'

                : 'Đã khôi phục sản phẩm!';

        } else {

            throw new RuntimeException(
                'Thao tác không hợp lệ.'
            );

        }

        $_SESSION['thong_bao_san_pham'] =
            $thong_bao;

        header('Location: san_pham.php', true, 303);

        exit;

    } catch (PDOException $e) {

        if ($anh_moi !== null) {

            @unlink(
                __DIR__ . '/../img/' . $anh_moi
            );

        }

        error_log($e->getMessage());

        $loi =
            'Lỗi cơ sở dữ liệu. Vui lòng kiểm tra lại.';

    } catch (RuntimeException $e) {

        if ($anh_moi !== null) {

            @unlink(
                __DIR__ . '/../img/' . $anh_moi
            );

        }

        $loi = $e->getMessage();

    }

}

// ==========================================
// 6. THONG KE SAN PHAM
// ==========================================

$tong_san_pham = $ket_noi->query("
    SELECT COUNT(*)
    FROM san_pham
")->fetchColumn();

$dang_ban = $ket_noi->query("
    SELECT COUNT(*)
    FROM san_pham
    WHERE CAST(Trang_Thai AS UNSIGNED) = 1
")->fetchColumn();

$ngung_ban = $tong_san_pham - $dang_ban;

// ==========================================
// 7. TIM KIEM VA LOC SAN PHAM
// ==========================================

$tu_khoa = trim(
    $_GET['tu_khoa'] ?? ''
);

$loc_danh_muc = (int)(
    $_GET['danh_muc'] ?? 0
);

$loc_trang_thai =
    $_GET['trang_thai'] ?? '';

$sql = "
    SELECT sp.*,
        dm.Ten_Danh_Muc,
        COALESCE(k.So_Luong_Ton, 0)
            AS So_Luong_Ton,
        CAST(sp.Trang_Thai AS UNSIGNED)
            AS Trang_Thai_So
    FROM san_pham sp
    LEFT JOIN danh_muc dm
        ON sp.Ma_Danh_Muc = dm.Ma_Danh_Muc
    LEFT JOIN kho k
        ON sp.Ma_San_Pham = k.Ma_San_Pham
    WHERE 1 = 1
";

$tham_so = [];

if ($tu_khoa !== '') {

    $sql .= " AND sp.Ten_San_Pham LIKE ?";

    $tham_so[] = '%' . $tu_khoa . '%';

}

if ($loc_danh_muc > 0) {

    $sql .= " AND sp.Ma_Danh_Muc = ?";

    $tham_so[] = $loc_danh_muc;

}

if (in_array(
    $loc_trang_thai,
    ['0', '1'],
    true
)) {

    $sql .= "
        AND CAST(sp.Trang_Thai AS UNSIGNED) = ?
    ";

    $tham_so[] = (int)$loc_trang_thai;

}

$sql .= " ORDER BY sp.Ma_San_Pham DESC";

$truy_van = $ket_noi->prepare($sql);

$truy_van->execute($tham_so);

$danh_sach = $truy_van->fetchAll(
    PDO::FETCH_ASSOC
);

// ==========================================
// 8. LAY SAN PHAM CAN CHINH SUA
// ==========================================

$san_pham_sua = null;

if ($la_admin && isset($_GET['sua'])) {

    $truy_van = $ket_noi->prepare("
        SELECT *,
            CAST(Trang_Thai AS UNSIGNED)
                AS Trang_Thai_So
        FROM san_pham
        WHERE Ma_San_Pham = ?
    ");

    $truy_van->execute([

        (int)$_GET['sua']

    ]);

    $san_pham_sua = $truy_van->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$san_pham_sua) {

        $loi = 'Không tìm thấy sản phẩm.';

    }

}

// ==========================================
// 9. MENU THEO QUYEN
// ==========================================

$menu = [

    'trang_chu.php' => [
        'layout-dashboard',
        'Trang chủ'
    ],

    'san_pham.php' => [
        'package',
        'Sản phẩm'
    ],

    'kho_hang.php' => [
        'warehouse',
        'Kho hàng'
    ],

    'nhap_hang.php' => [
        'package-plus',
        'Nhập hàng'
    ],

    'don_hang.php' => [
        'shopping-bag',
        'Đơn hàng'
    ],

    'van_chuyen.php' => [
        'truck',
        'Vận chuyển'
    ]

];

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý sản phẩm | PET PLANET</title>

    <link rel="stylesheet"
          href="../css/quan_tri.css">

    <link rel="stylesheet"
          href="../css/quan_tri_san_pham.css">

    <style>

        .sp_quyen_nhan_vien {

            padding: 18px 22px;

            margin: 20px 0;

            background: #fff5e8;

            border: 1px solid #e8d1b5;

            border-left: 4px solid #b47b43;

            border-radius: 10px;

            color: #79532f;

            line-height: 1.7;

        }

        .sp_quyen_nhan_vien p {

            margin: 6px 0 0;

        }

        .sp_chi_xem {

            color: #94765b;

            background: #f3ebe1;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 13px;

            white-space: nowrap;

        }

        .sp_so_ton {

            font-size: 16px;

            font-weight: 700;

            color: #79532f;

        }

        .sp_het_hang {

            color: #b84c42;

        }

        .sp_chuc_vu {

            display: block;

            font-size: 12px;

            color: #94765b;

            margin-top: 4px;

        }

    </style>

</head>

<body>

<!-- =======================================
     MENU BEN TRAI
======================================== -->

<aside class="thanh_ben">

    <a href="trang_chu.php"
       class="thuong_hieu">

        <div class="logo_bieu_tuong">

            <i data-lucide="paw-print"></i>

        </div>

        <div>

            <h2>PET <span>PLANET</span></h2>

            <p><?= sp_hien_thi($chuc_vu) ?></p>

        </div>

    </a>

    <div class="menu_quan_tri">

        <div class="ten_nhom_menu">

            QUẢN LÝ CỬA HÀNG

        </div>

        <?php foreach ($menu as $file => $m): ?>

            <?php

            if (
                !$la_admin &&
                !in_array(
                    $file,
                    $trang_duoc_phep[$vai_tro] ?? [],
                    true
                )
            ) {

                continue;

            }

            ?>

            <a href="<?= sp_hien_thi($file) ?>"

               class="muc_menu <?= $file === 'san_pham.php'
                    ? 'dang_chon' : '' ?>">

                <i data-lucide="<?= sp_hien_thi($m[0]) ?>"></i>

                <?= sp_hien_thi($m[1]) ?>

            </a>

        <?php endforeach; ?>

        <a href="../giao_dien_chinh/trang_chu.php"
           class="muc_menu">

            <i data-lucide="external-link"></i>

            Xem cửa hàng

        </a>

    </div>

</aside>

<!-- =======================================
     NOI DUNG CHINH
======================================== -->

<div class="khu_vuc_chinh">

    <header class="thanh_tren">

        <div class="tai_khoan_admin">

            <div class="anh_dai_dien">

                <i data-lucide="user-round"></i>

            </div>

            <div>

                <strong>

                    <?= sp_hien_thi($ho_ten) ?>

                </strong>

                <small class="sp_chuc_vu">

                    <?= sp_hien_thi($chuc_vu) ?>

                </small>

            </div>

        </div>

    </header>

    <main class="noi_dung">

        <!-- TIEU DE -->

        <div class="sp_tieu_de">

            <div>

                <h1>

                    <?= $la_admin

                        ? 'Quản lý sản phẩm'

                        : 'Tra cứu sản phẩm' ?>

                </h1>

                <p>

                    <?= $la_admin

                        ? 'Quản lý danh sách sản phẩm của cửa hàng PET PLANET.'

                        : 'Tra cứu thông tin sản phẩm, giá bán và số lượng tồn kho.' ?>

                </p>

            </div>

            <?php if ($la_admin): ?>

                <a href="?them=1"
                   class="sp_nut sp_nut_chinh">

                    <i data-lucide="plus"></i>

                    Thêm sản phẩm

                </a>

            <?php endif; ?>

        </div>

        <!-- THONG BAO -->

        <?php if ($thong_bao): ?>

            <div class="sp_thong_bao thanh_cong">

                <?= sp_hien_thi($thong_bao) ?>

            </div>

        <?php endif; ?>

        <?php if ($loi): ?>

            <div class="sp_thong_bao bao_loi">

                <?= sp_hien_thi($loi) ?>

            </div>

        <?php endif; ?>

        <!-- THONG BAO QUYEN NHAN VIEN -->

        <?php if (!$la_admin): ?>

            <div class="sp_quyen_nhan_vien">

                <strong>

                    Quyền tra cứu sản phẩm

                </strong>

                <p>

                    Bạn được xem danh sách sản phẩm,
                    tìm kiếm, lọc theo danh mục,
                    kiểm tra giá bán và số lượng tồn kho.

                    Quyền thêm, sửa, ẩn và khôi phục
                    sản phẩm thuộc về quản trị viên.

                </p>

            </div>

        <?php endif; ?>

        <!-- ===================================
             THONG KE
        ==================================== -->

        <section class="sp_thong_ke">

            <article class="sp_the">

                <i data-lucide="package"></i>

                <p>Tổng sản phẩm</p>

                <h2>

                    <?= (int)$tong_san_pham ?>

                </h2>

            </article>

            <article class="sp_the">

                <i data-lucide="check-circle"></i>

                <p>Đang kinh doanh</p>

                <h2>

                    <?= (int)$dang_ban ?>

                </h2>

            </article>

            <article class="sp_the">

                <i data-lucide="eye-off"></i>

                <p>Ngừng kinh doanh</p>

                <h2>

                    <?= (int)$ngung_ban ?>

                </h2>

            </article>

        </section>

        <!-- ===================================
             FORM THEM VA SUA SAN PHAM
             CHI HIEN THI VOI ADMIN
        ==================================== -->

        <?php if (
            $la_admin &&
            (
                isset($_GET['them']) ||
                $san_pham_sua ||
                (
                    $loi &&
                    $_SERVER['REQUEST_METHOD'] === 'POST' &&
                    in_array(
                        $_POST['hanh_dong'] ?? '',
                        ['them', 'sua'],
                        true
                    )
                )
            )
        ): ?>

            <?php

            $du_lieu_form = $san_pham_sua ?? [];

            if (
                $loi &&
                $_SERVER['REQUEST_METHOD'] === 'POST'
            ) {

                $du_lieu_form = [

                    'Ma_San_Pham' =>
                        $_POST['ma_san_pham'] ?? 0,

                    'Ten_San_Pham' =>
                        $_POST['ten_san_pham'] ?? '',

                    'Ma_Danh_Muc' =>
                        $_POST['ma_danh_muc'] ?? 0,

                    'Gia_Ban' =>
                        $_POST['gia_ban'] ?? '',

                    'Mo_Ta' =>
                        $_POST['mo_ta'] ?? '',

                    'Trang_Thai_So' =>
                        isset($_POST['trang_thai']) ? 1 : 0

                ];

            }

            $dang_sua =
                !empty($du_lieu_form['Ma_San_Pham']);

            ?>

            <section class="sp_khung">

                <div class="sp_dau_form">

                    <h2>

                        <?= $dang_sua

                            ? 'Chỉnh sửa sản phẩm'

                            : 'Thêm sản phẩm mới' ?>

                    </h2>

                    <a href="san_pham.php">

                        <i data-lucide="x"></i>

                    </a>

                </div>

                <form method="POST"
                      enctype="multipart/form-data"
                      action="san_pham.php">

                    <input type="hidden"
                           name="ma_bao_mat"
                           value="<?= sp_hien_thi($ma_bao_mat) ?>">

                    <input type="hidden"
                           name="hanh_dong"
                           value="<?= $dang_sua ? 'sua' : 'them' ?>">

                    <input type="hidden"
                           name="ma_san_pham"
                           value="<?= (int)(
                               $du_lieu_form['Ma_San_Pham'] ?? 0
                           ) ?>">

                    <div class="sp_luoi_form">

                        <div class="sp_nhom_nhap">

                            <label>Tên sản phẩm *</label>

                            <input type="text"
                                   name="ten_san_pham"
                                   maxlength="200"
                                   required
                                   value="<?= sp_hien_thi(
                                       $du_lieu_form['Ten_San_Pham']
                                       ?? ''
                                   ) ?>"
                                   placeholder="Nhập tên sản phẩm">

                        </div>

                        <div class="sp_nhom_nhap">

                            <label>Danh mục *</label>

                            <select name="ma_danh_muc"
                                    required>

                                <option value="">

                                    Chọn danh mục

                                </option>

                                <?php foreach ($danh_muc as $dm): ?>

                                    <option
                                        value="<?= (int)$dm['Ma_Danh_Muc'] ?>"

                                        <?= (int)(
                                            $du_lieu_form['Ma_Danh_Muc']
                                            ?? 0
                                        ) === (int)$dm['Ma_Danh_Muc']

                                            ? 'selected' : '' ?>>

                                        <?= sp_hien_thi(
                                            $dm['Ten_Danh_Muc']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="sp_nhom_nhap">

                            <label>Giá bán (VNĐ) *</label>

                            <input type="number"
                                   name="gia_ban"
                                   min="1"
                                   max="9999999999"
                                   step="1"
                                   required
                                   value="<?= sp_hien_thi(
                                       $du_lieu_form['Gia_Ban']
                                       ?? ''
                                   ) ?>"
                                   placeholder="Ví dụ: 150000">

                        </div>

                        <div class="sp_nhom_nhap">

                            <label>Hình ảnh sản phẩm</label>

                            <input type="file"
                                   name="hinh_anh"
                                   id="chon_anh"
                                   accept="image/jpeg,image/png,image/webp"
                                   <?= !$dang_sua
                                       ? 'required' : '' ?>>

                            <small>

                                JPG, PNG, WEBP. Tối đa 5MB.

                            </small>

                            <img id="xem_truoc_anh"
                                 class="sp_anh_xem_truoc"

                                 <?php if (
                                     !empty($du_lieu_form['Hinh_Anh'])
                                 ): ?>

                                     src="../img/<?= rawurlencode(
                                         basename(
                                             $du_lieu_form['Hinh_Anh']
                                         )
                                     ) ?>"

                                 <?php else: ?>

                                     hidden

                                 <?php endif; ?>

                                 alt="Ảnh sản phẩm">

                        </div>

                        <div class="sp_nhom_nhap sp_toan_dong">

                            <label>Mô tả sản phẩm</label>

                            <textarea name="mo_ta"
                                      rows="5"
                                      placeholder="Nhập thông tin sản phẩm..."><?= sp_hien_thi(
                                $du_lieu_form['Mo_Ta'] ?? ''
                            ) ?></textarea>

                        </div>

                    </div>

                    <label class="sp_checkbox">

                        <input type="checkbox"
                               name="trang_thai"
                               value="1"

                               <?= (int)(
                                   $du_lieu_form['Trang_Thai_So']
                                   ?? 1
                               ) === 1 ? 'checked' : '' ?>>

                        Hiển thị sản phẩm trên cửa hàng

                    </label>

                    <div class="sp_cuoi_form">

                        <a href="san_pham.php"
                           class="sp_nut sp_nut_phu">

                            Hủy bỏ

                        </a>

                        <button type="submit"
                                class="sp_nut sp_nut_chinh">

                            <i data-lucide="save"></i>

                            <?= $dang_sua

                                ? 'Lưu thay đổi'

                                : 'Thêm sản phẩm' ?>

                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <!-- ===================================
             DANH SACH SAN PHAM
        ==================================== -->

        <section class="sp_khung">

            <div class="sp_dau_form">

                <h2>Danh sách sản phẩm</h2>

                <span>

                    <?= count($danh_sach) ?> kết quả

                </span>

            </div>

            <!-- TIM KIEM VA LOC -->

            <form method="GET"
                  class="sp_bo_loc">

                <input type="search"
                       name="tu_khoa"
                       placeholder="Tìm tên sản phẩm..."
                       value="<?= sp_hien_thi($tu_khoa) ?>">

                <select name="danh_muc">

                    <option value="0">

                        Tất cả danh mục

                    </option>

                    <?php foreach ($danh_muc as $dm): ?>

                        <option

                            value="<?= (int)$dm['Ma_Danh_Muc'] ?>"

                            <?= $loc_danh_muc ===
                                (int)$dm['Ma_Danh_Muc']

                                ? 'selected' : '' ?>>

                            <?= sp_hien_thi(
                                $dm['Ten_Danh_Muc']
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <select name="trang_thai">

                    <option value="">

                        Tất cả trạng thái

                    </option>

                    <option value="1"

                        <?= $loc_trang_thai === '1'

                            ? 'selected' : '' ?>>

                        Đang bán

                    </option>

                    <option value="0"

                        <?= $loc_trang_thai === '0'

                            ? 'selected' : '' ?>>

                        Đã ẩn

                    </option>

                </select>

                <button type="submit"
                        class="sp_nut sp_nut_chinh">

                    <i data-lucide="search"></i>

                    Tìm kiếm

                </button>

                <a href="san_pham.php"
                   class="sp_nut sp_nut_phu">

                    Làm mới

                </a>

            </form>

            <!-- BANG SAN PHAM -->

            <div class="khung_bang">

                <table class="bang_du_lieu">

                    <thead>

                        <tr>

                            <th>Mã SP</th>

                            <th>Hình ảnh</th>

                            <th>Tên sản phẩm</th>

                            <th>Danh mục</th>

                            <th>Giá bán</th>

                            <th>Tồn kho</th>

                            <th>Trạng thái</th>

                            <th>Thao tác</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($danh_sach as $sp): ?>

                            <tr>

                                <td>

                                    SP<?= (int)$sp['Ma_San_Pham'] ?>

                                </td>

                                <td>

                                    <?php

                                    $anh = basename(

                                        str_replace(

                                            '\\',

                                            '/',

                                            $sp['Hinh_Anh'] ?? ''

                                        )

                                    );

                                    ?>

                                    <?php if (
                                        $anh &&
                                        is_file(
                                            __DIR__ . '/../img/' . $anh
                                        )
                                    ): ?>

                                        <img class="sp_anh"

                                             src="../img/<?= rawurlencode($anh) ?>"

                                             alt="<?= sp_hien_thi(
                                                 $sp['Ten_San_Pham']
                                             ) ?>">

                                    <?php else: ?>

                                        <i data-lucide="package"></i>

                                    <?php endif; ?>

                                </td>

                                <td class="sp_ten">

                                    <?= sp_hien_thi(
                                        $sp['Ten_San_Pham']
                                    ) ?>

                                </td>

                                <td>

                                    <?= sp_hien_thi(
                                        $sp['Ten_Danh_Muc']
                                        ?? 'Chưa phân loại'
                                    ) ?>

                                </td>

                                <td class="sp_gia">

                                    <?= sp_tien(
                                        $sp['Gia_Ban']
                                    ) ?>

                                </td>

                                <td>

                                    <strong class="sp_so_ton
                                        <?= (int)$sp['So_Luong_Ton'] === 0
                                            ? 'sp_het_hang' : '' ?>">

                                        <?= number_format(
                                            (int)$sp['So_Luong_Ton'],
                                            0, ',', '.'
                                        ) ?>

                                    </strong>

                                    <small>đơn vị</small>

                                </td>

                                <td>

                                    <?php if (
                                        (int)$sp['Trang_Thai_So'] === 1
                                    ): ?>

                                        <span class="sp_trang_thai hoat_dong">

                                            Đang bán

                                        </span>

                                    <?php else: ?>

                                        <span class="sp_trang_thai da_an">

                                            Đã ẩn

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if ($la_admin): ?>

                                        <div class="sp_thao_tac">

                                            <a class="sp_nut_sua"
                                               title="Chỉnh sửa"
                                               href="?sua=<?= (int)$sp['Ma_San_Pham'] ?>">

                                                <i data-lucide="pencil"></i>

                                            </a>

                                            <form method="POST"
                                                  action="san_pham.php"
                                                  onsubmit="return confirm('Bạn có chắc muốn thực hiện thao tác này?');">

                                                <input type="hidden"
                                                       name="ma_bao_mat"
                                                       value="<?= sp_hien_thi(
                                                           $ma_bao_mat
                                                       ) ?>">

                                                <input type="hidden"
                                                       name="ma_san_pham"
                                                       value="<?= (int)$sp['Ma_San_Pham'] ?>">

                                                <?php if (
                                                    (int)$sp['Trang_Thai_So'] === 1
                                                ): ?>

                                                    <input type="hidden"
                                                           name="hanh_dong"
                                                           value="xoa">

                                                    <button type="submit"
                                                            class="sp_nut_xoa"
                                                            title="Ẩn sản phẩm">

                                                        <i data-lucide="trash-2"></i>

                                                    </button>

                                                <?php else: ?>

                                                    <input type="hidden"
                                                           name="hanh_dong"
                                                           value="khoi_phuc">

                                                    <button type="submit"
                                                            class="sp_nut_khoi_phuc"
                                                            title="Khôi phục">

                                                        <i data-lucide="rotate-ccw"></i>

                                                    </button>

                                                <?php endif; ?>

                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span class="sp_chi_xem">

                                            Chỉ xem

                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($danh_sach)): ?>

                            <tr>

                                <td colspan="8"
                                    class="sp_trong">

                                    Không tìm thấy sản phẩm.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="chan_trang_admin">

            <span>© PET PLANET</span>

            <span>

                <?= $la_admin

                    ? 'Quản lý sản phẩm'

                    : 'Tra cứu sản phẩm' ?>

            </span>

        </footer>

    </main>

</div>

<!-- =======================================
     JAVASCRIPT
======================================== -->

<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

<script>

    if (typeof lucide !== 'undefined') {

        lucide.createIcons();

    }

    const chonAnh = document.getElementById(
        'chon_anh'
    );

    const xemAnh = document.getElementById(
        'xem_truoc_anh'
    );

    let duongDanAnh = null;

    chonAnh?.addEventListener('change', function () {

        const tep = this.files[0];

        if (!tep || !xemAnh) return;

        if (duongDanAnh) {

            URL.revokeObjectURL(duongDanAnh);

        }

        duongDanAnh = URL.createObjectURL(tep);

        xemAnh.src = duongDanAnh;

        xemAnh.hidden = false;

    });

</script>

</body>
</html>

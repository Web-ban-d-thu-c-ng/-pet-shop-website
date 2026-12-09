
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* =========================================================
   CAC HAM HO TRO RIENG CHO TRANG QUAN LY SAN PHAM
========================================================= */

function sp_hien_thi($gia_tri): string
{
    return htmlspecialchars((string)$gia_tri, ENT_QUOTES, 'UTF-8');
}

function sp_dinh_dang_tien($so_tien): string
{
    return number_format((float)$so_tien, 0, ',', '.') . 'đ';
}

function sp_dat_thong_bao(string $loai, string $noi_dung): void
{
    $_SESSION['thong_bao_san_pham'] = [
        'loai' => $loai,
        'noi_dung' => $noi_dung
    ];
}

function sp_nhan_thong_bao(): ?array
{
    $thong_bao = $_SESSION['thong_bao_san_pham'] ?? null;
    unset($_SESSION['thong_bao_san_pham']);
    return is_array($thong_bao) ? $thong_bao : null;
}

/**
 * Xu ly upload anh. Neu khong chon anh moi thi giu nguyen anh cu.
 * Anh duoc luu trong thu muc /petshop/img/.
 */
function sp_xu_ly_anh(string $anh_cu = ''): string
{
    if (!isset($_FILES['hinh_anh']) || $_FILES['hinh_anh']['error'] === UPLOAD_ERR_NO_FILE) {
        return $anh_cu;
    }

    $tep = $_FILES['hinh_anh'];

    if ($tep['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Không thể tải ảnh lên. Vui lòng thử lại.');
    }

    if ((int)$tep['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ảnh sản phẩm không được vượt quá 5 MB.');
    }

    if (!is_uploaded_file($tep['tmp_name'])) {
        throw new RuntimeException('Tệp ảnh tải lên không hợp lệ.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tep['tmp_name']);

    $cac_dinh_dang_cho_phep = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];

    if (!isset($cac_dinh_dang_cho_phep[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF.');
    }

    $thu_muc_anh = __DIR__ . '/../img/';

    if (!is_dir($thu_muc_anh) && !mkdir($thu_muc_anh, 0755, true)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh sản phẩm.');
    }

    $ten_tep_moi = 'san_pham_' . bin2hex(random_bytes(8)) . '.' . $cac_dinh_dang_cho_phep[$mime];
    $duong_dan_dich = $thu_muc_anh . $ten_tep_moi;

    if (!move_uploaded_file($tep['tmp_name'], $duong_dan_dich)) {
        throw new RuntimeException('Không thể lưu ảnh sản phẩm.');
    }

    return $ten_tep_moi;
}

/** Tao URL quay lai va giu lai cac dieu kien loc hien tai. */
function sp_url_quay_lai(array $tham_so_loc): string
{
    $tham_so_hop_le = [];

    if (($tham_so_loc['tu_khoa'] ?? '') !== '') {
        $tham_so_hop_le['tu_khoa'] = $tham_so_loc['tu_khoa'];
    }

    if (($tham_so_loc['danh_muc'] ?? '') !== '') {
        $tham_so_hop_le['danh_muc'] = $tham_so_loc['danh_muc'];
    }

    if (($tham_so_loc['trang_thai'] ?? '') !== '') {
        $tham_so_hop_le['trang_thai'] = $tham_so_loc['trang_thai'];
    }

    $query = http_build_query($tham_so_hop_le);

    return 'san_pham.php' . ($query !== '' ? '?' . $query : '');
}

/* =========================================================
   NHAN VA KIEM TRA CAC DIEU KIEN LOC
========================================================= */

$tu_khoa = $_GET['tu_khoa'] ?? '';
$tu_khoa = is_string($tu_khoa) ? trim($tu_khoa) : '';
$tu_khoa = mb_substr($tu_khoa, 0, 100, 'UTF-8');

$ma_danh_muc_loc = $_GET['danh_muc'] ?? '';
$ma_danh_muc_loc = is_scalar($ma_danh_muc_loc) && (string)$ma_danh_muc_loc !== ''
    ? (string)max(0, (int)$ma_danh_muc_loc)
    : '';

if ($ma_danh_muc_loc === '0') {
    $ma_danh_muc_loc = '';
}

$loc_trang_thai = $_GET['trang_thai'] ?? '';

if (!is_string($loc_trang_thai) || !in_array($loc_trang_thai, ['', '1', '0'], true)) {
    $loc_trang_thai = '';
}

$tham_so_loc = [
    'tu_khoa' => $tu_khoa,
    'danh_muc' => $ma_danh_muc_loc,
    'trang_thai' => $loc_trang_thai
];

$url_quay_lai = sp_url_quay_lai($tham_so_loc);

/* =========================================================
   XU LY CAC THAO TAC POST
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        kiem_tra_ma_bao_mat();

        $hanh_dong = $_POST['hanh_dong'] ?? '';

        $ma_san_pham = filter_var(
            $_POST['ma_san_pham'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($hanh_dong === 'them' || $hanh_dong === 'cap_nhat') {

            $ten_san_pham = trim((string)($_POST['ten_san_pham'] ?? ''));
            $mo_ta = trim((string)($_POST['mo_ta'] ?? ''));

            $gia_ban = filter_var(
                $_POST['gia_ban'] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            $ma_danh_muc = filter_var(
                $_POST['ma_danh_muc'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($ten_san_pham === '' || mb_strlen($ten_san_pham, 'UTF-8') > 200) {
                throw new RuntimeException('Tên sản phẩm không được để trống và tối đa 200 ký tự.');
            }

            if ($gia_ban === false || $gia_ban < 0) {
                throw new RuntimeException('Giá bán không hợp lệ.');
            }

            if ($ma_danh_muc === false || $ma_danh_muc <= 0) {
                throw new RuntimeException('Vui lòng chọn danh mục sản phẩm.');
            }

            $stmt_danh_muc = $ket_noi->prepare(
                'SELECT Ma_Danh_Muc FROM DANH_MUC WHERE Ma_Danh_Muc = :ma_danh_muc LIMIT 1'
            );

            $stmt_danh_muc->execute([
                ':ma_danh_muc' => $ma_danh_muc
            ]);

            if (!$stmt_danh_muc->fetchColumn()) {
                throw new RuntimeException('Danh mục được chọn không tồn tại.');
            }

            if ($hanh_dong === 'them') {

                $hinh_anh = sp_xu_ly_anh();

                $sql = "INSERT INTO SAN_PHAM
                        (
                            Ma_Danh_Muc,
                            Ten_San_Pham,
                            Mo_Ta,
                            Gia_Ban,
                            Hinh_Anh,
                            Trang_Thai
                        )
                        VALUES
                        (
                            :ma_danh_muc,
                            :ten_san_pham,
                            :mo_ta,
                            :gia_ban,
                            :hinh_anh,
                            b'1'
                        )";

                $stmt = $ket_noi->prepare($sql);

                $stmt->execute([
                    ':ma_danh_muc' => $ma_danh_muc,
                    ':ten_san_pham' => $ten_san_pham,
                    ':mo_ta' => $mo_ta !== '' ? $mo_ta : null,
                    ':gia_ban' => $gia_ban,
                    ':hinh_anh' => $hinh_anh !== '' ? $hinh_anh : null
                ]);

                sp_dat_thong_bao(
                    'thanh_cong',
                    'Thêm sản phẩm mới thành công. Sản phẩm đang ở trạng thái kinh doanh.'
                );

            } else {

                if (!$ma_san_pham || $ma_san_pham <= 0) {
                    throw new RuntimeException('Mã sản phẩm cần cập nhật không hợp lệ.');
                }

                $stmt_cu = $ket_noi->prepare(
                    'SELECT Hinh_Anh FROM SAN_PHAM WHERE Ma_San_Pham = :ma_san_pham LIMIT 1'
                );

                $stmt_cu->execute([
                    ':ma_san_pham' => $ma_san_pham
                ]);

                $san_pham_cu = $stmt_cu->fetch(PDO::FETCH_ASSOC);

                if (!$san_pham_cu) {
                    throw new RuntimeException('Không tìm thấy sản phẩm cần cập nhật.');
                }

                // Khong co tuy chon xoa anh cu; khong chon anh moi thi giu anh hien tai.
                $hinh_anh = sp_xu_ly_anh(
                    (string)($san_pham_cu['Hinh_Anh'] ?? '')
                );

                $sql = "UPDATE SAN_PHAM
                        SET
                            Ma_Danh_Muc = :ma_danh_muc,
                            Ten_San_Pham = :ten_san_pham,
                            Mo_Ta = :mo_ta,
                            Gia_Ban = :gia_ban,
                            Hinh_Anh = :hinh_anh
                        WHERE Ma_San_Pham = :ma_san_pham";

                $stmt = $ket_noi->prepare($sql);

                $stmt->execute([
                    ':ma_danh_muc' => $ma_danh_muc,
                    ':ten_san_pham' => $ten_san_pham,
                    ':mo_ta' => $mo_ta !== '' ? $mo_ta : null,
                    ':gia_ban' => $gia_ban,
                    ':hinh_anh' => $hinh_anh !== '' ? $hinh_anh : null,
                    ':ma_san_pham' => $ma_san_pham
                ]);

                sp_dat_thong_bao(
                    'thanh_cong',
                    'Cập nhật thông tin sản phẩm thành công.'
                );
            }

        } elseif (
            $hanh_dong === 'ngung_kinh_doanh' ||
            $hanh_dong === 'mo_ban_lai'
        ) {

            if (!$ma_san_pham || $ma_san_pham <= 0) {
                throw new RuntimeException('Mã sản phẩm không hợp lệ.');
            }

            // Cột Trang_Thai trong database có kiểu BIT(1).
            // Dùng trực tiếp bit literal của MariaDB để tránh ép kiểu sai khi bind PDO.

            if ($hanh_dong === 'ngung_kinh_doanh') {

                $trang_thai_moi = 0;

                $sql_cap_nhat_trang_thai = "
                    UPDATE SAN_PHAM
                    SET Trang_Thai = b'0'
                    WHERE Ma_San_Pham = :ma_san_pham
                ";

            } else {

                $trang_thai_moi = 1;

                $sql_cap_nhat_trang_thai = "
                    UPDATE SAN_PHAM
                    SET Trang_Thai = b'1'
                    WHERE Ma_San_Pham = :ma_san_pham
                ";
            }

            $stmt = $ket_noi->prepare($sql_cap_nhat_trang_thai);

            $stmt->execute([
                ':ma_san_pham' => $ma_san_pham
            ]);

            // Đọc lại từ database để xác nhận trạng thái đã được cập nhật.
            $stmt_kiem_tra = $ket_noi->prepare(
                "SELECT CAST(Trang_Thai AS UNSIGNED)
                 FROM SAN_PHAM
                 WHERE Ma_San_Pham = :ma_san_pham
                 LIMIT 1"
            );

            $stmt_kiem_tra->execute([
                ':ma_san_pham' => $ma_san_pham
            ]);

            $trang_thai_sau_cap_nhat = $stmt_kiem_tra->fetchColumn();

            if ($trang_thai_sau_cap_nhat === false) {
                throw new RuntimeException('Không tìm thấy sản phẩm cần thay đổi trạng thái.');
            }

            if ((int)$trang_thai_sau_cap_nhat !== $trang_thai_moi) {
                throw new RuntimeException('Database chưa cập nhật được trạng thái sản phẩm.');
            }

            sp_dat_thong_bao(
                'thanh_cong',
                $trang_thai_moi === 1
                    ? 'Đã mở bán lại sản phẩm thành công.'
                    : 'Đã ngừng kinh doanh sản phẩm thành công.'
            );

        } else {

            throw new RuntimeException('Thao tác không hợp lệ.');
        }

        header('Location: ' . $url_quay_lai);
        exit;

    } catch (Throwable $loi) {

        error_log('Quan ly san pham: ' . $loi->getMessage());

        sp_dat_thong_bao(
            'loi',
            $loi instanceof RuntimeException
                ? $loi->getMessage()
                : 'Có lỗi xảy ra khi xử lý dữ liệu. Vui lòng kiểm tra lại và thử lại.'
        );

        header('Location: ' . $url_quay_lai);
        exit;
    }
}

$thong_bao = sp_nhan_thong_bao();

/* =========================================================
   LAY DANH SACH DANH MUC
========================================================= */

$stmt_danh_muc = $ket_noi->query(
    'SELECT Ma_Danh_Muc, Ten_Danh_Muc
     FROM DANH_MUC
     ORDER BY Ten_Danh_Muc ASC'
);

$danh_sach_danh_muc = $stmt_danh_muc->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   LAY SAN PHAM DANG SUA (NEU CO)
========================================================= */

$san_pham_sua = null;

$ma_sua = filter_var(
    $_GET['sua'] ?? null,
    FILTER_VALIDATE_INT
);

if ($ma_sua && $ma_sua > 0) {

    $stmt_sua = $ket_noi->prepare(
        'SELECT *,
                CAST(Trang_Thai AS UNSIGNED) AS Trang_Thai_Hien_Thi
         FROM SAN_PHAM
         WHERE Ma_San_Pham = :ma_san_pham
         LIMIT 1'
    );

    $stmt_sua->execute([
        ':ma_san_pham' => $ma_sua
    ]);

    $san_pham_sua = $stmt_sua->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$san_pham_sua) {
        sp_dat_thong_bao('loi', 'Không tìm thấy sản phẩm cần chỉnh sửa.');
        header('Location: ' . $url_quay_lai);
        exit;
    }
}

$hien_form = isset($_GET['them']) || $san_pham_sua !== null;

/* =========================================================
   THONG KE SAN PHAM
========================================================= */

$tong_san_pham = (int)$ket_noi->query(
    'SELECT COUNT(*) FROM SAN_PHAM'
)->fetchColumn();

$tong_dang_kinh_doanh = (int)$ket_noi->query(
    'SELECT COUNT(*)
     FROM SAN_PHAM
     WHERE CAST(Trang_Thai AS UNSIGNED) = 1'
)->fetchColumn();

$tong_ngung_kinh_doanh = (int)$ket_noi->query(
    'SELECT COUNT(*)
     FROM SAN_PHAM
     WHERE CAST(Trang_Thai AS UNSIGNED) = 0'
)->fetchColumn();

/* =========================================================
   TRUY VAN DANH SACH SAN PHAM - MAC DINH HIEN TAT CA
========================================================= */

$cau_lenh = "SELECT
                sp.*,
                CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai_Hien_Thi,
                dm.Ten_Danh_Muc
            FROM SAN_PHAM sp
            INNER JOIN DANH_MUC dm
                ON sp.Ma_Danh_Muc = dm.Ma_Danh_Muc
            WHERE 1 = 1";

$tham_so = [];

if ($tu_khoa !== '') {

    $cau_lenh .= " AND (
        sp.Ten_San_Pham LIKE :tu_khoa
        OR CAST(sp.Ma_San_Pham AS CHAR) LIKE :ma_san_pham
    )";

    $tham_so[':tu_khoa'] = '%' . $tu_khoa . '%';
    $tham_so[':ma_san_pham'] = '%' . $tu_khoa . '%';
}

if ($ma_danh_muc_loc !== '') {
    $cau_lenh .= ' AND sp.Ma_Danh_Muc = :ma_danh_muc';
    $tham_so[':ma_danh_muc'] = (int)$ma_danh_muc_loc;
}

if ($loc_trang_thai !== '') {
    $cau_lenh .= ' AND CAST(sp.Trang_Thai AS UNSIGNED) = :trang_thai';
    $tham_so[':trang_thai'] = (int)$loc_trang_thai;
}

$cau_lenh .= ' ORDER BY sp.Ma_San_Pham DESC';

$stmt_san_pham = $ket_noi->prepare($cau_lenh);
$stmt_san_pham->execute($tham_so);

$danh_sach_san_pham = $stmt_san_pham->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   MENU QUAN TRI
   CAC LIEN KET DEU TRO DEN FILE TRONG THU MUC QUAN_TRI
========================================================= */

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

$ten_quan_tri = $quan_tri_vien['Ho_Ten'] ?? 'Quản trị viên';
$ngay_hien_tai = date('d/m/Y');

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý sản phẩm | PET PLANET</title>

    <link rel="stylesheet" href="../css/quan_tri.css?v=2">

    <style>
        .sp_tieu_de_trang {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 22px;
        }

        .sp_tieu_de_trang h1 {
            margin: 0;
            color: #352b24;
            font-size: 25px;
        }

        .sp_tieu_de_trang p {
            margin: 7px 0 0;
            color: #897d72;
            font-size: 13px;
        }

        .sp_nut_chinh {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 11px 17px;
            border: 0;
            border-radius: 9px;
            background: #a86d36;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }

        .sp_nut_chinh:hover {
            background: #86552d;
        }

        .sp_nut_chinh svg {
            width: 17px;
            height: 17px;
        }

        .sp_thong_ke {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .sp_the_thong_ke {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-width: 0;
            padding: 19px;
            background: #fff;
            border: 1px solid #ebe4dc;
            border-radius: 13px;
        }

        .sp_the_thong_ke span {
            display: block;
            color: #897d72;
            font-size: 12px;
        }

        .sp_the_thong_ke strong {
            display: block;
            margin-top: 8px;
            color: #352b24;
            font-size: 25px;
        }

        .sp_the_thong_ke i {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: #f7eee4;
            color: #a86d36;
        }

        .sp_khoi {
            margin-bottom: 22px;
            padding: 22px;
            background: #fff;
            border: 1px solid #ebe4dc;
            border-radius: 14px;
            box-shadow: 0 4px 18px #38291f04;
        }

        .sp_dau_khoi {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .sp_dau_khoi h2 {
            margin: 0;
            color: #352b24;
            font-size: 18px;
        }

        .sp_dau_khoi p {
            margin: 6px 0 0;
            color: #897d72;
            font-size: 12px;
        }

        .sp_thong_bao {
            margin-bottom: 18px;
            padding: 13px 16px;
            border-radius: 9px;
            font-size: 13px;
        }

        .sp_thong_bao.thanh_cong {
            color: #286b3d;
            background: #eaf6ec;
            border: 1px solid #cde8d2;
        }

        .sp_thong_bao.loi {
            color: #a43d32;
            background: #fff0ed;
            border: 1px solid #f2d0ca;
        }

        .sp_bo_loc {
            display: grid;
            grid-template-columns: minmax(220px, 1.5fr) minmax(170px, 1fr) minmax(190px, 1fr) auto auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 18px;
        }

        .sp_nhom_nhap {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0;
        }

        .sp_nhom_nhap label {
            color: #514136;
            font-size: 12px;
            font-weight: 650;
        }

        .sp_nhom_nhap input,
        .sp_nhom_nhap select,
        .sp_nhom_nhap textarea {
            width: 100%;
            min-width: 0;
            padding: 11px 12px;
            color: #352b24;
            background: #fff;
            border: 1px solid #e5d8cc;
            border-radius: 8px;
            outline: none;
        }

        .sp_nhom_nhap input:focus,
        .sp_nhom_nhap select:focus,
        .sp_nhom_nhap textarea:focus {
            border-color: #c28b52;
            box-shadow: 0 0 0 3px #c28b5218;
        }

        .sp_nut_loc,
        .sp_nut_dat_lai {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 41px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .sp_nut_loc {
            border: 1px solid #a86d36;
            background: #a86d36;
            color: #fff;
        }

        .sp_nut_dat_lai {
            border: 1px solid #e5d8cc;
            background: #fff;
            color: #6d5a4a;
        }

        .sp_form_grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .sp_form_grid .rong {
            grid-column: 1 / -1;
        }

        .sp_form_grid textarea {
            min-height: 100px;
            resize: vertical;
        }

        .sp_anh_hien_tai {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 8px;
            color: #897d72;
            font-size: 12px;
        }

        .sp_anh_hien_tai img {
            width: 66px;
            height: 66px;
            object-fit: contain;
            border: 1px solid #ebe4dc;
            border-radius: 8px;
            background: #faf8f5;
        }

        .sp_huong_dan_anh {
            display: block;
            margin-top: 6px;
            color: #897d72;
            font-size: 11px;
        }

        .sp_hanh_dong_form {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .sp_nut_phu {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 41px;
            padding: 10px 15px;
            border: 1px solid #e5d8cc;
            border-radius: 8px;
            color: #6d5a4a;
            background: #fff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .sp_bang_wrap {
            overflow-x: auto;
        }

        .sp_bang {
            width: 100%;
            min-width: 920px;
            border-collapse: collapse;
        }

        .sp_bang th {
            padding: 14px 12px;
            color: #897d72;
            background: #f8f5f0;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sp_bang td {
            padding: 13px 12px;
            border-bottom: 1px solid #f0ebe5;
            color: #514136;
            font-size: 12px;
            vertical-align: middle;
        }

        .sp_bang tbody tr:hover {
            background: #fdfaf6;
        }

        .sp_anh_bang {
            display: grid;
            place-items: center;
            width: 58px;
            height: 58px;
            overflow: hidden;
            border: 1px solid #eee5dc;
            border-radius: 8px;
            background: #faf8f5;
            color: #b49b82;
        }

        .sp_anh_bang img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .sp_ten_san_pham {
            max-width: 260px;
            color: #352b24;
            font-weight: 650;
            line-height: 1.5;
        }

        .sp_mo_ta_bang {
            display: block;
            max-width: 260px;
            margin-top: 4px;
            overflow: hidden;
            color: #95897e;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .sp_nhan_trang_thai {
            display: inline-flex;
            align-items: center;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .sp_nhan_trang_thai.dang_kinh_doanh {
            color: #347247;
            background: #e8f5eb;
        }

        .sp_nhan_trang_thai.ngung_kinh_doanh {
            color: #a34e43;
            background: #fff0ed;
        }

        .sp_cac_nut {
            display: flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
        }

        .sp_nut_sua,
        .sp_nut_trang_thai {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            min-height: 32px;
            padding: 7px 9px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 650;
            cursor: pointer;
        }

        .sp_nut_sua {
            border: 1px solid #e5d8cc;
            color: #8b5d34;
            background: #fffaf4;
            text-decoration: none;
        }

        .sp_nut_trang_thai.ngung {
            border: 1px solid #f0d4ce;
            color: #a34e43;
            background: #fff7f5;
        }

        .sp_nut_trang_thai.mo {
            border: 1px solid #cfe6d4;
            color: #347247;
            background: #f2faf3;
        }

        .sp_nut_sua svg,
        .sp_nut_trang_thai svg {
            width: 13px;
            height: 13px;
        }

        .sp_trong {
            padding: 45px 18px;
            color: #897d72;
            text-align: center;
        }

        .sp_trong svg {
            display: block;
            width: 38px;
            height: 38px;
            margin: 0 auto 10px;
            color: #b49b82;
        }

        .sp_trong strong {
            display: block;
            margin-bottom: 6px;
            color: #514136;
            font-size: 15px;
        }

        @media (max-width: 1100px) {
            .sp_bo_loc {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .sp_tieu_de_trang,
            .sp_dau_khoi {
                align-items: flex-start;
                flex-direction: column;
            }

            .sp_thong_ke {
                grid-template-columns: 1fr;
            }

            .sp_bo_loc {
                grid-template-columns: 1fr;
            }

            .sp_form_grid {
                grid-template-columns: 1fr;
            }

            .sp_form_grid .rong {
                grid-column: auto;
            }

            .sp_khoi {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<div class="lop_phu" id="lop_phu"></div>

<!-- =====================================================
     THANH CONG CU BEN TRAI
====================================================== -->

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
        <?php
        // Xác định file đang mở để đánh dấu mục menu tương ứng.
        $trang_hien_tai = basename($_SERVER['PHP_SELF'] ?? '');
        ?>

        <?php foreach ($menu_quan_tri as $nhom => $danh_sach): ?>

            <div class="ten_nhom_menu">
                <?= sp_hien_thi($nhom) ?>
            </div>

            <?php foreach ($danh_sach as $muc): ?>

                <?php
                $duong_dan_menu = $muc[2];
                $dang_chon = basename($duong_dan_menu) === $trang_hien_tai;
                ?>

                <!--
                    Lien ket truc tiep den trang quan tri.
                    Khong dung is_file() de thay href bang dau #.
                -->
                <a href="<?= sp_hien_thi($duong_dan_menu) ?>"
                   class="muc_menu <?= $dang_chon ? 'dang_chon' : '' ?>">

                    <i data-lucide="<?= sp_hien_thi($muc[0]) ?>"></i>

                    <span><?= sp_hien_thi($muc[1]) ?></span>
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

        <form action="../xu_ly/dang_xuat.php" method="POST">

            <input type="hidden"
                   name="ma_bao_mat"
                   value="<?= sp_hien_thi(tao_ma_bao_mat()) ?>">

            <button type="submit" class="nut_dang_xuat">
                <i data-lucide="log-out"></i>
                Đăng xuất
            </button>

        </form>

    </div>

</aside>

<!-- =====================================================
     KHU VUC NOI DUNG CHINH
====================================================== -->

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
                <h3>Quản lý sản phẩm</h3>
                <p>Trang chủ / Quản lý cửa hàng / Sản phẩm</p>
            </div>

        </div>

        <div class="ben_phai_thanh_tren">

            <div class="ngay_hien_tai">
                <i data-lucide="calendar-days"></i>
                <span id="ngay_hien_tai">
                    <?= sp_hien_thi($ngay_hien_tai) ?>
                </span>
            </div>

            <div class="tai_khoan_admin">

                <div class="anh_dai_dien">
                    <i data-lucide="user-round"></i>
                </div>

                <div class="ten_admin">
                    <strong><?= sp_hien_thi($ten_quan_tri) ?></strong>
                    <small>Quản trị viên</small>
                </div>

            </div>

        </div>

    </header>

    <main class="noi_dung">

        <?php if ($thong_bao): ?>

            <div class="sp_thong_bao <?= $thong_bao['loai'] === 'thanh_cong' ? 'thanh_cong' : 'loi' ?>"
                 role="<?= $thong_bao['loai'] === 'thanh_cong' ? 'status' : 'alert' ?>">

                <?= sp_hien_thi($thong_bao['noi_dung']) ?>

            </div>

        <?php endif; ?>

        <div class="sp_tieu_de_trang">

            <div>
                <h1>Quản lý sản phẩm</h1>
                <p>Thêm mới, cập nhật và quản lý trạng thái kinh doanh của sản phẩm.</p>
            </div>

            <a href="san_pham.php?them=1<?= $url_quay_lai !== 'san_pham.php' ? '&' . http_build_query($tham_so_loc) : '' ?>"
               class="sp_nut_chinh">

                <i data-lucide="plus"></i>
                Thêm sản phẩm

            </a>

        </div>

        <!-- THONG KE -->

        <section class="sp_thong_ke">

            <article class="sp_the_thong_ke">
                <div>
                    <span>Tổng sản phẩm</span>
                    <strong><?= number_format($tong_san_pham) ?></strong>
                </div>
                <i data-lucide="package"></i>
            </article>

            <article class="sp_the_thong_ke">
                <div>
                    <span>Đang kinh doanh</span>
                    <strong><?= number_format($tong_dang_kinh_doanh) ?></strong>
                </div>
                <i data-lucide="badge-check"></i>
            </article>

            <article class="sp_the_thong_ke">
                <div>
                    <span>Ngừng kinh doanh</span>
                    <strong><?= number_format($tong_ngung_kinh_doanh) ?></strong>
                </div>
                <i data-lucide="package-x"></i>
            </article>

        </section>

        <!-- FORM THEM / SUA SAN PHAM -->

        <?php if ($hien_form): ?>

            <?php
            $dang_sua = $san_pham_sua !== null;

            $gia_tri_ten = $dang_sua
                ? $san_pham_sua['Ten_San_Pham']
                : '';

            $gia_tri_mo_ta = $dang_sua
                ? ($san_pham_sua['Mo_Ta'] ?? '')
                : '';

            $gia_tri_gia = $dang_sua
                ? $san_pham_sua['Gia_Ban']
                : '';

            $gia_tri_danh_muc = $dang_sua
                ? (int)$san_pham_sua['Ma_Danh_Muc']
                : 0;

            $anh_hien_tai = $dang_sua
                ? (string)($san_pham_sua['Hinh_Anh'] ?? '')
                : '';

            $anh_hien_tai_url = '';

            if ($anh_hien_tai !== '') {
                $anh_hien_tai_url = preg_match('~^https?://~i', $anh_hien_tai)
                    ? $anh_hien_tai
                    : '/petshop/img/' . rawurlencode(basename($anh_hien_tai));
            }
            ?>

            <section class="sp_khoi" id="form_san_pham">

                <div class="sp_dau_khoi">
                    <div>
                        <h2>
                            <?= $dang_sua ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới' ?>
                        </h2>

                        <p>
                            <?= $dang_sua
                                ? 'Chỉnh sửa thông tin sản phẩm bên dưới.'
                                : 'Điền thông tin để thêm sản phẩm vào cửa hàng.' ?>
                        </p>
                    </div>
                </div>

                <form method="POST"
                      enctype="multipart/form-data"
                      action="<?= sp_hien_thi($url_quay_lai) ?>">

                    <input type="hidden"
                           name="ma_bao_mat"
                           value="<?= sp_hien_thi(tao_ma_bao_mat()) ?>">

                    <input type="hidden"
                           name="hanh_dong"
                           value="<?= $dang_sua ? 'cap_nhat' : 'them' ?>">

                    <?php if ($dang_sua): ?>

                        <input type="hidden"
                               name="ma_san_pham"
                               value="<?= (int)$san_pham_sua['Ma_San_Pham'] ?>">

                    <?php endif; ?>

                    <div class="sp_form_grid">

                        <div class="sp_nhom_nhap">
                            <label for="ten_san_pham">Tên sản phẩm *</label>

                            <input type="text"
                                   id="ten_san_pham"
                                   name="ten_san_pham"
                                   maxlength="200"
                                   required
                                   value="<?= sp_hien_thi($gia_tri_ten) ?>"
                                   placeholder="Nhập tên sản phẩm">
                        </div>

                        <div class="sp_nhom_nhap">
                            <label for="ma_danh_muc">Danh mục *</label>

                            <select id="ma_danh_muc"
                                    name="ma_danh_muc"
                                    required>

                                <option value="">-- Chọn danh mục --</option>

                                <?php foreach ($danh_sach_danh_muc as $dm): ?>

                                    <option value="<?= (int)$dm['Ma_Danh_Muc'] ?>"
                                        <?= $gia_tri_danh_muc === (int)$dm['Ma_Danh_Muc'] ? 'selected' : '' ?>>

                                        <?= sp_hien_thi($dm['Ten_Danh_Muc']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="sp_nhom_nhap">
                            <label for="gia_ban">Giá bán (VNĐ) *</label>

                            <input type="number"
                                   id="gia_ban"
                                   name="gia_ban"
                                   min="0"
                                   step="0.01"
                                   required
                                   value="<?= sp_hien_thi($gia_tri_gia) ?>"
                                   placeholder="Ví dụ: 150000">
                        </div>

                        <div class="sp_nhom_nhap">
                            <label for="hinh_anh">Hình ảnh sản phẩm</label>

                            <input type="file"
                                   id="hinh_anh"
                                   name="hinh_anh"
                                   accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">

                            <small class="sp_huong_dan_anh">
                                Chấp nhận JPG, PNG, WEBP, GIF; tối đa 5 MB.
                            </small>

                            <?php if ($dang_sua && $anh_hien_tai_url !== ''): ?>

                                <div class="sp_anh_hien_tai">
                                    <img src="<?= sp_hien_thi($anh_hien_tai_url) ?>"
                                         alt="Ảnh hiện tại của sản phẩm">

                                    <span>
                                        Ảnh hiện tại sẽ được giữ nguyên nếu bạn không chọn ảnh mới.
                                    </span>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="sp_nhom_nhap rong">
                            <label for="mo_ta">Mô tả sản phẩm</label>

                            <textarea id="mo_ta"
                                      name="mo_ta"
                                      placeholder="Nhập mô tả sản phẩm"><?= sp_hien_thi($gia_tri_mo_ta) ?></textarea>
                        </div>

                    </div>

                    <div class="sp_hanh_dong_form">

                        <a href="<?= sp_hien_thi($url_quay_lai) ?>"
                           class="sp_nut_phu">
                            Hủy
                        </a>

                        <button type="submit" class="sp_nut_chinh">
                            <i data-lucide="save"></i>
                            <?= $dang_sua ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?>
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <!-- DANH SACH SAN PHAM -->

        <section class="sp_khoi">

            <div class="sp_dau_khoi">
                <div>
                    <h2>Danh sách sản phẩm</h2>
                    <p>Tìm kiếm theo tên, mã sản phẩm, danh mục và trạng thái kinh doanh.</p>
                </div>

                <strong>
                    <?= number_format(count($danh_sach_san_pham)) ?> sản phẩm
                </strong>
            </div>

            <form method="GET"
                  action="san_pham.php"
                  class="sp_bo_loc">

                <div class="sp_nhom_nhap">
                    <label for="tu_khoa">Tìm kiếm sản phẩm</label>

                    <input type="search"
                           id="tu_khoa"
                           name="tu_khoa"
                           value="<?= sp_hien_thi($tu_khoa) ?>"
                           placeholder="Nhập tên hoặc mã sản phẩm">
                </div>

                <div class="sp_nhom_nhap">
                    <label for="loc_danh_muc">Danh mục</label>

                    <select id="loc_danh_muc" name="danh_muc">

                        <option value="">Tất cả danh mục</option>

                        <?php foreach ($danh_sach_danh_muc as $dm): ?>

                            <option value="<?= (int)$dm['Ma_Danh_Muc'] ?>"
                                <?= $ma_danh_muc_loc === (string)$dm['Ma_Danh_Muc'] ? 'selected' : '' ?>>

                                <?= sp_hien_thi($dm['Ten_Danh_Muc']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="sp_nhom_nhap">
                    <label for="loc_trang_thai">Trạng thái kinh doanh</label>

                    <select id="loc_trang_thai" name="trang_thai">

                        <option value=""
                            <?= $loc_trang_thai === '' ? 'selected' : '' ?>>
                            Tất cả sản phẩm
                        </option>

                        <option value="1"
                            <?= $loc_trang_thai === '1' ? 'selected' : '' ?>>
                            Đang kinh doanh
                        </option>

                        <option value="0"
                            <?= $loc_trang_thai === '0' ? 'selected' : '' ?>>
                            Ngừng kinh doanh
                        </option>

                    </select>
                </div>

                <button type="submit" class="sp_nut_loc">
                    <i data-lucide="filter"></i>
                    Lọc sản phẩm
                </button>

                <a href="san_pham.php" class="sp_nut_dat_lai">
                    <i data-lucide="rotate-ccw"></i>
                    Đặt lại
                </a>

            </form>

            <div class="sp_bang_wrap">

                <table class="sp_bang">

                    <thead>
                        <tr>
                            <th>Mã SP</th>
                            <th>Hình ảnh</th>
                            <th>Tên sản phẩm</th>
                            <th>Danh mục</th>
                            <th>Giá bán</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($danh_sach_san_pham)): ?>

                            <tr>
                                <td colspan="8">

                                    <div class="sp_trong">
                                        <i data-lucide="package-search"></i>

                                        <strong>Không tìm thấy sản phẩm</strong>

                                        Không có sản phẩm phù hợp với điều kiện lọc hiện tại.
                                    </div>

                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($danh_sach_san_pham as $sp): ?>

                                <?php
                                $anh = (string)($sp['Hinh_Anh'] ?? '');

                                if ($anh !== '') {
                                    $anh_url = preg_match('~^https?://~i', $anh)
                                        ? $anh
                                        : '/petshop/img/' . rawurlencode(
                                            basename(str_replace('\\', '/', $anh))
                                        );
                                } else {
                                    $anh_url = '';
                                }

                                $dang_kinh_doanh = (int)$sp['Trang_Thai_Hien_Thi'] === 1;

                                $ngay_tao = !empty($sp['Ngay_Tao'])
                                    ? date('d/m/Y', strtotime($sp['Ngay_Tao']))
                                    : '—';
                                ?>

                                <tr>

                                    <td>#<?= (int)$sp['Ma_San_Pham'] ?></td>

                                    <td>
                                        <div class="sp_anh_bang">

                                            <?php if ($anh_url !== ''): ?>

                                                <img src="<?= sp_hien_thi($anh_url) ?>"
                                                     alt="<?= sp_hien_thi($sp['Ten_San_Pham']) ?>"
                                                     loading="lazy">

                                            <?php else: ?>

                                                <i data-lucide="image"></i>

                                            <?php endif; ?>

                                        </div>
                                    </td>

                                    <td>
                                        <div class="sp_ten_san_pham">
                                            <?= sp_hien_thi($sp['Ten_San_Pham']) ?>
                                        </div>

                                        <?php if (!empty($sp['Mo_Ta'])): ?>

                                            <small class="sp_mo_ta_bang">
                                                <?= sp_hien_thi($sp['Mo_Ta']) ?>
                                            </small>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= sp_hien_thi($sp['Ten_Danh_Muc']) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= sp_dinh_dang_tien($sp['Gia_Ban']) ?>
                                        </strong>
                                    </td>

                                    <td>

                                        <?php if ($dang_kinh_doanh): ?>

                                            <span class="sp_nhan_trang_thai dang_kinh_doanh">
                                                Đang kinh doanh
                                            </span>

                                        <?php else: ?>

                                            <span class="sp_nhan_trang_thai ngung_kinh_doanh">
                                                Ngừng kinh doanh
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= sp_hien_thi($ngay_tao) ?>
                                    </td>

                                    <td>

                                        <div class="sp_cac_nut">

                                            <a class="sp_nut_sua"
                                               href="san_pham.php?sua=<?= (int)$sp['Ma_San_Pham'] ?><?= $url_quay_lai !== 'san_pham.php' ? '&' . http_build_query($tham_so_loc) : '' ?>">

                                                <i data-lucide="pencil"></i>
                                                Sửa

                                            </a>

                                            <form method="POST"
                                                  action="<?= sp_hien_thi($url_quay_lai) ?>"
                                                  onsubmit="return confirm('<?= $dang_kinh_doanh
                                                      ? 'Bạn có chắc muốn ngừng kinh doanh sản phẩm này?'
                                                      : 'Bạn có muốn mở bán lại sản phẩm này?' ?>');">

                                                <input type="hidden"
                                                       name="ma_bao_mat"
                                                       value="<?= sp_hien_thi(tao_ma_bao_mat()) ?>">

                                                <input type="hidden"
                                                       name="ma_san_pham"
                                                       value="<?= (int)$sp['Ma_San_Pham'] ?>">

                                                <input type="hidden"
                                                       name="hanh_dong"
                                                       value="<?= $dang_kinh_doanh
                                                           ? 'ngung_kinh_doanh'
                                                           : 'mo_ban_lai' ?>">

                                                <?php if ($dang_kinh_doanh): ?>

                                                    <button type="submit"
                                                            class="sp_nut_trang_thai ngung">

                                                        <i data-lucide="pause-circle"></i>
                                                        Ngừng kinh doanh

                                                    </button>

                                                <?php else: ?>

                                                    <button type="submit"
                                                            class="sp_nut_trang_thai mo">

                                                        <i data-lucide="play-circle"></i>
                                                        Mở bán lại

                                                    </button>

                                                <?php endif; ?>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="chan_trang_admin">
            <span>© <?= date('Y') ?> PET PLANET</span>
            <span>Hệ thống quản trị cửa hàng</span>
        </footer>

    </main>

</div>

<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script src="../js/quan_tri.js?v=1"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    if (window.lucide) {
        window.lucide.createIcons();
    }

    // Chuyen den form them/sua va focus vao noi dung form.
    const formSanPham = document.getElementById('form_san_pham');

    if (formSanPham) {
        formSanPham.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

});
</script>

</body>
</html>

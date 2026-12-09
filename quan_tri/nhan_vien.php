
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* =========================================================
   QUAN LY NHAN VIEN - PET PLANET
========================================================= */

$nv_vai_tro = [
    'NhanVienKho'   => 'Nhân viên kho',
    'ThuNgan'       => 'Thu ngân',
    'NhanVien'      => 'Nhân viên',
    'NhanVienHoTro' => 'Nhân viên hỗ trợ'
];

function nv_hien_thi($gia_tri): string
{
    return htmlspecialchars((string)$gia_tri, ENT_QUOTES, 'UTF-8');
}

function nv_dat_thong_bao(string $loai, string $noi_dung): void
{
    $_SESSION['thong_bao_nhan_vien'] = [
        'loai' => $loai,
        'noi_dung' => $noi_dung
    ];
}

function nv_nhan_thong_bao(): ?array
{
    $thong_bao = $_SESSION['thong_bao_nhan_vien'] ?? null;
    unset($_SESSION['thong_bao_nhan_vien']);
    return is_array($thong_bao) ? $thong_bao : null;
}

function nv_url_quay_lai(array $bo_loc): string
{
    $tham_so = [];

    if (($bo_loc['tu_khoa'] ?? '') !== '') {
        $tham_so['tu_khoa'] = $bo_loc['tu_khoa'];
    }

    if (($bo_loc['vai_tro'] ?? '') !== '') {
        $tham_so['vai_tro'] = $bo_loc['vai_tro'];
    }

    if (($bo_loc['trang_thai'] ?? '') !== '') {
        $tham_so['trang_thai'] = $bo_loc['trang_thai'];
    }

    $query = http_build_query($tham_so);

    return 'nhan_vien.php' . ($query !== '' ? '?' . $query : '');
}

function nv_lay_nhan_vien(
    PDO $ket_noi,
    int $ma_nhan_vien,
    array $vai_tro_hop_le
): ?array {
    $dau_hoi = implode(',', array_fill(0, count($vai_tro_hop_le), '?'));

    $sql = "SELECT
                Ma_Nguoi_Dung,
                Ten_Dang_Nhap,
                Ho_Ten,
                Email,
                So_Dien_Thoai,
                Vai_Tro,
                CAST(Trang_Thai AS UNSIGNED) AS Trang_Thai_Hien_Thi,
                Ngay_Tao
            FROM nguoi_dung
            WHERE Ma_Nguoi_Dung = ?
              AND Vai_Tro IN ($dau_hoi)
            LIMIT 1";

    $stmt = $ket_noi->prepare($sql);

    $stmt->execute(
        array_merge([$ma_nhan_vien], $vai_tro_hop_le)
    );

    $du_lieu = $stmt->fetch(PDO::FETCH_ASSOC);

    return $du_lieu ?: null;
}

function nv_kiem_tra_thong_tin(
    PDO $ket_noi,
    string $ten_dang_nhap,
    string $email,
    ?int $ma_ngoai_tru = null
): void {
    $sql = "SELECT Ma_Nguoi_Dung
            FROM nguoi_dung
            WHERE (
                Ten_Dang_Nhap = :ten_dang_nhap
                OR Email = :email
            )";

    $params = [
        ':ten_dang_nhap' => $ten_dang_nhap,
        ':email' => $email
    ];

    if ($ma_ngoai_tru !== null) {
        $sql .= ' AND Ma_Nguoi_Dung <> :ma_ngoai_tru';
        $params[':ma_ngoai_tru'] = $ma_ngoai_tru;
    }

    $sql .= ' LIMIT 1';

    $stmt = $ket_noi->prepare($sql);
    $stmt->execute($params);

    if ($stmt->fetchColumn()) {
        throw new RuntimeException(
            'Tên đăng nhập hoặc email đã được sử dụng bởi tài khoản khác.'
        );
    }
}

/* =========================================================
   BO LOC
========================================================= */

$tu_khoa = $_GET['tu_khoa'] ?? '';
$tu_khoa = is_string($tu_khoa) ? trim($tu_khoa) : '';
$tu_khoa = mb_substr($tu_khoa, 0, 100, 'UTF-8');

$loc_vai_tro = $_GET['vai_tro'] ?? '';

if (!is_string($loc_vai_tro) || !isset($nv_vai_tro[$loc_vai_tro])) {
    $loc_vai_tro = '';
}

$loc_trang_thai = $_GET['trang_thai'] ?? '';

if (
    !is_string($loc_trang_thai) ||
    !in_array($loc_trang_thai, ['', '1', '0'], true)
) {
    $loc_trang_thai = '';
}

$bo_loc = [
    'tu_khoa' => $tu_khoa,
    'vai_tro' => $loc_vai_tro,
    'trang_thai' => $loc_trang_thai
];

$url_quay_lai = nv_url_quay_lai($bo_loc);

/* =========================================================
   XU LY CAC THAO TAC
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        kiem_tra_ma_bao_mat();

        $hanh_dong = (string)($_POST['hanh_dong'] ?? '');

        $vai_tro_hop_le = array_keys($nv_vai_tro);

        if ($hanh_dong === 'them' || $hanh_dong === 'cap_nhat') {

            $ma_nhan_vien = filter_var(
                $_POST['ma_nguoi_dung'] ?? null,
                FILTER_VALIDATE_INT
            );

            $ten_dang_nhap = trim(
                (string)($_POST['ten_dang_nhap'] ?? '')
            );

            $ho_ten = trim(
                (string)($_POST['ho_ten'] ?? '')
            );

            $email = trim(
                (string)($_POST['email'] ?? '')
            );

            $so_dien_thoai = trim(
                (string)($_POST['so_dien_thoai'] ?? '')
            );

            $vai_tro = (string)($_POST['vai_tro'] ?? '');

            $mat_khau = (string)($_POST['mat_khau'] ?? '');

            /* KIEM TRA DU LIEU */

            if (
                $ten_dang_nhap === '' ||
                mb_strlen($ten_dang_nhap, 'UTF-8') > 50
            ) {
                throw new RuntimeException(
                    'Tên đăng nhập không được để trống và tối đa 50 ký tự.'
                );
            }

            if (!preg_match('/^[A-Za-z0-9_.-]+$/', $ten_dang_nhap)) {
                throw new RuntimeException(
                    'Tên đăng nhập chỉ được chứa chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.'
                );
            }

            if (
                $ho_ten === '' ||
                mb_strlen($ho_ten, 'UTF-8') > 100
            ) {
                throw new RuntimeException(
                    'Họ tên không được để trống và tối đa 100 ký tự.'
                );
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                mb_strlen($email, 'UTF-8') > 100
            ) {
                throw new RuntimeException(
                    'Địa chỉ email không hợp lệ hoặc vượt quá 100 ký tự.'
                );
            }

            if (
                $so_dien_thoai !== '' &&
                (
                    !preg_match('/^[0-9+(). -]{7,20}$/', $so_dien_thoai) ||
                    mb_strlen($so_dien_thoai, 'UTF-8') > 15
                )
            ) {
                throw new RuntimeException(
                    'Số điện thoại không hợp lệ (tối đa 15 ký tự).'
                );
            }

            if (!in_array($vai_tro, $vai_tro_hop_le, true)) {
                throw new RuntimeException('Vai trò nhân viên không hợp lệ.');
            }

            /* THEM NHAN VIEN */

            if ($hanh_dong === 'them') {

                if ($mat_khau === '' || strlen($mat_khau) < 6) {
                    throw new RuntimeException(
                        'Mật khẩu mới phải có ít nhất 6 ký tự.'
                    );
                }

                nv_kiem_tra_thong_tin(
                    $ket_noi,
                    $ten_dang_nhap,
                    $email
                );

                $mat_khau_ma_hoa = password_hash(
                    $mat_khau,
                    PASSWORD_DEFAULT
                );

                if ($mat_khau_ma_hoa === false) {
                    throw new RuntimeException(
                        'Không thể mã hóa mật khẩu.'
                    );
                }

                $sql = "INSERT INTO nguoi_dung
                        (
                            Ten_Dang_Nhap,
                            Mat_Khau,
                            Ho_Ten,
                            Email,
                            So_Dien_Thoai,
                            Vai_Tro,
                            Trang_Thai
                        )
                        VALUES
                        (
                            :ten_dang_nhap,
                            :mat_khau,
                            :ho_ten,
                            :email,
                            :so_dien_thoai,
                            :vai_tro,
                            b'1'
                        )";

                $stmt = $ket_noi->prepare($sql);

                $stmt->execute([
                    ':ten_dang_nhap' => $ten_dang_nhap,
                    ':mat_khau' => $mat_khau_ma_hoa,
                    ':ho_ten' => $ho_ten,
                    ':email' => $email,
                    ':so_dien_thoai' => $so_dien_thoai !== ''
                        ? $so_dien_thoai
                        : null,
                    ':vai_tro' => $vai_tro
                ]);

                nv_dat_thong_bao(
                    'thanh_cong',
                    'Đã thêm nhân viên mới thành công.'
                );

            } else {

                /* CAP NHAT NHAN VIEN */

                if (!$ma_nhan_vien || $ma_nhan_vien <= 0) {
                    throw new RuntimeException(
                        'Mã nhân viên không hợp lệ.'
                    );
                }

                $nhan_vien_hien_tai = nv_lay_nhan_vien(
                    $ket_noi,
                    $ma_nhan_vien,
                    $vai_tro_hop_le
                );

                if (!$nhan_vien_hien_tai) {
                    throw new RuntimeException(
                        'Không tìm thấy tài khoản nhân viên cần cập nhật.'
                    );
                }

                nv_kiem_tra_thong_tin(
                    $ket_noi,
                    $ten_dang_nhap,
                    $email,
                    $ma_nhan_vien
                );

                if ($mat_khau !== '' && strlen($mat_khau) < 6) {
                    throw new RuntimeException(
                        'Mật khẩu mới phải có ít nhất 6 ký tự.'
                    );
                }

                $mat_khau_ma_hoa = null;

                if ($mat_khau !== '') {

                    $mat_khau_ma_hoa = password_hash(
                        $mat_khau,
                        PASSWORD_DEFAULT
                    );

                    if ($mat_khau_ma_hoa === false) {
                        throw new RuntimeException(
                            'Không thể mã hóa mật khẩu.'
                        );
                    }
                }

                $sql = "UPDATE nguoi_dung
                        SET
                            Ten_Dang_Nhap = :ten_dang_nhap,
                            Ho_Ten = :ho_ten,
                            Email = :email,
                            So_Dien_Thoai = :so_dien_thoai,
                            Vai_Tro = :vai_tro
                        WHERE Ma_Nguoi_Dung = :ma_nhan_vien
                          AND Vai_Tro IN (
                            'NhanVienKho',
                            'ThuNgan',
                            'NhanVien',
                            'NhanVienHoTro'
                          )";

                $stmt = $ket_noi->prepare($sql);

                $stmt->execute([
                    ':ten_dang_nhap' => $ten_dang_nhap,
                    ':ho_ten' => $ho_ten,
                    ':email' => $email,
                    ':so_dien_thoai' => $so_dien_thoai !== ''
                        ? $so_dien_thoai
                        : null,
                    ':vai_tro' => $vai_tro,
                    ':ma_nhan_vien' => $ma_nhan_vien
                ]);

                /* DOI MAT KHAU NEU CO NHAP */

                if ($mat_khau_ma_hoa !== null) {

                    $stmt_mk = $ket_noi->prepare(
                        "UPDATE nguoi_dung
                         SET Mat_Khau = :mat_khau
                         WHERE Ma_Nguoi_Dung = :ma_nhan_vien
                           AND Vai_Tro IN (
                                'NhanVienKho',
                                'ThuNgan',
                                'NhanVien',
                                'NhanVienHoTro'
                           )"
                    );

                    $stmt_mk->execute([
                        ':mat_khau' => $mat_khau_ma_hoa,
                        ':ma_nhan_vien' => $ma_nhan_vien
                    ]);
                }

                nv_dat_thong_bao(
                    'thanh_cong',
                    'Đã cập nhật thông tin nhân viên thành công.'
                );
            }

        } elseif (
            $hanh_dong === 'khoa' ||
            $hanh_dong === 'mo_khoa'
        ) {

            /* KHOA / MO KHOA TAI KHOAN */

            $ma_nhan_vien = filter_var(
                $_POST['ma_nguoi_dung'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$ma_nhan_vien || $ma_nhan_vien <= 0) {
                throw new RuntimeException(
                    'Mã nhân viên không hợp lệ.'
                );
            }

            $trang_thai_bit = $hanh_dong === 'khoa'
                ? "b'0'"
                : "b'1'";

            $sql = "UPDATE nguoi_dung
                    SET Trang_Thai = $trang_thai_bit
                    WHERE Ma_Nguoi_Dung = :ma_nhan_vien
                      AND Vai_Tro IN (
                        'NhanVienKho',
                        'ThuNgan',
                        'NhanVien',
                        'NhanVienHoTro'
                      )";

            $stmt = $ket_noi->prepare($sql);

            $stmt->execute([
                ':ma_nhan_vien' => $ma_nhan_vien
            ]);

            if ($stmt->rowCount() === 0) {

                $kiem_tra = nv_lay_nhan_vien(
                    $ket_noi,
                    $ma_nhan_vien,
                    $vai_tro_hop_le
                );

                if (!$kiem_tra) {
                    throw new RuntimeException(
                        'Không tìm thấy nhân viên cần thay đổi trạng thái.'
                    );
                }
            }

            nv_dat_thong_bao(
                'thanh_cong',
                $hanh_dong === 'khoa'
                    ? 'Đã khóa tài khoản nhân viên.'
                    : 'Đã mở khóa tài khoản nhân viên.'
            );

        } else {

            throw new RuntimeException('Thao tác không hợp lệ.');
        }

        header('Location: ' . $url_quay_lai);
        exit;

    } catch (Throwable $loi) {

        error_log('Quan ly nhan vien: ' . $loi->getMessage());

        if (
            $loi instanceof PDOException &&
            $loi->getCode() === '23000'
        ) {
            $noi_dung_loi = 'Tên đăng nhập hoặc email đã tồn tại. Vui lòng sử dụng thông tin khác.';
        } else {
            $noi_dung_loi = $loi instanceof RuntimeException
                ? $loi->getMessage()
                : 'Có lỗi xảy ra khi xử lý dữ liệu. Vui lòng thử lại.';
        }

        nv_dat_thong_bao('loi', $noi_dung_loi);

        header('Location: ' . $url_quay_lai);
        exit;
    }
}

$thong_bao = nv_nhan_thong_bao();

/* =========================================================
   DU LIEU FORM SUA
========================================================= */

$nhan_vien_sua = null;

$ma_sua = filter_var(
    $_GET['sua'] ?? null,
    FILTER_VALIDATE_INT
);

if ($ma_sua && $ma_sua > 0) {

    $nhan_vien_sua = nv_lay_nhan_vien(
        $ket_noi,
        $ma_sua,
        array_keys($nv_vai_tro)
    );

    if (!$nhan_vien_sua) {

        nv_dat_thong_bao(
            'loi',
            'Không tìm thấy nhân viên cần chỉnh sửa.'
        );

        header('Location: ' . $url_quay_lai);
        exit;
    }
}

$hien_form = isset($_GET['them']) || $nhan_vien_sua !== null;

/* =========================================================
   THONG KE NHAN VIEN
========================================================= */

$tham_so_vai_tro = [];
$danh_sach_placeholder_vai_tro = [];

foreach (array_keys($nv_vai_tro) as $i => $ma_vai_tro) {

    $placeholder = ':vai_tro_' . $i;

    $danh_sach_placeholder_vai_tro[] = $placeholder;

    $tham_so_vai_tro[$placeholder] = $ma_vai_tro;
}

$dau_hoi_vai_tro = implode(
    ',',
    $danh_sach_placeholder_vai_tro
);

$sql_thong_ke = "SELECT
                    COUNT(*) AS tong,

                    SUM(
                        CASE
                            WHEN CAST(Trang_Thai AS UNSIGNED) = 1
                            THEN 1 ELSE 0
                        END
                    ) AS dang_hoat_dong,

                    SUM(
                        CASE
                            WHEN CAST(Trang_Thai AS UNSIGNED) = 0
                            THEN 1 ELSE 0
                        END
                    ) AS da_khoa,

                    SUM(
                        CASE
                            WHEN Vai_Tro = 'NhanVienKho'
                            THEN 1 ELSE 0
                        END
                    ) AS nhan_vien_kho,

                    SUM(
                        CASE
                            WHEN Vai_Tro = 'ThuNgan'
                            THEN 1 ELSE 0
                        END
                    ) AS thu_ngan,

                    SUM(
                        CASE
                            WHEN Vai_Tro = 'NhanVienHoTro'
                            THEN 1 ELSE 0
                        END
                    ) AS ho_tro

                 FROM nguoi_dung

                 WHERE Vai_Tro IN ($dau_hoi_vai_tro)";

$stmt_thong_ke = $ket_noi->prepare($sql_thong_ke);
$stmt_thong_ke->execute($tham_so_vai_tro);

$thong_ke = $stmt_thong_ke->fetch(PDO::FETCH_ASSOC) ?: [];

/* =========================================================
   TRUY VAN DANH SACH NHAN VIEN
========================================================= */

$sql_danh_sach = "SELECT
                    Ma_Nguoi_Dung,
                    Ten_Dang_Nhap,
                    Ho_Ten,
                    Email,
                    So_Dien_Thoai,
                    Vai_Tro,
                    CAST(Trang_Thai AS UNSIGNED) AS Trang_Thai_Hien_Thi,
                    Ngay_Tao

                  FROM nguoi_dung

                  WHERE Vai_Tro IN ($dau_hoi_vai_tro)";

$tham_so_ds = $tham_so_vai_tro;

if ($tu_khoa !== '') {

    $sql_danh_sach .= " AND (
        Ho_Ten LIKE :tu_khoa_ho_ten
        OR Ten_Dang_Nhap LIKE :tu_khoa_ten_dang_nhap
        OR Email LIKE :tu_khoa_email
        OR CAST(Ma_Nguoi_Dung AS CHAR) LIKE :tu_khoa_ma
    )";

    $chuoi_tim_kiem = '%' . $tu_khoa . '%';

    $tham_so_ds[':tu_khoa_ho_ten'] = $chuoi_tim_kiem;
    $tham_so_ds[':tu_khoa_ten_dang_nhap'] = $chuoi_tim_kiem;
    $tham_so_ds[':tu_khoa_email'] = $chuoi_tim_kiem;
    $tham_so_ds[':tu_khoa_ma'] = $chuoi_tim_kiem;
}

if ($loc_vai_tro !== '') {

    $sql_danh_sach .= ' AND Vai_Tro = :vai_tro';

    $tham_so_ds[':vai_tro'] = $loc_vai_tro;
}

if ($loc_trang_thai !== '') {

    $sql_danh_sach .= ' AND CAST(Trang_Thai AS UNSIGNED) = :trang_thai';

    $tham_so_ds[':trang_thai'] = (int)$loc_trang_thai;
}

$sql_danh_sach .= ' ORDER BY Ma_Nguoi_Dung DESC';

$stmt_ds = $ket_noi->prepare($sql_danh_sach);
$stmt_ds->execute($tham_so_ds);

$danh_sach_nhan_vien = $stmt_ds->fetchAll(PDO::FETCH_ASSOC);

$ten_quan_tri = $quan_tri_vien['Ho_Ten'] ?? 'Quản trị viên';

/* =========================================================
   MENU QUAN TRI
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

$trang_hien_tai = basename(
    $_SERVER['PHP_SELF'] ?? 'nhan_vien.php'
);

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý nhân viên | PET PLANET</title>

    <link rel="stylesheet"
          href="../css/quan_tri.css?v=2">

    <style>

        .nv_tieu_de {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
        }

        .nv_tieu_de h1 {
            margin: 0;
            color: #352b24;
            font-size: 25px;
        }

        .nv_tieu_de p {
            margin: 7px 0 0;
            color: #897d72;
            font-size: 13px;
        }

        .nv_nut_chinh {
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
            font-weight: 650;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .nv_nut_chinh:hover {
            background: #86552d;
        }

        .nv_nut_chinh svg,
        .nv_nut_phu svg {
            width: 16px;
            height: 16px;
        }

        .nv_thong_ke {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 22px;
        }

        .nv_the_thong_ke {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px;
            background: #fff;
            border: 1px solid #ebe4dc;
            border-radius: 13px;
        }

        .nv_the_thong_ke span {
            display: block;
            color: #897d72;
            font-size: 12px;
        }

        .nv_the_thong_ke strong {
            display: block;
            margin-top: 8px;
            color: #352b24;
            font-size: 25px;
        }

        .nv_the_thong_ke i {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: #f7eee4;
            color: #a86d36;
        }

        .nv_khoi {
            margin-bottom: 22px;
            padding: 22px;
            background: #fff;
            border: 1px solid #ebe4dc;
            border-radius: 14px;
            box-shadow: 0 4px 18px #38291f04;
        }

        .nv_dau_khoi {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .nv_dau_khoi h2 {
            margin: 0;
            color: #352b24;
            font-size: 18px;
        }

        .nv_dau_khoi p {
            margin: 6px 0 0;
            color: #897d72;
            font-size: 12px;
        }

        .nv_thong_bao {
            margin-bottom: 18px;
            padding: 13px 16px;
            border-radius: 9px;
            font-size: 13px;
        }

        .nv_thong_bao.thanh_cong {
            color: #286b3d;
            background: #eaf6ec;
            border: 1px solid #cde8d2;
        }

        .nv_thong_bao.loi {
            color: #a43d32;
            background: #fff0ed;
            border: 1px solid #f2d0ca;
        }

        .nv_bo_loc {
            display: grid;
            grid-template-columns:
                minmax(220px, 1.5fr)
                minmax(170px, 1fr)
                minmax(170px, 1fr)
                auto auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 18px;
        }

        .nv_nhom_nhap {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0;
        }

        .nv_nhom_nhap label {
            color: #514136;
            font-size: 12px;
            font-weight: 650;
        }

        .nv_nhom_nhap input,
        .nv_nhom_nhap select {
            width: 100%;
            min-width: 0;
            padding: 11px 12px;
            color: #352b24;
            background: #fff;
            border: 1px solid #e5d8cc;
            border-radius: 8px;
            outline: none;
        }

        .nv_nhom_nhap input:focus,
        .nv_nhom_nhap select:focus {
            border-color: #c28b52;
            box-shadow: 0 0 0 3px #c28b5218;
        }

        .nv_nut_loc,
        .nv_nut_dat_lai {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 41px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            text-decoration: none;
            cursor: pointer;
        }

        .nv_nut_loc {
            border: 1px solid #a86d36;
            background: #a86d36;
            color: #fff;
        }

        .nv_nut_dat_lai {
            border: 1px solid #e5d8cc;
            background: #fff;
            color: #6d5a4a;
        }

        .nv_form_grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .nv_form_grid .rong {
            grid-column: 1 / -1;
        }

        .nv_huong_dan {
            display: block;
            margin-top: 5px;
            color: #928579;
            font-size: 11px;
            line-height: 1.5;
        }

        .nv_hanh_dong_form {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .nv_nut_phu {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 41px;
            padding: 10px 15px;
            border: 1px solid #e5d8cc;
            border-radius: 8px;
            color: #6d5a4a;
            background: #fff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 650;
            cursor: pointer;
        }

        .nv_bang_wrap {
            overflow-x: auto;
        }

        .nv_bang {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        .nv_bang th {
            padding: 13px 11px;
            color: #897d72;
            background: #f8f5f0;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .nv_bang td {
            padding: 13px 11px;
            border-bottom: 1px solid #f0ebe5;
            color: #514136;
            font-size: 12px;
            vertical-align: middle;
        }

        .nv_bang tbody tr:hover {
            background: #fdfaf6;
        }

        .nv_ma {
            font-weight: 700;
            color: #8b5d34;
        }

        .nv_ten {
            font-weight: 700;
            color: #352b24;
        }

        .nv_tai_khoan {
            display: block;
            margin-top: 4px;
            color: #9a8c7f;
            font-size: 11px;
        }

        .nv_email {
            display: block;
            margin-top: 4px;
            color: #9a8c7f;
            font-size: 11px;
        }

        .nv_nhan {
            display: inline-flex;
            align-items: center;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .nv_nhan.kho {
            color: #7352a3;
            background: #f1eafa;
        }

        .nv_nhan.thungan {
            color: #94621f;
            background: #fff3dc;
        }

        .nv_nhan.nhanvien {
            color: #426e91;
            background: #eaf3fa;
        }

        .nv_nhan.hotro {
            color: #28735d;
            background: #e8f6f0;
        }

        .nv_nhan.hoat_dong {
            color: #347247;
            background: #e8f5eb;
        }

        .nv_nhan.bi_khoa {
            color: #a34e43;
            background: #fff0ed;
        }

        .nv_thao_tac {
            display: flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
        }

        .nv_nut_sua,
        .nv_nut_trang_thai {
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

        .nv_nut_sua {
            border: 1px solid #e5d8cc;
            color: #8b5d34;
            background: #fffaf4;
            text-decoration: none;
        }

        .nv_nut_trang_thai.khoa {
            border: 1px solid #f0d4ce;
            color: #a34e43;
            background: #fff7f5;
        }

        .nv_nut_trang_thai.mo {
            border: 1px solid #cfe6d4;
            color: #347247;
            background: #f2faf3;
        }

        .nv_nut_sua svg,
        .nv_nut_trang_thai svg {
            width: 13px;
            height: 13px;
        }

        .nv_trong {
            padding: 42px 16px;
            color: #897d72;
            text-align: center;
        }

        .nv_trong svg {
            display: block;
            width: 38px;
            height: 38px;
            margin: 0 auto 10px;
            color: #b49b82;
        }

        .nv_trong strong {
            display: block;
            margin-bottom: 6px;
            color: #514136;
            font-size: 15px;
        }

        @media(max-width: 1100px) {
            .nv_thong_ke {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .nv_bo_loc {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 700px) {
            .nv_tieu_de,
            .nv_dau_khoi {
                align-items: flex-start;
                flex-direction: column;
            }

            .nv_thong_ke {
                grid-template-columns: 1fr 1fr;
            }

            .nv_bo_loc,
            .nv_form_grid {
                grid-template-columns: 1fr;
            }

            .nv_form_grid .rong {
                grid-column: auto;
            }

            .nv_khoi {
                padding: 16px;
            }
        }

        @media(max-width: 420px) {
            .nv_thong_ke {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<div class="lop_phu" id="lop_phu"></div>

<!-- =====================================================
     MENU BEN TRAI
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

        <?php foreach ($menu_quan_tri as $nhom => $danh_sach): ?>

            <div class="ten_nhom_menu">
                <?= nv_hien_thi($nhom) ?>
            </div>

            <?php foreach ($danh_sach as $muc): ?>

                <?php
                $dang_chon = basename($muc[2]) === $trang_hien_tai;
                ?>

                <a href="<?= nv_hien_thi($muc[2]) ?>"
                   class="muc_menu <?= $dang_chon ? 'dang_chon' : '' ?>">

                    <i data-lucide="<?= nv_hien_thi($muc[0]) ?>"></i>

                    <span>
                        <?= nv_hien_thi($muc[1]) ?>
                    </span>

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
                   value="<?= nv_hien_thi(tao_ma_bao_mat()) ?>">

            <button type="submit" class="nut_dang_xuat">

                <i data-lucide="log-out"></i>
                Đăng xuất

            </button>

        </form>

    </div>

</aside>

<!-- =====================================================
     NOI DUNG CHINH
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
                <h3>Quản lý nhân viên</h3>
                <p>Trang chủ / Người dùng và hỗ trợ / Nhân viên</p>
            </div>

        </div>

        <div class="ben_phai_thanh_tren">

            <div class="ngay_hien_tai">

                <i data-lucide="calendar-days"></i>

                <span><?= date('d/m/Y') ?></span>

            </div>

            <div class="tai_khoan_admin">

                <div class="anh_dai_dien">
                    <i data-lucide="user-round"></i>
                </div>

                <div class="ten_admin">

                    <strong>
                        <?= nv_hien_thi($ten_quan_tri) ?>
                    </strong>

                    <small>Quản trị viên</small>

                </div>

            </div>

        </div>

    </header>

    <main class="noi_dung">

        <!-- THONG BAO -->

        <?php if ($thong_bao): ?>

            <div class="nv_thong_bao <?= $thong_bao['loai'] === 'thanh_cong' ? 'thanh_cong' : 'loi' ?>"
                 role="status">

                <?= nv_hien_thi($thong_bao['noi_dung']) ?>

            </div>

        <?php endif; ?>

        <!-- TIEU DE -->

        <div class="nv_tieu_de">

            <div>

                <h1>Quản lý nhân viên</h1>

                <p>
                    Quản lý tài khoản, thông tin, vai trò và trạng thái
                    hoạt động của nhân viên PET PLANET.
                </p>

            </div>

            <a href="nhan_vien.php?them=1<?= $url_quay_lai !== 'nhan_vien.php' ? '&' . http_build_query($bo_loc) : '' ?>"
               class="nv_nut_chinh">

                <i data-lucide="user-plus"></i>
                Thêm nhân viên

            </a>

        </div>

        <!-- THONG KE -->

        <section class="nv_thong_ke">

            <article class="nv_the_thong_ke">

                <div>
                    <span>Tổng nhân viên</span>

                    <strong>
                        <?= number_format((int)($thong_ke['tong'] ?? 0)) ?>
                    </strong>
                </div>

                <i data-lucide="users"></i>

            </article>

            <article class="nv_the_thong_ke">

                <div>
                    <span>Đang hoạt động</span>

                    <strong>
                        <?= number_format((int)($thong_ke['dang_hoat_dong'] ?? 0)) ?>
                    </strong>
                </div>

                <i data-lucide="user-check"></i>

            </article>

            <article class="nv_the_thong_ke">

                <div>
                    <span>Tài khoản đã khóa</span>

                    <strong>
                        <?= number_format((int)($thong_ke['da_khoa'] ?? 0)) ?>
                    </strong>
                </div>

                <i data-lucide="user-x"></i>

            </article>

            <article class="nv_the_thong_ke">

                <div>
                    <span>Nhân viên hỗ trợ</span>

                    <strong>
                        <?= number_format((int)($thong_ke['ho_tro'] ?? 0)) ?>
                    </strong>
                </div>

                <i data-lucide="headset"></i>

            </article>

        </section>

        <!-- FORM THEM / SUA -->

        <?php if ($hien_form): ?>

            <?php

            $dang_sua = $nhan_vien_sua !== null;

            $form_ten_dang_nhap = $dang_sua
                ? $nhan_vien_sua['Ten_Dang_Nhap']
                : '';

            $form_ho_ten = $dang_sua
                ? $nhan_vien_sua['Ho_Ten']
                : '';

            $form_email = $dang_sua
                ? $nhan_vien_sua['Email']
                : '';

            $form_dien_thoai = $dang_sua
                ? ($nhan_vien_sua['So_Dien_Thoai'] ?? '')
                : '';

            $form_vai_tro = $dang_sua
                ? $nhan_vien_sua['Vai_Tro']
                : 'NhanVien';

            ?>

            <section class="nv_khoi" id="form_nhan_vien">

                <div class="nv_dau_khoi">

                    <div>

                        <h2>
                            <?= $dang_sua
                                ? 'Cập nhật nhân viên'
                                : 'Thêm nhân viên mới' ?>
                        </h2>

                        <p>
                            <?= $dang_sua
                                ? 'Chỉnh sửa hồ sơ và vai trò nhân viên.'
                                : 'Tạo tài khoản đăng nhập cho nhân viên mới.' ?>
                        </p>

                    </div>

                </div>

                <form method="POST"
                      action="<?= nv_hien_thi($url_quay_lai) ?>">

                    <input type="hidden"
                           name="ma_bao_mat"
                           value="<?= nv_hien_thi(tao_ma_bao_mat()) ?>">

                    <input type="hidden"
                           name="hanh_dong"
                           value="<?= $dang_sua ? 'cap_nhat' : 'them' ?>">

                    <?php if ($dang_sua): ?>

                        <input type="hidden"
                               name="ma_nguoi_dung"
                               value="<?= (int)$nhan_vien_sua['Ma_Nguoi_Dung'] ?>">

                    <?php endif; ?>

                    <div class="nv_form_grid">

                        <div class="nv_nhom_nhap">

                            <label for="ten_dang_nhap">
                                Tên đăng nhập *
                            </label>

                            <input type="text"
                                   id="ten_dang_nhap"
                                   name="ten_dang_nhap"
                                   maxlength="50"
                                   required
                                   autocomplete="off"
                                   value="<?= nv_hien_thi($form_ten_dang_nhap) ?>"
                                   placeholder="Ví dụ: nhanvienkho">

                            <small class="nv_huong_dan">
                                Dùng chữ không dấu, số, dấu chấm,
                                gạch dưới hoặc gạch ngang.
                            </small>

                        </div>

                        <div class="nv_nhom_nhap">

                            <label for="ho_ten">
                                Họ và tên *
                            </label>

                            <input type="text"
                                   id="ho_ten"
                                   name="ho_ten"
                                   maxlength="100"
                                   required
                                   value="<?= nv_hien_thi($form_ho_ten) ?>"
                                   placeholder="Nhập họ và tên nhân viên">

                        </div>

                        <div class="nv_nhom_nhap">

                            <label for="email">
                                Email *
                            </label>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   maxlength="100"
                                   required
                                   value="<?= nv_hien_thi($form_email) ?>"
                                   placeholder="nhanvien@petplanet.test">

                        </div>

                        <div class="nv_nhom_nhap">

                            <label for="so_dien_thoai">
                                Số điện thoại
                            </label>

                            <input type="text"
                                   id="so_dien_thoai"
                                   name="so_dien_thoai"
                                   maxlength="15"
                                   value="<?= nv_hien_thi($form_dien_thoai) ?>"
                                   placeholder="Nhập số điện thoại">

                        </div>

                        <div class="nv_nhom_nhap">

                            <label for="vai_tro">
                                Vai trò *
                            </label>

                            <select id="vai_tro"
                                    name="vai_tro"
                                    required>

                                <?php foreach ($nv_vai_tro as $ma_vai_tro => $ten_vai_tro): ?>

                                    <option value="<?= nv_hien_thi($ma_vai_tro) ?>"
                                        <?= $form_vai_tro === $ma_vai_tro ? 'selected' : '' ?>>

                                        <?= nv_hien_thi($ten_vai_tro) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="nv_nhom_nhap">

                            <label for="mat_khau">

                                <?= $dang_sua
                                    ? 'Mật khẩu mới (không bắt buộc)'
                                    : 'Mật khẩu khởi tạo *' ?>

                            </label>

                            <input type="password"
                                   id="mat_khau"
                                   name="mat_khau"
                                   minlength="6"
                                   <?= $dang_sua ? '' : 'required' ?>
                                   autocomplete="new-password"
                                   placeholder="<?= $dang_sua
                                       ? 'Để trống nếu không đổi mật khẩu'
                                       : 'Nhập mật khẩu tối thiểu 6 ký tự' ?>">

                            <small class="nv_huong_dan">

                                <?= $dang_sua
                                    ? 'Chỉ nhập khi muốn đặt lại mật khẩu. Mật khẩu được mã hóa trước khi lưu.'
                                    : 'Mật khẩu được mã hóa bằng password_hash() trước khi lưu vào database.' ?>

                            </small>

                        </div>

                    </div>

                    <div class="nv_hanh_dong_form">

                        <a href="<?= nv_hien_thi($url_quay_lai) ?>"
                           class="nv_nut_phu">

                            Hủy

                        </a>

                        <button type="submit" class="nv_nut_chinh">

                            <i data-lucide="save"></i>

                            <?= $dang_sua
                                ? 'Lưu thay đổi'
                                : 'Tạo tài khoản' ?>

                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <!-- DANH SACH NHAN VIEN -->

        <section class="nv_khoi">

            <div class="nv_dau_khoi">

                <div>

                    <h2>Danh sách nhân viên</h2>

                    <p>
                        Tài khoản thuộc các vai trò nhân viên trong hệ thống.
                    </p>

                </div>

                <strong>
                    <?= number_format(count($danh_sach_nhan_vien)) ?>
                    tài khoản
                </strong>

            </div>

            <!-- BO LOC -->

            <form method="GET"
                  action="nhan_vien.php"
                  class="nv_bo_loc">

                <div class="nv_nhom_nhap">

                    <label for="tu_khoa">
                        Tìm kiếm
                    </label>

                    <input type="search"
                           id="tu_khoa"
                           name="tu_khoa"
                           value="<?= nv_hien_thi($tu_khoa) ?>"
                           placeholder="Tên, mã, tài khoản hoặc email">

                </div>

                <div class="nv_nhom_nhap">

                    <label for="loc_vai_tro">
                        Vai trò
                    </label>

                    <select id="loc_vai_tro"
                            name="vai_tro">

                        <option value="">
                            Tất cả vai trò
                        </option>

                        <?php foreach ($nv_vai_tro as $ma_vai_tro => $ten_vai_tro): ?>

                            <option value="<?= nv_hien_thi($ma_vai_tro) ?>"
                                <?= $loc_vai_tro === $ma_vai_tro ? 'selected' : '' ?>>

                                <?= nv_hien_thi($ten_vai_tro) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="nv_nhom_nhap">

                    <label for="loc_trang_thai">
                        Trạng thái
                    </label>

                    <select id="loc_trang_thai"
                            name="trang_thai">

                        <option value="">
                            Tất cả trạng thái
                        </option>

                        <option value="1"
                            <?= $loc_trang_thai === '1' ? 'selected' : '' ?>>

                            Đang hoạt động

                        </option>

                        <option value="0"
                            <?= $loc_trang_thai === '0' ? 'selected' : '' ?>>

                            Đã khóa

                        </option>

                    </select>

                </div>

                <button type="submit" class="nv_nut_loc">

                    <i data-lucide="filter"></i>
                    Lọc

                </button>

                <a href="nhan_vien.php" class="nv_nut_dat_lai">

                    <i data-lucide="rotate-ccw"></i>
                    Đặt lại

                </a>

            </form>

            <!-- BANG NHAN VIEN -->

            <div class="nv_bang_wrap">

                <table class="nv_bang">

                    <thead>

                        <tr>
                            <th>Mã NV</th>
                            <th>Thông tin nhân viên</th>
                            <th>Số điện thoại</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($danh_sach_nhan_vien)): ?>

                            <tr>

                                <td colspan="7">

                                    <div class="nv_trong">

                                        <i data-lucide="users-round"></i>

                                        <strong>
                                            Chưa có nhân viên phù hợp
                                        </strong>

                                        Hãy thêm nhân viên hoặc thay đổi
                                        bộ lọc tìm kiếm.

                                    </div>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($danh_sach_nhan_vien as $nv): ?>

                                <?php

                                $ma_vai_tro = $nv['Vai_Tro'];

                                $lop_vai_tro = match ($ma_vai_tro) {

                                    'NhanVienKho' => 'kho',

                                    'ThuNgan' => 'thungan',

                                    'NhanVienHoTro' => 'hotro',

                                    default => 'nhanvien'
                                };

                                $dang_hoat_dong =
                                    (int)$nv['Trang_Thai_Hien_Thi'] === 1;

                                $ngay_tao = !empty($nv['Ngay_Tao'])
                                    ? date('d/m/Y', strtotime($nv['Ngay_Tao']))
                                    : '—';

                                ?>

                                <tr>

                                    <td class="nv_ma">
                                        #<?= (int)$nv['Ma_Nguoi_Dung'] ?>
                                    </td>

                                    <td>

                                        <div class="nv_ten">
                                            <?= nv_hien_thi($nv['Ho_Ten']) ?>
                                        </div>

                                        <span class="nv_tai_khoan">
                                            @<?= nv_hien_thi($nv['Ten_Dang_Nhap']) ?>
                                        </span>

                                        <span class="nv_email">
                                            <?= nv_hien_thi($nv['Email']) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= nv_hien_thi($nv['So_Dien_Thoai'] ?: '—') ?>
                                    </td>

                                    <td>

                                        <span class="nv_nhan <?= $lop_vai_tro ?>">

                                            <?= nv_hien_thi(
                                                $nv_vai_tro[$ma_vai_tro] ?? $ma_vai_tro
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($dang_hoat_dong): ?>

                                            <span class="nv_nhan hoat_dong">
                                                Đang hoạt động
                                            </span>

                                        <?php else: ?>

                                            <span class="nv_nhan bi_khoa">
                                                Đã khóa
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= nv_hien_thi($ngay_tao) ?>
                                    </td>

                                    <td>

                                        <div class="nv_thao_tac">

                                            <!-- SUA -->

                                            <a class="nv_nut_sua"
                                               href="nhan_vien.php?sua=<?= (int)$nv['Ma_Nguoi_Dung'] ?><?= $url_quay_lai !== 'nhan_vien.php' ? '&' . http_build_query($bo_loc) : '' ?>">

                                                <i data-lucide="pencil"></i>
                                                Sửa

                                            </a>

                                            <!-- KHOA / MO KHOA -->

                                            <form method="POST"
                                                  action="<?= nv_hien_thi($url_quay_lai) ?>"
                                                  onsubmit="return confirm('<?= $dang_hoat_dong
                                                      ? 'Bạn có chắc muốn khóa tài khoản này?'
                                                      : 'Bạn có muốn mở khóa tài khoản này?' ?>');">

                                                <input type="hidden"
                                                       name="ma_bao_mat"
                                                       value="<?= nv_hien_thi(tao_ma_bao_mat()) ?>">

                                                <input type="hidden"
                                                       name="ma_nguoi_dung"
                                                       value="<?= (int)$nv['Ma_Nguoi_Dung'] ?>">

                                                <input type="hidden"
                                                       name="hanh_dong"
                                                       value="<?= $dang_hoat_dong
                                                           ? 'khoa'
                                                           : 'mo_khoa' ?>">

                                                <?php if ($dang_hoat_dong): ?>

                                                    <button type="submit"
                                                            class="nv_nut_trang_thai khoa">

                                                        <i data-lucide="lock"></i>
                                                        Khóa

                                                    </button>

                                                <?php else: ?>

                                                    <button type="submit"
                                                            class="nv_nut_trang_thai mo">

                                                        <i data-lucide="unlock"></i>
                                                        Mở khóa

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

            <span>
                © <?= date('Y') ?> PET PLANET
            </span>

            <span>
                Hệ thống quản trị cửa hàng
            </span>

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

    const formNhanVien = document.getElementById('form_nhan_vien');

    if (formNhanVien) {
        formNhanVien.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

});

</script>

</body>
</html>

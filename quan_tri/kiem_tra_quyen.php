
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ==========================================
// 1. KIEM TRA DANG NHAP
// ==========================================

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

if ($ma_nguoi_dung <= 0) {
    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

// ==========================================
// 2. LAY THONG TIN TAI KHOAN
// ==========================================

$stmt = $ket_noi->prepare("
    SELECT *,
        CAST(Trang_Thai AS UNSIGNED) AS Hoat_Dong
    FROM nguoi_dung
    WHERE Ma_Nguoi_Dung = ?
    LIMIT 1
");

$stmt->execute([$ma_nguoi_dung]);

$tai_khoan = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// 3. KIEM TRA TRANG THAI TAI KHOAN
// ==========================================

if (
    !$tai_khoan ||
    (int)$tai_khoan['Hoat_Dong'] !== 1
) {
    unset($_SESSION['nguoi_dung']);

    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

$quan_tri_vien = $tai_khoan;

// ==========================================
// 4. XAC DINH VAI TRO
// ==========================================

$vai_tro = strtolower(
    trim($tai_khoan['Vai_Tro'])
);

if ($vai_tro === 'quantri') {
    $vai_tro = 'admin';
}

$danh_sach_chuc_vu = [
    'admin' => 'Quản trị viên',
    'nhanvienkho' => 'Nhân viên kho',
    'thungan' => 'Thu ngân',
    'nhanvienhotro' => 'Nhân viên hỗ trợ',
    'nhanvien' => 'Nhân viên bán hàng'
];

if (!isset($danh_sach_chuc_vu[$vai_tro])) {

    http_response_code(403);

    exit(
        'Bạn không có quyền truy cập hệ thống quản trị.'
    );
}

$chuc_vu = $danh_sach_chuc_vu[$vai_tro];

$ho_ten = $tai_khoan['Ho_Ten'];

$ma_nhan_vien = (int)$tai_khoan['Ma_Nguoi_Dung'];

// ==========================================
// 5. XAC DINH CHUC VU
// ==========================================

$la_admin = $vai_tro === 'admin';

$la_nhan_vien_kho = $vai_tro === 'nhanvienkho';

$la_thu_ngan = $vai_tro === 'thungan';

$la_nhan_vien_ho_tro = $vai_tro === 'nhanvienhotro';

$la_nhan_vien_ban_hang = $vai_tro === 'nhanvien';

// ==========================================
// 6. PHAN QUYEN NGHIEP VU
// ==========================================

$phan_quyen = [

    // QUAN TRI VIEN

    'admin' => [
        '*'
    ],

    // TRAN HONG ANH - NHAN VIEN KHO

    'nhanvienkho' => [
        'tong_quan',
        'xem_san_pham',
        'xem_ton_kho',
        'kiem_ke',
        'xem_phieu_nhap',
        'lap_phieu_nhap',
        'kiem_nhan_hang',
        'nhap_kho',
        'lich_su_kho',
        'cong_viec_ca_nhan',
        'thong_bao',
        'ho_so'
    ],

    // TRAN DUC AN - THU NGAN

    'thungan' => [
        'tong_quan',
        'xem_thanh_toan',
        'xac_nhan_thanh_toan',
        'lich_su_giao_dich',
        'doi_soat',
        'cong_viec_ca_nhan',
        'thong_bao',
        'ho_so'
    ],

    // TRAN VAN QUYET - NHAN VIEN HO TRO

    'nhanvienhotro' => [
        'tong_quan',
        'xem_khach_hang',
        'ho_tro_khach_hang',
        'gui_tin_nhan',
        'xem_danh_gia',
        'phan_hoi_danh_gia',
        'cong_viec_ca_nhan',
        'thong_bao',
        'ho_so'
    ],

    // NGUYEN NGOC LAM - NHAN VIEN BAN HANG

    'nhanvien' => [
        'tong_quan',
        'xem_san_pham',
        'xem_don_hang',
        'xac_nhan_don_hang',
        'xem_van_chuyen',
        'cap_nhat_van_chuyen',
        'cong_viec_ca_nhan',
        'thong_bao',
        'ho_so'
    ]

];

$quyen_hien_tai = $phan_quyen[$vai_tro] ?? [];

// ==========================================
// 7. HAM KIEM TRA QUYEN
// ==========================================

function co_quyen($quyen) {

    global $quyen_hien_tai;

    return in_array(
        '*',
        $quyen_hien_tai,
        true
    ) || in_array(
        $quyen,
        $quyen_hien_tai,
        true
    );
}

function yeu_cau_quyen($quyen) {

    if (!co_quyen($quyen)) {

        http_response_code(403);

        exit(
            'Bạn không có quyền thực hiện chức năng này.'
        );
    }
}

// ==========================================
// 8. DANH SACH TRANG DUOC TRUY CAP
// ==========================================

$trang_duoc_phep = [

    // TRAN HONG ANH

    'nhanvienkho' => [
        'trang_chu.php',
        'san_pham.php',
        'kho_hang.php',
        'nhap_hang.php',
        'chi_tiet_phieu_nhap.php',
        'xu_ly_nhap_hang.php'
    ],

    // TRAN DUC AN

    'thungan' => [
        'trang_chu.php',
        'thanh_toan.php',
        'chi_tiet_thanh_toan.php'
    ],

    // TRAN VAN QUYET

    'nhanvienhotro' => [
        'trang_chu.php',
        'khach_hang.php',
        'chi_tiet_khach_hang.php',
        'ho_tro.php',
        'danh_gia.php'
    ],

    // NGUYEN NGOC LAM

    'nhanvien' => [
        'trang_chu.php',
        'san_pham.php',
        'don_hang.php',
        'van_chuyen.php'
    ]

];

// ==========================================
// 9. KIEM TRA TRUY CAP TRANG
// ==========================================

$trang_hien_tai = basename(
    $_SERVER['SCRIPT_NAME'] ?? ''
);

if (!$la_admin) {

    $danh_sach_trang =
        $trang_duoc_phep[$vai_tro] ?? [];

    if (!in_array(
        $trang_hien_tai,
        $danh_sach_trang,
        true
    )) {

        http_response_code(403);

        exit(
            'Bạn không có quyền truy cập trang này.'
        );
    }
}

// ==========================================
// 10. BAO VE THAO TAC THAY DOI DU LIEU
// ==========================================

if (!$la_admin) {

    $phuong_thuc =
        $_SERVER['REQUEST_METHOD'] ?? '';

    // Chi mo cac tep xu ly da phan quyen

    $tep_duoc_xu_ly = [

        'nhanvienkho' => [
            'xu_ly_nhap_hang.php'
        ],

        'thungan' => [],

        'nhanvienhotro' => [],

        'nhanvien' => []

    ];

    if (!in_array(
        $phuong_thuc,
        ['GET', 'HEAD'],
        true
    )) {

        if (!in_array(
            $trang_hien_tai,
            $tep_duoc_xu_ly[$vai_tro] ?? [],
            true
        )) {

            http_response_code(403);

            exit(
                'Bạn chưa được cấp quyền thực hiện thao tác này.'
            );
        }
    }

    // Nhan vien chi duoc tra cuu san pham

    if (
        $trang_hien_tai === 'san_pham.php' &&
        (
            isset($_GET['them']) ||
            isset($_GET['sua'])
        )
    ) {

        http_response_code(403);

        exit(
            'Bạn chỉ được phép tra cứu sản phẩm.'
        );
    }
}

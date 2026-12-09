
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

if ($ma_nguoi_dung <= 0) {

    header(
        'Location: /petshop/xu_ly/dang_nhap.php'
    );

    exit;
}

$sql = "SELECT Ma_Nguoi_Dung, Ho_Ten, Email, Vai_Tro
        FROM NGUOI_DUNG
        WHERE Ma_Nguoi_Dung = ?
        AND CAST(Trang_Thai AS UNSIGNED) = 1";

$truy_van = $ket_noi->prepare($sql);

$truy_van->execute([$ma_nguoi_dung]);

$quan_tri_vien = $truy_van->fetch(PDO::FETCH_ASSOC);

$vai_tro = strtolower(
    trim($quan_tri_vien['Vai_Tro'] ?? '')
);


/* =========================================
   PHAN QUYEN THEO VAI TRO
========================================= */

$quyen_theo_vai_tro = [

    // Quản trị viên: toàn quyền
    'admin' => ['*'],
    'quantri' => ['*'],

    // Nhân viên kho
    'nhanvienkho' => [
        'trang_chu.php',
        'san_pham.php',
        'kho_hang.php',
        'nhap_hang.php'
    ],

    // Thu ngân
    'thungan' => [
        'trang_chu.php',
        'don_hang.php',
        'thanh_toan.php',
        'khach_hang.php'
    ],

    // Nhân viên
    'nhanvien' => [
        'trang_chu.php',
        'don_hang.php',
        'san_pham.php'
    ],

    // Nhân viên hỗ trợ
    'nhanvienhotro' => [
        'trang_chu.php',
        'ho_tro.php',
        'khach_hang.php',
        'danh_gia.php'
    ]

];

// Kiểm tra tài khoản và vai trò
if (
    !$quan_tri_vien ||
    !isset($quyen_theo_vai_tro[$vai_tro])
) {

    http_response_code(403);

    exit('Bạn không có quyền truy cập trang quản trị.');
}

// GÁN DANH SÁCH TRANG ĐƯỢC PHÉP
$danh_sach_trang_duoc_phep = $quyen_theo_vai_tro[$vai_tro];

// Kiểm tra quyền truy cập trang hiện tại
$trang_hien_tai = basename(
    parse_url($_SERVER['SCRIPT_NAME'], PHP_URL_PATH)
);

if (
    !in_array('*', $danh_sach_trang_duoc_phep, true) &&
    !in_array($trang_hien_tai, $danh_sach_trang_duoc_phep, true)
) {

    http_response_code(403);

    exit('Bạn không có quyền truy cập chức năng này.');
}

// Lưu thông tin quản trị viên hoặc nhân viên
$_SESSION['quan_tri_vien'] = $quan_tri_vien;


if (
    !$quan_tri_vien ||
    !in_array($vai_tro, [
        'admin',
        'quantri',
        'nhanvienkho',
        'thungan',
        'nhanvien',
        'nhanvienhotro'
    ], true)
) {

    http_response_code(403);

    exit('Bạn không có quyền truy cập trang quản trị.');
}

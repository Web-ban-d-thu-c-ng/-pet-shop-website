
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Kiểm tra phiên đăng nhập
$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

if ($ma_nguoi_dung <= 0) {
    unset($_SESSION['nguoi_dung']);

    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

// Lấy thông tin nhân viên từ database
$stmt = $ket_noi->prepare("
    SELECT *,
        CAST(Trang_Thai AS UNSIGNED) AS Hoat_Dong
    FROM nguoi_dung
    WHERE Ma_Nguoi_Dung = ?
    LIMIT 1
");

$stmt->execute([$ma_nguoi_dung]);

$nhan_vien = $stmt->fetch(PDO::FETCH_ASSOC);

// Kiểm tra tài khoản
if (!$nhan_vien || (int)$nhan_vien['Hoat_Dong'] !== 1) {

    unset($_SESSION['nguoi_dung']);

    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

// Danh sách quyền nhân viên
$vai_tro = strtolower(trim($nhan_vien['Vai_Tro']));

$quyen_nhan_vien = [
    'nhanvienkho',
    'thungan',
    'nhanvienhotro',
    'nhanvien'
];

// Kiểm tra quyền truy cập
if (!in_array($vai_tro, $quyen_nhan_vien, true)) {

    http_response_code(403);
    exit('Bạn không có quyền truy cập trang nhân viên.');
}

// Hiển thị tên chức vụ nhân viên
$danh_sach_chuc_vu = [
    'nhanvienkho' => 'Nhân viên kho',
    'thungan' => 'Thu ngân',
    'nhanvienhotro' => 'Nhân viên hỗ trợ',
    'nhanvien' => 'Nhân viên bán hàng'
];

$chuc_vu = $danh_sach_chuc_vu[$vai_tro] ?? 'Nhân viên';
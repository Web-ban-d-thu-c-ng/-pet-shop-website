
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';

// Kiểm tra phương thức gửi yêu cầu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /petshop/xu_ly/dang_nhap.php");
    exit;
}

// Kiểm tra mã bảo mật
kiem_tra_ma_bao_mat();

// Xóa thông tin phiên đăng nhập
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $thong_tin_cookie = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $thong_tin_cookie['path'],
        $thong_tin_cookie['domain'],
        $thong_tin_cookie['secure'],
        $thong_tin_cookie['httponly']
    );
}

session_destroy();

header("Location: /petshop/xu_ly/dang_nhap.php");
exit;

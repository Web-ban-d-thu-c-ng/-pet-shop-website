
<?php

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


function xu_ly_du_lieu($du_lieu) {

    return htmlspecialchars(
        (string)$du_lieu,
        ENT_QUOTES,
        'UTF-8'
    );

}

function tao_ma_bao_mat() {

    if (empty($_SESSION['ma_bao_mat'])) {

        $_SESSION['ma_bao_mat'] = bin2hex(
            random_bytes(32)
        );

    }

    return $_SESSION['ma_bao_mat'];

}


function kiem_tra_ma_bao_mat() {

    $ma_gui_len = $_POST['ma_bao_mat'] ?? '';

    if (
        !is_string($ma_gui_len) ||
        empty($_SESSION['ma_bao_mat']) ||
        !hash_equals($_SESSION['ma_bao_mat'], $ma_gui_len)
    ) {

        http_response_code(403);

        exit("Yêu cầu không hợp lệ!");

    }

}


function luu_thong_bao($loai, $noi_dung) {

    $_SESSION['thong_bao'][$loai] = $noi_dung;

}

function lay_thong_bao($loai) {

    $noi_dung = $_SESSION['thong_bao'][$loai] ?? null;

    unset($_SESSION['thong_bao'][$loai]);

    return $noi_dung;

}

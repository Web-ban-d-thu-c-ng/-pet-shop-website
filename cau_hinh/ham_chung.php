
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

function tao_ma_bao_mat()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['ma_bao_mat'])) {
        $_SESSION['ma_bao_mat'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['ma_bao_mat'];
}



function kiem_tra_ma_bao_mat($ma_bao_mat = null)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Tu dong lay ma bao mat tu form neu khong truyen tham so

    if ($ma_bao_mat === null) {
        $ma_bao_mat = $_POST['ma_bao_mat'] ?? '';
    }

    // Kiem tra ma bao mat

    return isset($_SESSION['ma_bao_mat'])
        && is_string($_SESSION['ma_bao_mat'])
        && is_string($ma_bao_mat)
        && $ma_bao_mat !== ''
        && hash_equals(
            $_SESSION['ma_bao_mat'],
            $ma_bao_mat
        );
}


function luu_thong_bao($loai, $noi_dung) {

    $_SESSION['thong_bao'][$loai] = $noi_dung;

}

function lay_thong_bao($loai) {

    $noi_dung = $_SESSION['thong_bao'][$loai] ?? null;

    unset($_SESSION['thong_bao'][$loai]);

    return $noi_dung;

}

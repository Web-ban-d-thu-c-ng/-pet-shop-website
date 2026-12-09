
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

if (
    !$quan_tri_vien ||
    !in_array($vai_tro, ['admin', 'quantri'], true)
) {

    http_response_code(403);

    exit('Bạn không có quyền truy cập trang quản trị.');
}

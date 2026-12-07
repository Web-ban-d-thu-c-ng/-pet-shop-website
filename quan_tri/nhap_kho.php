<?php

require_once '../cau_hinh/ket_noi.php';

if($_SERVER['REQUEST_METHOD']=='POST')
{
    $ma_kho = (int)$_POST['ma_kho'];

    $so_luong = (int)$_POST['so_luong'];

    $stmt = $ket_noi->prepare("
    UPDATE KHO

    SET
    so_luong_ton =
    so_luong_ton + ?

    WHERE ma_kho = ?
    ");

    $stmt->execute([
        $so_luong,
        $ma_kho
    ]);

    $stmt = $ket_noi->prepare("
    INSERT INTO GIAO_DICH_KHO
    (
        ma_kho,
        loai_giao_dich,
        so_luong,
        ghi_chu
    )
    VALUES
    (
        ?,
        'NHAP',
        ?,
        'Nhap kho'
    )
    ");

    $stmt->execute([
        $ma_kho,
        $so_luong
    ]);

    header(
    "Location:kho.php"
    );
}
?>
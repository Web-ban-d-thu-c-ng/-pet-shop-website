
<?php

// Lay hoac tao gio hang cho nguoi dung

function lay_ma_gio_hang($ket_noi, $ma_nguoi_dung)
{
    $sql = "INSERT INTO GIO_HANG (Ma_Nguoi_Dung)
            VALUES (?)
            ON DUPLICATE KEY UPDATE
            Ma_Gio_Hang = LAST_INSERT_ID(Ma_Gio_Hang)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([$ma_nguoi_dung]);

    return (int)$ket_noi->lastInsertId();
}


// Them san pham vao gio hang

function them_san_pham_vao_gio(
    $ket_noi,
    $ma_gio_hang,
    $ma_san_pham,
    $so_luong
) {
    if ($ma_san_pham <= 0 || $so_luong <= 0) {
        throw new RuntimeException(
            'Dữ liệu sản phẩm không hợp lệ.'
        );
    }

    // Kiem tra san pham dang duoc ban

    $sql = "SELECT Ma_San_Pham
            FROM SAN_PHAM
            WHERE Ma_San_Pham = ?
            AND Trang_Thai = b'1'";

    $truy_van = $ket_noi->prepare($sql);
    $truy_van->execute([$ma_san_pham]);

    if (!$truy_van->fetch()) {
        throw new RuntimeException(
            'Sản phẩm không tồn tại hoặc đã ngừng bán.'
        );
    }

    // Them moi hoac cong don so luong

    $sql = "INSERT INTO CHI_TIET_GIO_HANG
            (Ma_Gio_Hang, Ma_San_Pham, So_Luong)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
            So_Luong = So_Luong + ?";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_gio_hang,
        $ma_san_pham,
        $so_luong,
        $so_luong
    ]);
}

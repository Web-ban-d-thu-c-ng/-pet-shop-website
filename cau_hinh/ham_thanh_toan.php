
<?php

require_once __DIR__ . '/ham_voucher.php';

// LAY SAN PHAM KHACH HANG DA CHON

function lay_san_pham_thanh_toan(
    $ket_noi,
    $ma_nguoi_dung,
    $danh_sach
) {
    $danh_sach = array_values(array_unique(
        array_filter(array_map('intval', $danh_sach),
            function ($ma) {
                return $ma > 0;
            }
        )
    ));

    if (empty($danh_sach)) {
        return [];
    }

    $tham_so = implode(',', array_fill(
        0, count($danh_sach), '?'
    ));

    $sql = "SELECT
                ct.Ma_Chi_Tiet_Gio_Hang,
                ct.Ma_San_Pham,
                ct.So_Luong,
                sp.Ten_San_Pham,
                sp.Hinh_Anh,
                sp.Gia_Ban,
                (ct.So_Luong * sp.Gia_Ban) AS Thanh_Tien

            FROM CHI_TIET_GIO_HANG ct

            INNER JOIN GIO_HANG gh
                ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang

            INNER JOIN SAN_PHAM sp
                ON ct.Ma_San_Pham = sp.Ma_San_Pham

            WHERE gh.Ma_Nguoi_Dung = ?
            AND CAST(sp.Trang_Thai AS UNSIGNED) = 1
            AND ct.So_Luong > 0
            AND ct.Ma_Chi_Tiet_Gio_Hang
                IN ($tham_so)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute(array_merge(
        [$ma_nguoi_dung],
        $danh_sach
    ));

    return $truy_van->fetchAll(PDO::FETCH_ASSOC);
}


// TINH TONG TIEN VA VOUCHER

function tinh_tien_thanh_toan(
    $san_pham,
    $ma_voucher = ''
) {
    $tam_tinh = 0;

    foreach ($san_pham as $sp) {
        $tam_tinh += $sp['Thanh_Tien'];
    }

    $phi_van_chuyen = empty($san_pham) ? 0 : 30000;

    $ket_qua = kiem_tra_voucher(
        $ma_voucher,
        $tam_tinh,
        $phi_van_chuyen
    );

    $tien_giam = $ket_qua['giam_gia'] ?? 0;

    $giam_van_chuyen =
        $ket_qua['giam_van_chuyen'] ?? 0;

    return [
        'tam_tinh' => $tam_tinh,

        'tien_giam' => $tien_giam,

        'phi_van_chuyen' =>
            $phi_van_chuyen - $giam_van_chuyen,

        'tong_tien' => max(
            0,
            $tam_tinh
            - $tien_giam
            + $phi_van_chuyen
            - $giam_van_chuyen
        )
    ];
}


// DINH DANG TIEN VIET NAM

function dinh_dang_tien_thanh_toan($tien)
{
    return number_format($tien, 0, ',', '.') . 'đ';
}

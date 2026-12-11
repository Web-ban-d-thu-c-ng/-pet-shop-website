
<?php



function danh_sach_voucher()
{
    return [
        'PET10' => [
            'ten' => 'Giảm 10% đơn hàng',
            'loai' => 'phan_tram',
            'gia_tri' => 10,
            'don_toi_thieu' => 200000,
            'giam_toi_da' => 50000
        ],

        'PET50K' => [
            'ten' => 'Giảm trực tiếp 50.000đ',
            'loai' => 'tien_mat',
            'gia_tri' => 50000,
            'don_toi_thieu' => 300000,
            'giam_toi_da' => 50000
        ],

        'FREESHIP' => [
            'ten' => 'Ưu đãi phí vận chuyển',
            'loai' => 'van_chuyen',
            'gia_tri' => 30000,
            'don_toi_thieu' => 250000,
            'giam_toi_da' => 30000
        ],

        'PET20' => [
            'ten' => 'Giảm 20% đơn hàng',
            'loai' => 'phan_tram',
            'gia_tri' => 20,
            'don_toi_thieu' => 500000,
            'giam_toi_da' => 100000
        ]
    ];
}



function kiem_tra_voucher(
    $ma_voucher,
    $tam_tinh,
    $phi_van_chuyen = 0
) {
    $ma_voucher = strtoupper(trim($ma_voucher));

    $tam_tinh = max(0, $tam_tinh);
    $phi_van_chuyen = max(0, $phi_van_chuyen);

    $danh_sach = danh_sach_voucher();

    $ket_qua = [
        'thanh_cong' => false,
        'thong_bao' => '',
        'giam_gia' => 0,
        'giam_van_chuyen' => 0,
        'tong_tien' => $tam_tinh + $phi_van_chuyen
    ];

   

    if (!isset($danh_sach[$ma_voucher])) {
        $ket_qua['thong_bao'] =
            'Mã giảm giá không hợp lệ.';

        return $ket_qua;
    }

    $voucher = $danh_sach[$ma_voucher];


    if ($tam_tinh < $voucher['don_toi_thieu']) {
        $ket_qua['thong_bao'] =
            'Đơn hàng tối thiểu ' .
            number_format(
                $voucher['don_toi_thieu'],
                0, ',', '.'
            ) . 'đ để sử dụng mã này.';

        return $ket_qua;
    }



    if ($voucher['loai'] === 'phan_tram') {

        $tien_giam = floor(
            $tam_tinh * $voucher['gia_tri'] / 100
        );

        $ket_qua['giam_gia'] = min(
            $tien_giam,
            $voucher['giam_toi_da'],
            $tam_tinh
        );
    }

   

    elseif ($voucher['loai'] === 'tien_mat') {

        $ket_qua['giam_gia'] = min(
            $voucher['gia_tri'],
            $voucher['giam_toi_da'],
            $tam_tinh
        );
    }

    elseif ($voucher['loai'] === 'van_chuyen') {

        $ket_qua['giam_van_chuyen'] = min(
            $phi_van_chuyen,
            $voucher['gia_tri'],
            $voucher['giam_toi_da']
        );
    }



    $ket_qua['tong_tien'] = max(
        0,
        $tam_tinh
        + $phi_van_chuyen
        - $ket_qua['giam_gia']
        - $ket_qua['giam_van_chuyen']
    );

    $ket_qua['thanh_cong'] = true;

    $ket_qua['thong_bao'] =
        'Áp dụng mã giảm giá thành công!';

    return $ket_qua;
}

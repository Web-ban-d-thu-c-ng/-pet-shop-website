
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

header('Content-Type: application/json; charset=utf-8');

function phan_hoi_voucher($thanh_cong, $thong_bao, $giam_gia = 0)
{
    echo json_encode([
        'thanh_cong' => $thanh_cong,
        'thong_bao' => $thong_bao,
        'giam_gia' => $giam_gia
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    phan_hoi_voucher(false, 'Yêu cầu không hợp lệ.');
}

if (empty($_SESSION['nguoi_dung']['ma_nguoi_dung'])) {
    phan_hoi_voucher(false, 'Vui lòng đăng nhập.');
}

if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
    phan_hoi_voucher(false, 'Mã bảo mật không hợp lệ.');
}

$ma_voucher = strtoupper(trim(
    (string)($_POST['ma_voucher'] ?? '')
));

$ma_nguoi_dung = (int)
    $_SESSION['nguoi_dung']['ma_nguoi_dung'];

$danh_sach = $_POST['danh_sach'] ?? [];

if (!is_array($danh_sach) || empty($danh_sach)) {
    phan_hoi_voucher(false, 'Vui lòng chọn sản phẩm.');
}

$danh_sach = array_unique(array_filter(
    array_map('intval', $danh_sach),
    function ($ma) {
        return $ma > 0;
    }
));

if (empty($danh_sach)) {
    phan_hoi_voucher(false, 'Sản phẩm không hợp lệ.');
}

try {

    // Tinh tien tu co so du lieu

    $tham_so = implode(',', array_fill(
        0, count($danh_sach), '?'
    ));

    $sql = "SELECT SUM(ct.So_Luong * sp.Gia_Ban)
            FROM CHI_TIET_GIO_HANG ct
            INNER JOIN GIO_HANG gh
                ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
            INNER JOIN SAN_PHAM sp
                ON ct.Ma_San_Pham = sp.Ma_San_Pham
            WHERE gh.Ma_Nguoi_Dung = ?
            AND sp.Trang_Thai = b'1'
            AND ct.Ma_Chi_Tiet_Gio_Hang IN ($tham_so)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute(array_merge(
        [$ma_nguoi_dung],
        array_values($danh_sach)
    ));

    $tam_tinh = (float)$truy_van->fetchColumn();

    $giam_gia = 0;

    // KIEM TRA MA GIAM GIA

    switch ($ma_voucher) {

        case 'PET10':

            if ($tam_tinh < 200000) {
                phan_hoi_voucher(
                    false,
                    'Đơn hàng tối thiểu 200.000đ.'
                );
            }

            $giam_gia = min(
                floor($tam_tinh * 0.10),
                50000
            );

            break;

        case 'PET50K':

            if ($tam_tinh < 300000) {
                phan_hoi_voucher(
                    false,
                    'Đơn hàng tối thiểu 300.000đ.'
                );
            }

            $giam_gia = 50000;

            break;

        case 'PET20':

            if ($tam_tinh < 500000) {
                phan_hoi_voucher(
                    false,
                    'Đơn hàng tối thiểu 500.000đ.'
                );
            }

            $giam_gia = min(
                floor($tam_tinh * 0.20),
                100000
            );

            break;

        default:

            phan_hoi_voucher(
                false,
                'Mã giảm giá không hợp lệ.'
            );
    }

    phan_hoi_voucher(
        true,
        'Áp dụng mã giảm giá thành công!',
        $giam_gia
    );

} catch (Throwable $loi) {

    error_log($loi->getMessage());

    phan_hoi_voucher(
        false,
        'Không thể áp dụng mã giảm giá.'
    );
}

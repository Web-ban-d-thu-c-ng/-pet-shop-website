
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

header('Content-Type: application/json; charset=utf-8');

function phan_hoi($thanh_cong, $thong_bao)
{
    echo json_encode([
        'thanh_cong' => $thanh_cong,
        'thong_bao' => $thong_bao
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    phan_hoi(false, 'Yêu cầu không hợp lệ.');
}

if (empty($_SESSION['nguoi_dung']['ma_nguoi_dung'])) {
    phan_hoi(false, 'Vui lòng đăng nhập.');
}

if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
    phan_hoi(false, 'Mã bảo mật không hợp lệ.');
}

$ma_nguoi_dung = (int)
    $_SESSION['nguoi_dung']['ma_nguoi_dung'];

$hanh_dong = $_POST['hanh_dong'] ?? '';

try {

    // CAP NHAT SO LUONG

    if ($hanh_dong === 'cap_nhat') {

        $ma = filter_var(
            $_POST['ma'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $so_luong = filter_var(
            $_POST['so_luong'] ?? 0,
            FILTER_VALIDATE_INT
        );

        if (!$ma || $ma < 1 ||
            !$so_luong || $so_luong < 1 ||
            $so_luong > 999) {
            phan_hoi(false, 'Số lượng không hợp lệ.');
        }

        $sql = "UPDATE CHI_TIET_GIO_HANG ct
                INNER JOIN GIO_HANG gh
                ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                SET ct.So_Luong = ?
                WHERE ct.Ma_Chi_Tiet_Gio_Hang = ?
                AND gh.Ma_Nguoi_Dung = ?";

        $truy_van = $ket_noi->prepare($sql);

        $truy_van->execute([
            $so_luong,
            $ma,
            $ma_nguoi_dung
        ]);

        phan_hoi(true, 'Đã cập nhật số lượng.');
    }

    // XOA MOT HOAC NHIEU SAN PHAM

    if ($hanh_dong === 'xoa') {

        $danh_sach = $_POST['danh_sach'] ?? [];

        if (!is_array($danh_sach) || empty($danh_sach)) {
            phan_hoi(false, 'Chưa chọn sản phẩm.');
        }

        $ket_noi->beginTransaction();

        $sql = "DELETE ct
                FROM CHI_TIET_GIO_HANG ct
                INNER JOIN GIO_HANG gh
                ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                WHERE ct.Ma_Chi_Tiet_Gio_Hang = ?
                AND gh.Ma_Nguoi_Dung = ?";

        $truy_van = $ket_noi->prepare($sql);

        foreach ($danh_sach as $ma) {

            $ma = filter_var($ma, FILTER_VALIDATE_INT);

            if (!$ma || $ma < 1) {
                throw new RuntimeException('Mã không hợp lệ.');
            }

            $truy_van->execute([
                $ma,
                $ma_nguoi_dung
            ]);
        }

        $ket_noi->commit();

        phan_hoi(true, 'Đã xóa sản phẩm.');
    }

    phan_hoi(false, 'Chức năng không hợp lệ.');

} catch (Throwable $loi) {

    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($loi->getMessage());

    phan_hoi(false, 'Không thể xử lý giỏ hàng.');
}


<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
require_once __DIR__ . '/../cau_hinh/ham_gio_hang.php';

// Kiem tra dang nhap

if (empty($_SESSION['nguoi_dung']['ma_nguoi_dung'])) {
    header('Location: /petshop/xu_ly/dang_nhap.php');
    exit;
}

// Kiem tra phuong thuc gui du lieu

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Yêu cầu không hợp lệ.');
}

// Kiem tra ma bao mat

$ma_bao_mat = $_POST['ma_bao_mat'] ?? '';

if (!is_string($ma_bao_mat)
    || !kiem_tra_ma_bao_mat($ma_bao_mat)) {
    http_response_code(403);
    exit('Mã bảo mật không hợp lệ.');
}

// Lay thong tin nguoi dung

$ma_nguoi_dung = (int)
    $_SESSION['nguoi_dung']['ma_nguoi_dung'];

$hanh_dong = $_POST['hanh_dong'] ?? '';

try {

    $ket_noi->beginTransaction();

    $ma_gio_hang = lay_ma_gio_hang(
        $ket_noi,
        $ma_nguoi_dung
    );

    // Them mot san pham

    if ($hanh_dong === 'them') {

        $ma_san_pham = filter_var(
            $_POST['ma_san_pham'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $so_luong = filter_var(
            $_POST['so_luong'] ?? 1,
            FILTER_VALIDATE_INT
        );

        them_san_pham_vao_gio(
            $ket_noi,
            $ma_gio_hang,
            $ma_san_pham,
            $so_luong
        );
    }

    // Them nhieu san pham cung luc

    elseif ($hanh_dong === 'them_nhieu') {

        $danh_sach = $_POST['danh_sach_san_pham'] ?? [];

        if (!is_array($danh_sach) || empty($danh_sach)) {
            throw new RuntimeException(
                'Vui lòng chọn sản phẩm.'
            );
        }

        foreach ($danh_sach as $ma) {

            $ma = filter_var(
                $ma,
                FILTER_VALIDATE_INT
            );

            if (!$ma || $ma <= 0) {
                throw new RuntimeException(
                    'Mã sản phẩm không hợp lệ.'
                );
            }

            them_san_pham_vao_gio(
                $ket_noi,
                $ma_gio_hang,
                $ma,
                1
            );
        }
    }

    else {
        throw new RuntimeException(
            'Hành động không hợp lệ.'
        );
    }

    $ket_noi->commit();

    $_SESSION['thong_bao_gio_hang'] =
        'Thêm sản phẩm vào giỏ hàng thành công!';

} catch (Throwable $loi) {

    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($loi->getMessage());

    $_SESSION['thong_bao_gio_hang'] =
        'Không thể thêm sản phẩm vào giỏ hàng.';
}

header('Location: /petshop/giao_dien_chinh/gio_hang.php');

exit;

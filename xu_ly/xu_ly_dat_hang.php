
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';
require_once __DIR__ . '/../cau_hinh/ham_thanh_toan.php';

// KIEM TRA DANG NHAP

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

if ($ma_nguoi_dung <= 0) {
    header('Location: dang_nhap.php');
    exit;
}

// KIEM TRA BAO MAT

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../giao_dien_chinh/gio_hang.php');
    exit;
}

if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
    exit('Mã bảo mật không hợp lệ.');
}

// LAY THONG TIN NHAN HANG

$ten_nguoi_nhan = trim($_POST['ten_nguoi_nhan'] ?? '');
$so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');
$tinh_thanh_pho = trim($_POST['tinh_thanh_pho'] ?? '');
$phuong_xa = trim($_POST['phuong_xa'] ?? '');
$dia_chi = trim($_POST['dia_chi_chi_tiet'] ?? '');
$ghi_chu = trim($_POST['ghi_chu'] ?? '');
$phuong_thuc = $_POST['phuong_thuc'] ?? 'COD';

if (
    empty($ten_nguoi_nhan) ||
    !preg_match('/^[0-9]{10}$/', $so_dien_thoai) ||
    empty($tinh_thanh_pho) ||
    empty($phuong_xa) ||
    empty($dia_chi)
) {
    exit('Thông tin nhận hàng chưa hợp lệ.');
}

if (!in_array($phuong_thuc, ['COD', 'ChuyenKhoan'], true)) {
    exit('Phương thức thanh toán không hợp lệ.');
}

// LAY SAN PHAM DA CHON

$du_lieu = $_SESSION['thanh_toan'] ?? [];

if ((int)($du_lieu['ma_nguoi_dung'] ?? 0)
    !== $ma_nguoi_dung) {
    exit('Phiên đặt hàng không hợp lệ.');
}

$danh_sach = $du_lieu['danh_sach'] ?? [];
$ma_voucher = $du_lieu['ma_voucher'] ?? '';

try {

    $ket_noi->beginTransaction();

    // KHOA GIO HANG TRONG LUC DAT HANG

    $sql = "SELECT Ma_Gio_Hang
            FROM GIO_HANG
            WHERE Ma_Nguoi_Dung = ?
            FOR UPDATE";

    $truy_van = $ket_noi->prepare($sql);
    $truy_van->execute([$ma_nguoi_dung]);

    $ma_gio_hang = $truy_van->fetchColumn();

    if (!$ma_gio_hang) {
        throw new Exception('Không tìm thấy giỏ hàng.');
    }

    $san_pham = lay_san_pham_thanh_toan(
        $ket_noi,
        $ma_nguoi_dung,
        $danh_sach
    );

    if (empty($san_pham)) {
        throw new Exception('Không có sản phẩm để đặt hàng.');
    }

    // TINH LAI TIEN TU DATABASE

    $tien = tinh_tien_thanh_toan(
        $san_pham,
        $ma_voucher
    );

    if ($tien['tong_tien'] <= 0) {
        throw new Exception('Tổng tiền không hợp lệ.');
    }

    // LUU DIA CHI NHAN HANG

    $sql = "INSERT INTO DIA_CHI (
                Ma_Nguoi_Dung,
                Ten_Nguoi_Nhan,
                So_Dien_Thoai,
                Tinh_Thanh_Pho,
                Phuong_Xa,
                Dia_Chi_Chi_Tiet
            ) VALUES (?, ?, ?, ?, ?, ?)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_nguoi_dung,
        $ten_nguoi_nhan,
        $so_dien_thoai,
        $tinh_thanh_pho,
        $phuong_xa,
        $dia_chi
    ]);

    $ma_dia_chi = $ket_noi->lastInsertId();

    // XAC DINH TRANG THAI DON HANG

    $trang_thai = $phuong_thuc === 'COD'
        ? 'ChoXacNhan'
        : 'ChoThanhToan';

    // LUU DON HANG

    $sql = "INSERT INTO DON_HANG (
                Ma_Nguoi_Dung,
                Ma_Dia_Chi,
                Tam_Tinh,
                Ma_Voucher,
                Tien_Giam,
                Phi_Van_Chuyen,
                Tong_Tien,
                Ghi_Chu,
                Trang_Thai
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_nguoi_dung,
        $ma_dia_chi,
        $tien['tam_tinh'],
        $ma_voucher ?: null,
        $tien['tien_giam'],
        $tien['phi_van_chuyen'],
        $tien['tong_tien'],
        $ghi_chu,
        $trang_thai
    ]);

    $ma_don_hang = $ket_noi->lastInsertId();

    // LUU CHI TIET DON HANG

    $sql = "INSERT INTO CHI_TIET_DON_HANG (
                Ma_Don_Hang,
                Ma_San_Pham,
                So_Luong,
                Don_Gia
            ) VALUES (?, ?, ?, ?)";

    $truy_van = $ket_noi->prepare($sql);

    foreach ($san_pham as $sp) {

        $truy_van->execute([
            $ma_don_hang,
            $sp['Ma_San_Pham'],
            $sp['So_Luong'],
            $sp['Gia_Ban']
        ]);
    }

    // LUU THONG TIN THANH TOAN

    $noi_dung_chuyen_khoan = 'PET' . $ma_don_hang;

    $sql = "INSERT INTO THANH_TOAN (
                Ma_Don_Hang,
                Phuong_Thuc,
                So_Tien,
                Noi_Dung_Chuyen_Khoan,
                Trang_Thai
            ) VALUES (?, ?, ?, ?, ?)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_don_hang,
        $phuong_thuc,
        $tien['tong_tien'],
        $phuong_thuc === 'ChuyenKhoan'
            ? $noi_dung_chuyen_khoan : null,
        'ChoThanhToan'
    ]);

    // TAO THONG TIN VAN CHUYEN

    $sql = "INSERT INTO VAN_CHUYEN (
                Ma_Don_Hang,
                Trang_Thai
            ) VALUES (?, ?)";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_don_hang,
        'ChoXuLy'
    ]);

    // XOA CAC SAN PHAM DA DAT KHOI GIO HANG

    $sql = "DELETE FROM CHI_TIET_GIO_HANG
            WHERE Ma_Chi_Tiet_Gio_Hang = ?
            AND Ma_Gio_Hang = ?";

    $truy_van = $ket_noi->prepare($sql);

    foreach ($san_pham as $sp) {

        $truy_van->execute([
            $sp['Ma_Chi_Tiet_Gio_Hang'],
            $ma_gio_hang
        ]);
    }

    $ket_noi->commit();

    unset($_SESSION['thanh_toan']);

    $_SESSION['ma_don_hang_moi'] = $ma_don_hang;

    

// CHUYEN DEN GIAO DIEN THANH TOAN

if ($phuong_thuc === 'ChuyenKhoan') {

    header(
        'Location: ../giao_dien_chinh/thanh_toan_qr.php?ma_don_hang='
        . $ma_don_hang,
        true,
        303
    );

    exit;

} else {

    header(
        'Location: ../giao_dien_chinh/hoan_tat_don_hang.php?ma_don_hang='
        . $ma_don_hang,
        true,
        303
    );

    exit;
}


    echo '<h2>Đã tạo đơn hàng thành công!</h2>';

    echo '<p>Mã đơn hàng: PET'
        . (int)$ma_don_hang . '</p>';

    echo '<p>Tổng tiền: '
        . dinh_dang_tien_thanh_toan($tien['tong_tien'])
        . '</p>';

    if ($phuong_thuc === 'ChuyenKhoan') {

        echo '<p>Trạng thái: Chờ thanh toán ngân hàng</p>';

    } else {

        echo '<p>Trạng thái: Chờ xác nhận đơn hàng COD</p>';
    }

    echo '<a href="../giao_dien_chinh/trang_chu.php">
            Quay lại trang chủ
          </a>';

} catch (Throwable $loi) {

    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($loi->getMessage());

    echo 'Không thể tạo đơn hàng. Vui lòng kiểm tra lại.';

}

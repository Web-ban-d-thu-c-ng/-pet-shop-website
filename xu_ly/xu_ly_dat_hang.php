<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);
$trang_dat_hang = '/petshop/giao_dien_chinh/dat_hang.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $trang_dat_hang);
    exit;
}
if ($ma_nguoi_dung <= 0) {
    header('Location: /petshop/giao_dien_chinh/dang_nhap.php');
    exit;
}
kiem_tra_ma_bao_mat();

$ho_ten = trim((string)($_POST['ho_ten'] ?? ''));
$so_dien_thoai = trim((string)($_POST['so_dien_thoai'] ?? ''));
$dia_chi = trim((string)($_POST['dia_chi'] ?? ''));
$ghi_chu = trim((string)($_POST['ghi_chu'] ?? ''));
$phi_van_chuyen = 30000.00;

if ($ho_ten === '' || mb_strlen($ho_ten) > 100) {
    luu_thong_bao('loi', 'Vui lòng nhập họ tên người nhận hợp lệ.');
    header('Location: ' . $trang_dat_hang);
    exit;
}
if (!preg_match('/^[0-9+().\s-]{9,15}$/', $so_dien_thoai)) {
    luu_thong_bao('loi', 'Số điện thoại không hợp lệ.');
    header('Location: ' . $trang_dat_hang);
    exit;
}
if ($dia_chi === '' || mb_strlen($dia_chi) > 500) {
    luu_thong_bao('loi', 'Vui lòng nhập địa chỉ giao hàng (tối đa 500 ký tự).');
    header('Location: ' . $trang_dat_hang);
    exit;
}
if (mb_strlen($ghi_chu) > 1000) {
    luu_thong_bao('loi', 'Ghi chú không được vượt quá 1.000 ký tự.');
    header('Location: ' . $trang_dat_hang);
    exit;
}

try {
    $ket_noi->beginTransaction();

    $stmt = $ket_noi->prepare("SELECT Ma_Gio_Hang FROM gio_hang WHERE Ma_Nguoi_Dung = :id LIMIT 1 FOR UPDATE");
    $stmt->execute([':id' => $ma_nguoi_dung]);
    $gio = $stmt->fetch();
    if (!$gio) {
        throw new RuntimeException('Giỏ hàng đang trống.');
    }

    $stmt = $ket_noi->prepare(
        "SELECT ct.Ma_San_Pham, ct.So_Luong, sp.Ten_San_Pham, sp.Gia_Ban, sp.Hinh_Anh,
                CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai
         FROM chi_tiet_gio_hang ct
         INNER JOIN san_pham sp ON sp.Ma_San_Pham = ct.Ma_San_Pham
         WHERE ct.Ma_Gio_Hang = :ma_gio_hang
         FOR UPDATE"
    );
    $stmt->execute([':ma_gio_hang' => (int)$gio['Ma_Gio_Hang']]);
    $san_pham_trong_gio = $stmt->fetchAll();

    if (!$san_pham_trong_gio) {
        throw new RuntimeException('Giỏ hàng đang trống.');
    }

    $tong_tien_hang = 0.0;
    foreach ($san_pham_trong_gio as $sp) {
        if ((int)$sp['Trang_Thai'] !== 1) {
            throw new RuntimeException('Có sản phẩm đã ngừng kinh doanh. Vui lòng kiểm tra lại giỏ hàng.');
        }
        $tong_tien_hang += (float)$sp['Gia_Ban'] * (int)$sp['So_Luong'];
    }
    $tong_thanh_toan = $tong_tien_hang + $phi_van_chuyen;

    $stmt = $ket_noi->prepare(
        "INSERT INTO don_hang
         (Ma_Nguoi_Dung, Ho_Ten_Nhan, So_Dien_Thoai_Nhan, Dia_Chi_Giao_Hang, Ghi_Chu,
          Tong_Tien_Hang, Phi_Van_Chuyen, Tong_Thanh_Toan, Trang_Thai)
         VALUES
         (:nguoi_dung, :ho_ten, :dien_thoai, :dia_chi, :ghi_chu,
          :tien_hang, :phi_ship, :tong_tien, 'Cho_xac_nhan')"
    );
    $stmt->execute([
        ':nguoi_dung' => $ma_nguoi_dung,
        ':ho_ten' => $ho_ten,
        ':dien_thoai' => $so_dien_thoai,
        ':dia_chi' => $dia_chi,
        ':ghi_chu' => $ghi_chu !== '' ? $ghi_chu : null,
        ':tien_hang' => $tong_tien_hang,
        ':phi_ship' => $phi_van_chuyen,
        ':tong_tien' => $tong_thanh_toan
    ]);
    $ma_don_hang = (int)$ket_noi->lastInsertId();

    $stmt_chi_tiet = $ket_noi->prepare(
        "INSERT INTO chi_tiet_don_hang
         (Ma_Don_Hang, Ma_San_Pham, Ten_San_Pham, Hinh_Anh, Don_Gia, So_Luong, Thanh_Tien)
         VALUES (:don_hang, :san_pham, :ten, :anh, :gia, :so_luong, :thanh_tien)"
    );
    foreach ($san_pham_trong_gio as $sp) {
        $gia = (float)$sp['Gia_Ban'];
        $so_luong = (int)$sp['So_Luong'];
        $stmt_chi_tiet->execute([
            ':don_hang' => $ma_don_hang,
            ':san_pham' => (int)$sp['Ma_San_Pham'],
            ':ten' => $sp['Ten_San_Pham'],
            ':anh' => $sp['Hinh_Anh'],
            ':gia' => $gia,
            ':so_luong' => $so_luong,
            ':thanh_tien' => $gia * $so_luong
        ]);
    }

    $stmt = $ket_noi->prepare(
        "INSERT INTO van_chuyen (Ma_Don_Hang, Phi_Van_Chuyen, Trang_Thai_Van_Chuyen)
         VALUES (:don_hang, :phi_ship, 'Cho_xac_nhan')"
    );
    $stmt->execute([
        ':don_hang' => $ma_don_hang,
        ':phi_ship' => $phi_van_chuyen
    ]);

    // Xóa chi tiết giỏ hàng sau khi đã lưu đơn hàng thành công
    $stmt = $ket_noi->prepare("DELETE FROM chi_tiet_gio_hang WHERE Ma_Gio_Hang = :id");
    $stmt->execute([':id' => (int)$gio['Ma_Gio_Hang']]);

    $ket_noi->commit();

    header('Location: /petshop/giao_dien_chinh/chi_tiet_don_hang.php?ma_don_hang=' . $ma_don_hang . '&dat_hang=thanh_cong');
    exit;

} catch (Throwable $e) {
    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }
    error_log($e->getMessage());
    luu_thong_bao('loi', $e instanceof RuntimeException ? $e->getMessage() : 'Không thể tạo đơn hàng. Vui lòng thử lại.');
    header('Location: ' . $trang_dat_hang);
    exit;
}

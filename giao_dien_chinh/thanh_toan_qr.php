
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

$ma_don_hang = (int)($_GET['ma_don_hang'] ?? 0);

if ($ma_nguoi_dung <= 0) {
    header('Location: ../xu_ly/dang_nhap.php');
    exit;
}

$sql = "SELECT dh.Ma_Don_Hang,
               tt.So_Tien,
               tt.Noi_Dung_Chuyen_Khoan,
               tt.Trang_Thai
        FROM DON_HANG dh
        INNER JOIN THANH_TOAN tt
            ON dh.Ma_Don_Hang = tt.Ma_Don_Hang
        WHERE dh.Ma_Don_Hang = ?
        AND dh.Ma_Nguoi_Dung = ?
        AND tt.Phuong_Thuc = 'ChuyenKhoan'";

$truy_van = $ket_noi->prepare($sql);
$truy_van->execute([
    $ma_don_hang,
    $ma_nguoi_dung
]);

$don_hang = $truy_van->fetch(PDO::FETCH_ASSOC);

if (!$don_hang) {
    exit('Không tìm thấy đơn hàng.');
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Thanh toán - PET PLANET</title>

    <link rel="stylesheet"
          href="../css/thanh_toan_qr.css?v=1">
</head>

<body>

<header class="dau_trang_qr">
    <h1>🐾 PET PLANET</h1>
    <p>SECURE PAYMENT</p>
</header>

<main class="khung_thanh_toan"
      id="khung_thanh_toan"
      data-ma-don-hang="<?= $ma_don_hang ?>">

    <span class="nhan_trang_thai">
        Thanh toán chuyển khoản
    </span>

    <h2>Thanh toán đơn hàng</h2>

    <p>Số tiền cần thanh toán</p>

    <div class="so_tien">
        <?= number_format(
            $don_hang['So_Tien'], 0, ',', '.'
        ) ?>đ
    </div>
<div class="khung_ma_qr">
    <img src="../img/MAQR.JPG"
         alt="Mã QR thanh toán PET PLANET"
         class="anh_qr_mb">
</div>

<div class="thong_tin_giao_dich">

        <div>
            <span>Mã đơn hàng</span>
            <strong>PET<?= $ma_don_hang ?></strong>
        </div>

        <div>
            <span>Ngân hàng</span>
            <strong>VIETINBANK</strong>
        </div>

        <div>
            <span>Chủ tài khoản</span>
            <strong>NGUYEN THU HIEN</strong>
        </div>

        <div>
            <span>Nội dung chuyển khoản</span>
            <strong>
                <?= htmlspecialchars(
                    $don_hang['Noi_Dung_Chuyen_Khoan'] ?? ''
                ) ?>
            </strong>
        </div>

    </div>

    <p id="trang_thai_thanh_toan">
        Đang chờ xác nhận giao dịch...
    </p>

    <a href="trang_chu.php" class="nut_quay_lai">
        Quay lại trang chủ
    </a>

</main>

<script src="../js/thanh_toan_qr.js?v=1"></script>

</body>
</html>

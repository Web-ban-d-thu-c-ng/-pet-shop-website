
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
               dh.Tong_Tien,
               dh.Trang_Thai AS Trang_Thai_Don_Hang,
               tt.Phuong_Thuc,
               tt.Trang_Thai AS Trang_Thai_Thanh_Toan
        FROM DON_HANG dh
        INNER JOIN THANH_TOAN tt
            ON dh.Ma_Don_Hang = tt.Ma_Don_Hang
        WHERE dh.Ma_Don_Hang = ?
        AND dh.Ma_Nguoi_Dung = ?";

$truy_van = $ket_noi->prepare($sql);

$truy_van->execute([
    $ma_don_hang,
    $ma_nguoi_dung
]);

$don_hang = $truy_van->fetch(PDO::FETCH_ASSOC);

if (!$don_hang) {
    exit('Không tìm thấy đơn hàng.');
}

$la_cod = $don_hang['Phuong_Thuc'] === 'COD';

$da_thanh_toan =
    $don_hang['Trang_Thai_Thanh_Toan'] === 'DaThanhToan';

if (!$la_cod && !$da_thanh_toan) {
    header(
        'Location: thanh_toan_qr.php?ma_don_hang='
        . $ma_don_hang
    );
    exit;
}

$trang_thai = [
    'ChoXacNhan' => 'Chờ xác nhận đơn hàng',
    'ChoThanhToan' => 'Chờ thanh toán',
    'DaXacNhan' => 'Đã xác nhận',
    'DangGiao' => 'Đang giao hàng',
    'HoanTat' => 'Đã hoàn tất',
    'DaHuy' => 'Đã hủy'
];

$trang_thai_hien_thi =
    $trang_thai[$don_hang['Trang_Thai_Don_Hang']]
    ?? 'Đang xử lý';

$da_huy =
    $don_hang['Trang_Thai_Don_Hang'] === 'DaHuy';
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Hoàn tất đơn hàng - PET PLANET</title>

    <link rel="stylesheet"
          href="../css/hoan_tat_don_hang.css?v=1">

</head>

<body>

<header class="dau_trang">

    <a href="trang_chu.php" class="logo">
        🐾 PET <span>PLANET</span>
    </a>

    <span class="nhan_bao_mat">
        ORDER COMPLETE
    </span>

</header>

<main class="noi_dung">

    <div class="tien_trinh">

        <span>01. Giỏ hàng</span>

        <i></i>

        <span>02. Thanh toán</span>

        <i></i>

        <span class="hien_tai">03. Hoàn tất</span>

    </div>

    <section class="the_hoan_tat">

        <div class="bieu_tuong">
            <?= $da_huy ? '×' : '✓' ?>
        </div>

        <span class="thuong_hieu">
            THE PET PLANET EXPERIENCE
        </span>

        <h1>
            <?= $da_huy
                ? 'Đơn hàng đã hủy'
                : ($la_cod
                    ? 'Đặt hàng thành công!'
                    : 'Thanh toán thành công!') ?>
        </h1>

        <p class="loi_cam_on">
            Cảm ơn bạn đã lựa chọn PET PLANET.
        </p>

        <span class="nhan_trang_thai">
            <?= htmlspecialchars($trang_thai_hien_thi) ?>
        </span>

        <div class="thong_tin_don_hang">

            <div class="dong_thong_tin">

                <span>Mã đơn hàng</span>

                <strong>
                    PET<?= $ma_don_hang ?>
                </strong>

            </div>

            <div class="dong_thong_tin">

                <span>Phương thức thanh toán</span>

                <strong>
                    <?= $la_cod
                        ? 'Thanh toán khi nhận hàng'
                        : 'Chuyển khoản ngân hàng' ?>
                </strong>

            </div>

            <div class="dong_thong_tin">

                <span>Trạng thái thanh toán</span>

                <strong>
                    <?= $da_thanh_toan
                        ? 'Đã thanh toán'
                        : 'Chưa thanh toán' ?>
                </strong>

            </div>

            <div class="dong_thong_tin tong_tien">

                <span>Tổng tiền đơn hàng</span>

                <strong>
                    <?= number_format(
                        $don_hang['Tong_Tien'],
                        0, ',', '.'
                    ) ?>đ
                </strong>

            </div>

        </div>

        <?php if (!$da_huy): ?>

        <div class="thong_bao">

            <div class="bieu_tuong_xe">🚚</div>

            <div>

                <h3>Thông tin đơn hàng</h3>

                <p>
                    Đơn hàng đã được lưu vào hệ thống.
                    Bạn có thể theo dõi trạng thái
                    xử lý đơn hàng.
                </p>

            </div>

        </div>

        <?php endif; ?>

        <a href="san_pham.php"
           class="nut_mua_sam">

            Tiếp tục mua sắm →

        </a>

        <a href="trang_chu.php"
           class="nut_trang_chu">

            Quay lại trang chủ

        </a>

    </section>

</main>

<footer class="chan_trang">

    <h2>🐾 PET PLANET</h2>

    <p>Đồng hành cùng thú cưng mỗi ngày.</p>

    <p>© <?= date('Y') ?> PET PLANET</p>

</footer>

</body>
</html>

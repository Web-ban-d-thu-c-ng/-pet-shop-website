
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// ========================================
// KIỂM TRA ĐĂNG NHẬP
// ========================================

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

if ($ma_nguoi_dung <= 0) {
    header('Location: /petshop/giao_dien_chinh/dang_nhap.php');
    exit;
}

// ========================================
// LẤY MÃ ĐƠN HÀNG
// ========================================

$ma_don_hang = filter_var(
    $_GET['ma_don_hang'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$ma_don_hang || $ma_don_hang <= 0) {
    http_response_code(400);
    exit('Mã đơn hàng không hợp lệ.');
}

// ========================================
// LẤY THÔNG TIN ĐƠN HÀNG
// ========================================

$stmt = $ket_noi->prepare(
    "SELECT
        dh.*,
        vc.Don_Vi_Van_Chuyen,
        vc.Ma_Van_Don,
        vc.Trang_Thai_Van_Chuyen,
        vc.Ngay_Gui,
        vc.Ngay_Giao_Du_Kien,
        vc.Ngay_Giao_Thanh_Cong,
        vc.Ghi_Chu AS Ghi_Chu_Van_Chuyen
    FROM don_hang dh
    LEFT JOIN van_chuyen vc
        ON vc.Ma_Don_Hang = dh.Ma_Don_Hang
    WHERE dh.Ma_Don_Hang = :don_hang
      AND dh.Ma_Nguoi_Dung = :nguoi_dung
    LIMIT 1"
);

$stmt->execute([
    ':don_hang' => $ma_don_hang,
    ':nguoi_dung' => $ma_nguoi_dung
]);

$dh = $stmt->fetch();

if (!$dh) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng.');
}

// ========================================
// LẤY CHI TIẾT SẢN PHẨM VÀ ĐÁNH GIÁ
// ========================================

$stmt = $ket_noi->prepare(
    "SELECT
        ct.*,
        dg.Ma_Danh_Gia
    FROM chi_tiet_don_hang ct
    LEFT JOIN danh_gia dg
        ON dg.Ma_Don_Hang = ct.Ma_Don_Hang
       AND dg.Ma_San_Pham = ct.Ma_San_Pham
       AND dg.Ma_Nguoi_Dung = :nguoi_dung
    WHERE ct.Ma_Don_Hang = :don_hang
    ORDER BY ct.Ma_Chi_Tiet_Don_Hang"
);

$stmt->execute([
    ':nguoi_dung' => $ma_nguoi_dung,
    ':don_hang' => $ma_don_hang
]);

$chi_tiet = $stmt->fetchAll();

// ========================================
// TRẠNG THÁI ĐƠN HÀNG
// ========================================

$trang_thai = $dh['Trang_Thai_Van_Chuyen']
    ?: $dh['Trang_Thai'];

$ten_trang_thai = [
    'Cho_xac_nhan' => 'Chờ xác nhận',
    'Da_xac_nhan' => 'Đã xác nhận',
    'Dang_chuan_bi' => 'Đang chuẩn bị hàng',
    'Dang_giao' => 'Đang giao hàng',
    'Da_giao' => 'Đã giao thành công',
    'Da_huy' => 'Đã hủy'
];

// ========================================
// THÔNG BÁO
// ========================================

$thong_bao = lay_thong_bao('thanh_cong');
$thong_bao_loi = lay_thong_bao('loi');

$dat_hang_thanh_cong = (
    ($_GET['dat_hang'] ?? '') === 'thanh_cong'
);

// ========================================
// THÔNG TIN VOUCHER
// ========================================

$ma_code_voucher = trim(
    (string)($dh['Ma_Code_Voucher'] ?? '')
);

$tien_giam_voucher = (float)(
    $dh['Tien_Giam'] ?? 0
);

$tong_tien_hang = (float)(
    $dh['Tong_Tien_Hang'] ?? 0
);

$phi_van_chuyen = (float)(
    $dh['Phi_Van_Chuyen'] ?? 0
);

$tong_thanh_toan = (float)(
    $dh['Tong_Thanh_Toan'] ?? 0
);

// ========================================
// CSS TRẠNG THÁI
// ========================================

$class_trang_thai = '';

if ($trang_thai === 'Da_huy') {
    $class_trang_thai = 'da_huy';
} elseif ($trang_thai === 'Da_giao') {
    $class_trang_thai = 'da_giao';
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Chi tiết đơn hàng | PET PLANET</title>

<link rel="stylesheet"
      href="/petshop/css/giao_dien.css">

<style>

body {
    background: #fffdf9;
    font-family: "Times New Roman", serif;
    color: #38291f;
}

.page {
    max-width: 950px;
    margin: 35px auto;
    padding: 20px;
}

.page h1 {
    color: #38291f;
    margin: 20px 0;
}

.panel {
    background: #fff;
    border: 1px solid #eee2d4;
    border-radius: 14px;
    padding: 22px;
    margin: 18px 0;
    box-shadow: 0 5px 15px #00000008;
}

.panel h2 {
    color: #38291f;
    margin-bottom: 18px;
}

.panel p {
    margin: 12px 0;
    line-height: 1.6;
}

.nut_quay_lai {
    display: inline-block;
    color: #d98228;
    text-decoration: none;
    font-weight: bold;
    margin-bottom: 15px;
}

.nut_quay_lai:hover {
    color: #b96618;
}

.pill {
    display: inline-block;
    padding: 7px 13px;
    background: #fff1df;
    color: #a85c12;
    border-radius: 20px;
    font-weight: bold;
}

.pill.da_huy {
    background: #fff0ed;
    color: #c0392b;
}

.pill.da_giao {
    background: #e8f7e9;
    color: #26743a;
}

.success {
    background: #e8f7e9;
    color: #26743a;
    border: 1px solid #c8ecd3;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.error {
    background: #fff0ed;
    color: #c0392b;
    border: 1px solid #ffd4cc;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    border-bottom: 1px solid #f0e6dc;
    padding: 15px 0;
}

.item:last-child {
    border-bottom: none;
}

.item strong {
    color: #38291f;
}

.item .muted {
    margin-top: 7px;
}

.review {
    display: inline-block;
    background: #f39632;
    color: white;
    padding: 8px 12px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    margin-top: 8px;
    transition: .3s;
}

.review:hover {
    background: #d97b1e;
}

.muted {
    color: #887565;
    font-size: 14px;
}

.tong_ket {
    margin-top: 20px;
    padding: 18px;
    background: #fff8ef;
    border-radius: 12px;
}

.dong_tien {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin: 14px 0;
    font-size: 17px;
}

.dong_voucher {
    color: #25834b;
}

.ma_voucher {
    display: inline-block;
    padding: 5px 10px;
    background: #eaf8ef;
    color: #25834b;
    border: 1px dashed #63b47b;
    border-radius: 6px;
    font-weight: bold;
    letter-spacing: 1px;
}

.tien_giam {
    color: #25834b;
    font-weight: bold;
}

.tong_thanh_toan {
    border-top: 1px solid #e8d8c6;
    padding-top: 18px;
    margin-top: 18px;
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
}

.tong_thanh_toan strong {
    color: #df8125;
    font-size: 25px;
}

.nut_mua_sam {
    display: inline-block;
    padding: 12px 18px;
    background: #f39632;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 12px;
}

.nut_mua_sam:hover {
    background: #d97b1e;
}

@media(max-width: 600px) {

    .page {
        padding: 12px;
        margin: 15px auto;
    }

    .panel {
        padding: 16px;
    }

    .item {
        align-items: flex-start;
        flex-direction: column;
    }

    .tong_thanh_toan {
        align-items: flex-start;
        flex-direction: column;
    }

}

</style>

</head>

<body>

<main class="page">

    <!-- QUAY LẠI DANH SÁCH ĐƠN -->
    <p>
        <a class="nut_quay_lai"
           href="/petshop/giao_dien_chinh/don_hang.php">
            ← Danh sách đơn hàng
        </a>
    </p>

    <h1>
        Đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?>
    </h1>

    <!-- THÔNG BÁO ĐẶT HÀNG -->
    <?php if ($dat_hang_thanh_cong): ?>

        <div class="success">
            ✓ Đặt hàng thành công! PET PLANET đã tiếp nhận đơn hàng của bạn.
        </div>

    <?php endif; ?>

    <?php if ($thong_bao): ?>

        <div class="success">
            <?= xu_ly_du_lieu($thong_bao) ?>
        </div>

    <?php endif; ?>

    <?php if ($thong_bao_loi): ?>

        <div class="error">
            <?= xu_ly_du_lieu($thong_bao_loi) ?>
        </div>

    <?php endif; ?>

    <!-- =================================
         THÔNG TIN GIAO HÀNG
    ================================== -->

    <section class="panel">

        <h2>🚚 Thông tin giao hàng</h2>

        <p>
            Người nhận:
            <strong>
                <?= xu_ly_du_lieu($dh['Ho_Ten_Nhan']) ?>
            </strong>
        </p>

        <p>
            Số điện thoại:
            <?= xu_ly_du_lieu($dh['So_Dien_Thoai_Nhan']) ?>
        </p>

        <p>
            Địa chỉ:
            <?= xu_ly_du_lieu($dh['Dia_Chi_Giao_Hang']) ?>
        </p>

        <p>
            Trạng thái:

            <span class="pill <?= $class_trang_thai ?>">
                <?= xu_ly_du_lieu(
                    $ten_trang_thai[$trang_thai] ?? $trang_thai
                ) ?>
            </span>
        </p>

        <p>
            Đơn vị vận chuyển:

            <strong>
                <?= xu_ly_du_lieu(
                    $dh['Don_Vi_Van_Chuyen'] ?: 'Chưa phân công'
                ) ?>
            </strong>
        </p>

        <p>
            Mã vận đơn:

            <strong>
                <?= xu_ly_du_lieu(
                    $dh['Ma_Van_Don'] ?: 'Chưa có'
                ) ?>
            </strong>
        </p>

        <p>
            Ngày gửi:

            <?= $dh['Ngay_Gui']
                ? xu_ly_du_lieu(
                    date('d/m/Y H:i', strtotime($dh['Ngay_Gui']))
                )
                : 'Chưa gửi hàng' ?>
        </p>

        <p>
            Dự kiến giao:

            <?= $dh['Ngay_Giao_Du_Kien']
                ? xu_ly_du_lieu(
                    date('d/m/Y', strtotime($dh['Ngay_Giao_Du_Kien']))
                )
                : 'Chưa cập nhật' ?>
        </p>

        <p>
            Ngày giao thành công:

            <?= $dh['Ngay_Giao_Thanh_Cong']
                ? xu_ly_du_lieu(
                    date('d/m/Y H:i', strtotime($dh['Ngay_Giao_Thanh_Cong']))
                )
                : 'Chưa giao' ?>
        </p>

        <?php if (!empty($dh['Ghi_Chu_Van_Chuyen'])): ?>

            <p>
                Ghi chú vận chuyển:

                <?= xu_ly_du_lieu($dh['Ghi_Chu_Van_Chuyen']) ?>
            </p>

        <?php endif; ?>

    </section>

    <!-- =================================
         SẢN PHẨM TRONG ĐƠN HÀNG
    ================================== -->

    <section class="panel">

        <h2>🛍️ Sản phẩm trong đơn hàng</h2>

        <?php foreach ($chi_tiet as $sp): ?>

            <div class="item">

                <div>

                    <strong>
                        <?= xu_ly_du_lieu($sp['Ten_San_Pham']) ?>
                    </strong>

                    <div class="muted">
                        Đơn giá:

                        <?= number_format(
                            (float)$sp['Don_Gia'],
                            0,
                            ',',
                            '.'
                        ) ?>đ

                        × <?= (int)$sp['So_Luong'] ?>
                    </div>

                </div>

                <div>

                    <strong>
                        <?= number_format(
                            (float)$sp['Thanh_Tien'],
                            0,
                            ',',
                            '.'
                        ) ?>đ
                    </strong>

                    <div>

                        <?php if (
                            $trang_thai === 'Da_giao' &&
                            !empty($sp['Ma_San_Pham'])
                        ): ?>

                            <?php if (!empty($sp['Ma_Danh_Gia'])): ?>

                                <span class="muted">
                                    ✓ Đã đánh giá
                                </span>

                            <?php else: ?>

                                <a
                                    class="review"
                                    href="/petshop/giao_dien_chinh/danh_gia.php?ma_don_hang=<?= (int)$ma_don_hang ?>&ma_san_pham=<?= (int)$sp['Ma_San_Pham'] ?>"
                                >
                                    ⭐ Đánh giá sản phẩm
                                </a>

                            <?php endif; ?>

                        <?php elseif ($trang_thai !== 'Da_giao'): ?>

                            <span class="muted">
                                Có thể đánh giá sau khi đơn được giao.
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

        <!-- =================================
             TỔNG KẾT ĐƠN HÀNG VÀ VOUCHER
        ================================== -->

        <div class="tong_ket">

            <div class="dong_tien">

                <span>Tiền hàng:</span>

                <strong>
                    <?= number_format(
                        $tong_tien_hang,
                        0,
                        ',',
                        '.'
                    ) ?>đ
                </strong>

            </div>

            <div class="dong_tien">

                <span>Phí vận chuyển:</span>

                <strong>
                    <?= number_format(
                        $phi_van_chuyen,
                        0,
                        ',',
                        '.'
                    ) ?>đ
                </strong>

            </div>

            <!-- VOUCHER ĐÃ SỬ DỤNG -->
            <?php if ($ma_code_voucher !== ''): ?>

                <div class="dong_tien dong_voucher">

                    <span>Mã giảm giá:</span>

                    <strong class="ma_voucher">
                        <?= xu_ly_du_lieu($ma_code_voucher) ?>
                    </strong>

                </div>

                <div class="dong_tien">

                    <span>Ưu đãi voucher:</span>

                    <strong class="tien_giam">
                        -<?= number_format(
                            $tien_giam_voucher,
                            0,
                            ',',
                            '.'
                        ) ?>đ
                    </strong>

                </div>

            <?php else: ?>

                <div class="dong_tien">

                    <span>Mã giảm giá:</span>

                    <span class="muted">
                        Không sử dụng voucher
                    </span>

                </div>

            <?php endif; ?>

            <!-- TỔNG THANH TOÁN -->
            <div class="tong_thanh_toan">

                <strong>Tổng thanh toán:</strong>

                <strong>
                    <?= number_format(
                        $tong_thanh_toan,
                        0,
                        ',',
                        '.'
                    ) ?>đ
                </strong>

            </div>

        </div>

    </section>

    <a
        href="/petshop/giao_dien_chinh/don_hang.php"
        class="nut_mua_sam"
    >
        Xem tất cả đơn hàng
    </a>

</main>

</body>
</html>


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
// KHỞI TẠO DỮ LIỆU
// ========================================

$phi_van_chuyen = 30000.00;
$loi = '';
$thong_bao_loi = lay_thong_bao('loi');

$gio_hang = [];
$tong_tien_hang = 0.0;

$thong_tin_nguoi_dung = [];
$voucher_hien_tai = null;

$tien_giam = 0.0;
$tong_thanh_toan = 0.0;

// ========================================
// HÀM TRẢ KẾT QUẢ JSON
// ========================================

function tra_json_voucher(
    bool $thanh_cong,
    string $thong_bao,
    array $du_lieu = [],
    int $ma_http = 200
): void {

    http_response_code($ma_http);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        array_merge([
            'thanh_cong' => $thanh_cong,
            'thong_bao' => $thong_bao
        ], $du_lieu),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ========================================
// HÀM TÍNH TIỀN GIẢM VOUCHER
// ========================================

function tinh_tien_giam_voucher(
    array $voucher,
    float $tong_tien_hang
): float {

    if ($voucher['Loai_Giam'] === 'phan_tram') {

        // Giảm theo phần trăm
        $tien_giam = round(
            $tong_tien_hang *
            (float)$voucher['Gia_Tri'] / 100,
            2
        );

        // Kiểm tra số tiền giảm tối đa
        if (
            $voucher['Giam_Toi_Da'] !== null &&
            (float)$voucher['Giam_Toi_Da'] > 0
        ) {
            $tien_giam = min(
                $tien_giam,
                (float)$voucher['Giam_Toi_Da']
            );
        }

    } elseif ($voucher['Loai_Giam'] === 'tien_mat') {

        // Giảm tiền trực tiếp
        $tien_giam = (float)$voucher['Gia_Tri'];

    } else {

        throw new RuntimeException(
            'Loại voucher không hợp lệ.'
        );
    }

    // Không giảm quá số tiền hàng
    return round(
        min($tong_tien_hang, max(0, $tien_giam)),
        2
    );
}

// ========================================
// HÀM KIỂM TRA VOUCHER
// ========================================

function kiem_tra_va_lay_voucher(
    PDO $ket_noi,
    string $ma_code,
    int $ma_nguoi_dung,
    float $tong_tien_hang
): array {

    $sql = "SELECT *,
                   CASE
                       WHEN NOW() BETWEEN Ngay_Bat_Dau
                            AND Ngay_Ket_Thuc
                       THEN 1
                       ELSE 0
                   END AS Con_Han
            FROM voucher
            WHERE UPPER(Ma_Code) = :ma_code
            LIMIT 1";

    $stmt = $ket_noi->prepare($sql);

    $stmt->execute([
        ':ma_code' => strtoupper($ma_code)
    ]);

    $voucher = $stmt->fetch();

    if (!$voucher) {
        throw new RuntimeException(
            'Mã voucher không tồn tại.'
        );
    }

    // Kiểm tra trạng thái
    if ((int)$voucher['Trang_Thai'] !== 1) {
        throw new RuntimeException(
            'Voucher hiện không được áp dụng.'
        );
    }

    // Kiểm tra thời hạn
    if ((int)$voucher['Con_Han'] !== 1) {
        throw new RuntimeException(
            'Voucher chưa đến ngày sử dụng hoặc đã hết hạn.'
        );
    }

    // Kiểm tra tổng lượt sử dụng
    if (
        $voucher['So_Luot_Toi_Da'] !== null &&
        (int)$voucher['So_Luot_Da_Dung'] >=
        (int)$voucher['So_Luot_Toi_Da']
    ) {
        throw new RuntimeException(
            'Voucher đã hết lượt sử dụng.'
        );
    }

    // Kiểm tra giá trị đơn hàng tối thiểu
    if (
        $tong_tien_hang <
        (float)$voucher['Don_Hang_Toi_Thieu']
    ) {
        throw new RuntimeException(
            'Đơn hàng cần đạt tối thiểu ' .
            number_format(
                (float)$voucher['Don_Hang_Toi_Thieu'],
                0,
                ',',
                '.'
            ) .
            'đ để sử dụng mã này.'
        );
    }

    // Kiểm tra số lần người dùng đã sử dụng voucher
    $stmt = $ket_noi->prepare(
        "SELECT COUNT(*)
         FROM voucher_da_su_dung
         WHERE Ma_Voucher = :ma_voucher
           AND Ma_Nguoi_Dung = :ma_nguoi_dung"
    );

    $stmt->execute([
        ':ma_voucher' => (int)$voucher['Ma_Voucher'],
        ':ma_nguoi_dung' => $ma_nguoi_dung
    ]);

    $so_lan_da_dung = (int)$stmt->fetchColumn();

    if (
        (int)$voucher['So_Lan_Moi_Khach'] > 0 &&
        $so_lan_da_dung >=
        (int)$voucher['So_Lan_Moi_Khach']
    ) {
        throw new RuntimeException(
            'Bạn đã sử dụng mã voucher này đủ số lần cho phép.'
        );
    }

    // Tính số tiền được giảm
    $voucher['Tien_Giam_Tinh_Toan'] =
        tinh_tien_giam_voucher(
            $voucher,
            $tong_tien_hang
        );

    return $voucher;
}

// ========================================
// LẤY THÔNG TIN NGƯỜI DÙNG VÀ GIỎ HÀNG
// ========================================

try {

    // Lấy thông tin người nhận mặc định
    $stmt = $ket_noi->prepare(
        "SELECT Ho_Ten, So_Dien_Thoai
         FROM nguoi_dung
         WHERE Ma_Nguoi_Dung = :id
         LIMIT 1"
    );

    $stmt->execute([
        ':id' => $ma_nguoi_dung
    ]);

    $thong_tin_nguoi_dung = $stmt->fetch() ?: [];

    // Lấy giỏ hàng
    $stmt = $ket_noi->prepare(
        "SELECT Ma_Gio_Hang
         FROM gio_hang
         WHERE Ma_Nguoi_Dung = :id
         LIMIT 1"
    );

    $stmt->execute([
        ':id' => $ma_nguoi_dung
    ]);

    $gio = $stmt->fetch();

    if ($gio) {

        // Lấy sản phẩm trong giỏ
        $stmt = $ket_noi->prepare(
            "SELECT
                ct.Ma_San_Pham,
                ct.So_Luong,
                sp.Ten_San_Pham,
                sp.Gia_Ban,
                sp.Hinh_Anh,
                CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai
             FROM chi_tiet_gio_hang ct
             INNER JOIN san_pham sp
                ON sp.Ma_San_Pham = ct.Ma_San_Pham
             WHERE ct.Ma_Gio_Hang = :ma_gio_hang
             ORDER BY ct.Ma_Chi_Tiet_Gio_Hang DESC"
        );

        $stmt->execute([
            ':ma_gio_hang' => (int)$gio['Ma_Gio_Hang']
        ]);

        $gio_hang = $stmt->fetchAll();

        // Tính tổng tiền hàng
        foreach ($gio_hang as $sp) {

            if ((int)$sp['Trang_Thai'] !== 1) {
                throw new RuntimeException(
                    'Giỏ hàng có sản phẩm đã ngừng kinh doanh. Vui lòng quay lại giỏ hàng để kiểm tra.'
                );
            }

            $tong_tien_hang +=
                (float)$sp['Gia_Ban'] *
                (int)$sp['So_Luong'];
        }
    }

} catch (Throwable $e) {

    $loi = $e->getMessage();

    error_log($e->getMessage());
}

// Kiểm tra giỏ hàng trống
if (empty($gio_hang) && $loi === '') {

    $loi = 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi đặt hàng.';
}

// ========================================
// XỬ LÝ ÁP DỤNG / GỠ VOUCHER BẰNG AJAX
// ========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['hanh_dong'] ?? '') === 'ap_dung_voucher'
) {

    // Kiểm tra CSRF
    $ma_gui_len = $_POST['ma_bao_mat'] ?? '';

    if (
        !is_string($ma_gui_len) ||
        empty($_SESSION['ma_bao_mat']) ||
        !hash_equals($_SESSION['ma_bao_mat'], $ma_gui_len)
    ) {
        tra_json_voucher(
            false,
            'Mã bảo mật không hợp lệ. Vui lòng tải lại trang.',
            [],
            403
        );
    }

    if ($loi !== '') {
        tra_json_voucher(
            false,
            $loi,
            [],
            400
        );
    }

    // Lấy mã voucher
    $ma_code = strtoupper(
        trim((string)($_POST['ma_voucher'] ?? ''))
    );

    // Nếu khách xóa mã và nhấn Áp dụng
    if ($ma_code === '') {

        unset($_SESSION['voucher_dang_ap_dung']);

        tra_json_voucher(
            true,
            'Đã gỡ mã giảm giá.',
            [
                'ma_code' => '',
                'tien_giam' => 0,
                'tong_thanh_toan' => round(
                    $tong_tien_hang + $phi_van_chuyen,
                    2
                )
            ]
        );
    }

    // Kiểm tra định dạng mã
    if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $ma_code)) {

        unset($_SESSION['voucher_dang_ap_dung']);

        tra_json_voucher(
            false,
            'Mã voucher chỉ được chứa chữ cái, số, dấu gạch ngang hoặc gạch dưới.',
            [
                'ma_code' => '',
                'tien_giam' => 0,
                'tong_thanh_toan' => round(
                    $tong_tien_hang + $phi_van_chuyen,
                    2
                )
            ],
            400
        );
    }

    try {

        // Kiểm tra voucher
        $voucher = kiem_tra_va_lay_voucher(
            $ket_noi,
            $ma_code,
            $ma_nguoi_dung,
            $tong_tien_hang
        );

        // Lưu voucher vào SESSION
        $_SESSION['voucher_dang_ap_dung'] = $ma_code;

        $tien_giam = (float)$voucher['Tien_Giam_Tinh_Toan'];

        // Trả kết quả cho JavaScript
        tra_json_voucher(
            true,
            'Áp dụng voucher thành công: ' . $ma_code,
            [
                'ma_code' => $ma_code,
                'ten_voucher' => $voucher['Ten_Voucher'],
                'tien_giam' => $tien_giam,
                'tong_thanh_toan' => round(
                    $tong_tien_hang -
                    $tien_giam +
                    $phi_van_chuyen,
                    2
                )
            ]
        );

    } catch (Throwable $e) {

        unset($_SESSION['voucher_dang_ap_dung']);

        tra_json_voucher(
            false,
            $e->getMessage(),
            [
                'ma_code' => '',
                'tien_giam' => 0,
                'tong_thanh_toan' => round(
                    $tong_tien_hang + $phi_van_chuyen,
                    2
                )
            ],
            400
        );
    }
}

// ========================================
// KIỂM TRA LẠI VOUCHER ĐÃ ÁP DỤNG
// ========================================

$ma_code_dang_ap_dung = (string)(
    $_SESSION['voucher_dang_ap_dung'] ?? ''
);

if (
    $ma_code_dang_ap_dung !== '' &&
    $loi === ''
) {

    try {

        $voucher_hien_tai = kiem_tra_va_lay_voucher(
            $ket_noi,
            $ma_code_dang_ap_dung,
            $ma_nguoi_dung,
            $tong_tien_hang
        );

        $tien_giam = (float)$voucher_hien_tai['Tien_Giam_Tinh_Toan'];

    } catch (Throwable $e) {

        unset($_SESSION['voucher_dang_ap_dung']);

        $ma_code_dang_ap_dung = '';

        $thong_bao_loi = $e->getMessage();
    }
}

// Tính tổng thanh toán
$tong_thanh_toan = max(
    0,
    $tong_tien_hang - $tien_giam
) + $phi_van_chuyen;

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Đặt hàng | PET PLANET</title>

<link rel="stylesheet" href="/petshop/css/giao_dien.css">

<style>

.checkout {
    max-width: 1050px;
    margin: 35px auto;
    padding: 20px;
    color: #302820;
}

.checkout h1 {
    text-align: center;
    margin-bottom: 25px;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1.15fr .85fr;
    gap: 24px;
}

.checkout-card {
    background: #fff;
    padding: 24px;
    border: 1px solid #eee2d4;
    border-radius: 16px;
}

.checkout label {
    display: block;
    font-weight: bold;
    margin: 14px 0 7px;
}

.checkout input,
.checkout textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #e4d5c5;
    border-radius: 8px;
    font: inherit;
}

.checkout textarea {
    min-height: 90px;
}

.checkout .row-total {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 14px 0;
}

.checkout .total {
    font-size: 24px;
    color: #df8125;
    font-weight: bold;
}

.checkout button,
.checkout .btn {
    display: inline-block;
    border: 0;
    border-radius: 9px;
    background: #f39632;
    color: white;
    padding: 13px 20px;
    font: inherit;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
}

.checkout button:hover,
.checkout .btn:hover {
    background: #d97b1e;
}

.checkout .error {
    background: #fff0ed;
    color: #b42318;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.checkout .muted {
    color: #887565;
    font-size: 14px;
}

.product-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 12px 0;
}

.product-row img {
    width: 58px;
    height: 58px;
    object-fit: contain;
    background: #fff8ef;
    border-radius: 8px;
}

.product-row .grow {
    flex: 1;
}

.voucher-form {
    display: flex;
    gap: 8px;
    margin: 15px 0;
}

.voucher-form input {
    flex: 1;
    min-width: 0;
    text-transform: uppercase;
}

.voucher-form button {
    white-space: nowrap;
}

.voucher-status {
    font-size: 14px;
    margin: 8px 0;
    min-height: 20px;
}

.voucher-status.ok {
    color: #25834b;
}

.voucher-status.bad {
    color: #c0392b;
}

.voucher-applied {
    background: #eaf8ef;
    color: #25834b;
    border: 1px solid #c8ecd3;
    padding: 12px;
    border-radius: 8px;
    margin: 12px 0;
}

.discount {
    color: #25834b;
    font-weight: bold;
}

.small-note {
    font-size: 13px;
    color: #887565;
    line-height: 1.6;
}

@media(max-width:750px) {

    .checkout-grid {
        grid-template-columns: 1fr;
    }

    .voucher-form {
        flex-wrap: wrap;
    }

    .voucher-form button {
        width: 100%;
    }

}

</style>

</head>

<body>

<main class="checkout">

<h1>Thông tin đặt hàng</h1>

<!-- HIỂN THỊ LỖI -->
<?php if ($thong_bao_loi): ?>

    <div class="error">
        <?= xu_ly_du_lieu($thong_bao_loi) ?>
    </div>

<?php endif; ?>

<?php if ($loi !== ''): ?>

    <div class="error">
        <?= xu_ly_du_lieu($loi) ?>
    </div>

    <p>
        <a class="btn"
           href="/petshop/giao_dien_chinh/gio_hang.php">
            Quay lại giỏ hàng
        </a>
    </p>

<?php else: ?>

<div class="checkout-grid">

    <!-- =================================
         THÔNG TIN NGƯỜI NHẬN
    ================================== -->

    <section class="checkout-card">

        <h2>Thông tin nhận hàng</h2>

        <form
            method="POST"
            action="/petshop/xu_ly/xu_ly_dat_hang.php"
        >

            <input
                type="hidden"
                name="ma_bao_mat"
                value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
            >

            <label for="ho_ten">
                Họ tên người nhận *
            </label>

            <input
                id="ho_ten"
                name="ho_ten"
                maxlength="100"
                required
                value="<?= xu_ly_du_lieu(
                    $thong_tin_nguoi_dung['Ho_Ten'] ?? ''
                ) ?>"
            >

            <label for="so_dien_thoai">
                Số điện thoại *
            </label>

            <input
                id="so_dien_thoai"
                name="so_dien_thoai"
                maxlength="15"
                required
                value="<?= xu_ly_du_lieu(
                    $thong_tin_nguoi_dung['So_Dien_Thoai'] ?? ''
                ) ?>"
                placeholder="Ví dụ: 0901234567"
            >

            <label for="dia_chi">
                Địa chỉ giao hàng *
            </label>

            <textarea
                id="dia_chi"
                name="dia_chi"
                maxlength="500"
                required
                placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"
            ></textarea>

            <label for="ghi_chu">
                Ghi chú
            </label>

            <textarea
                id="ghi_chu"
                name="ghi_chu"
                maxlength="1000"
                placeholder="Ghi chú cho người giao hàng (nếu có)"
            ></textarea>

            <p class="muted">
                Phương thức thanh toán:
                Thanh toán khi nhận hàng (COD).
            </p>

            <button
                type="submit"
                onclick="return confirm('Bạn xác nhận đặt đơn hàng này?');"
            >
                Xác nhận đặt hàng
            </button>

        </form>

    </section>

    <!-- =================================
         ĐƠN HÀNG VÀ VOUCHER
    ================================== -->

    <section class="checkout-card">

        <h2>Đơn hàng của bạn</h2>

        <!-- DANH SÁCH SẢN PHẨM -->
        <?php foreach ($gio_hang as $sp): ?>

            <div class="product-row">

                <?php

                $anh = trim((string)($sp['Hinh_Anh'] ?? ''));

                $duong_dan_anh = preg_match(
                    '~^https?://~i',
                    $anh
                )
                    ? $anh
                    : (
                        $anh !== ''
                        ? '/petshop/img/' .
                            rawurlencode(basename($anh))
                        : '/petshop/img/no-image.png'
                    );

                ?>

                <img
                    src="<?= xu_ly_du_lieu($duong_dan_anh) ?>"
                    alt="<?= xu_ly_du_lieu($sp['Ten_San_Pham']) ?>"
                >

                <div class="grow">

                    <strong>
                        <?= xu_ly_du_lieu($sp['Ten_San_Pham']) ?>
                    </strong>

                    <div class="muted">
                        Số lượng: <?= (int)$sp['So_Luong'] ?>
                    </div>

                </div>

                <strong>
                    <?= number_format(
                        (float)$sp['Gia_Ban'] *
                        (int)$sp['So_Luong'],
                        0,
                        ',',
                        '.'
                    ) ?>đ
                </strong>

            </div>

        <?php endforeach; ?>

        <hr>

        <!-- =================================
             KHU VỰC VOUCHER
        ================================== -->

        <h3 style="margin-top:16px">
            🎟️ Mã giảm giá / Voucher
        </h3>

        <form
            id="formVoucher"
            class="voucher-form"
            method="POST"
            action="/petshop/giao_dien_chinh/dat_hang.php"
        >

            <input
                type="hidden"
                name="ma_bao_mat"
                value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
            >

            <input
                type="hidden"
                name="hanh_dong"
                value="ap_dung_voucher"
            >

            <input
                id="ma_voucher"
                name="ma_voucher"
                type="text"
                maxlength="50"
                placeholder="Nhập mã voucher"
                value="<?= xu_ly_du_lieu($ma_code_dang_ap_dung) ?>"
            >

            <button
                id="btnApDungVoucher"
                type="submit"
            >
                Áp dụng
            </button>

        </form>

        <!-- THÔNG BÁO VOUCHER -->
        <div
            id="voucherStatus"
            class="voucher-status"
            aria-live="polite"
        >

            <?php if ($voucher_hien_tai): ?>

                <div class="voucher-applied">

                    ✓ Đang áp dụng
                    <?= xu_ly_du_lieu($voucher_hien_tai['Ma_Code']) ?>

                    —

                    <?= xu_ly_du_lieu($voucher_hien_tai['Ten_Voucher']) ?>

                </div>

            <?php endif; ?>

        </div>

        <p class="small-note">

            Mã thử nghiệm:

            <strong>PET10</strong>
            giảm 10% tối đa 50.000đ cho đơn từ 100.000đ.

            <strong>PET30000</strong>
            giảm 30.000đ cho đơn từ 200.000đ.

            Mỗi khách sử dụng mỗi mã 1 lần.

        </p>

        <hr>

        <!-- =================================
             TỔNG KẾT THANH TOÁN
        ================================== -->

        <div class="row-total">

            <span>Tiền hàng</span>

            <strong>
                <?= number_format(
                    $tong_tien_hang,
                    0,
                    ',',
                    '.'
                ) ?>đ
            </strong>

        </div>

        <div class="row-total">

            <span>Phí vận chuyển</span>

            <strong>
                <?= number_format(
                    $phi_van_chuyen,
                    0,
                    ',',
                    '.'
                ) ?>đ
            </strong>

        </div>

        <div class="row-total">

            <span>
                Voucher (
                <span id="maVoucherHienThi">
                    <?= xu_ly_du_lieu(
                        $ma_code_dang_ap_dung ?: 'Chưa áp dụng'
                    ) ?>
                </span>
                )
            </span>

            <strong id="tienGiam" class="discount">

                -<?= number_format(
                    $tien_giam,
                    0,
                    ',',
                    '.'
                ) ?>đ

            </strong>

        </div>

        <div class="row-total">

            <strong>Tổng thanh toán</strong>

            <span id="tongThanhToan" class="total">

                <?= number_format(
                    $tong_thanh_toan,
                    0,
                    ',',
                    '.'
                ) ?>đ

            </span>

        </div>

        <p class="small-note">

            Voucher được giảm trên tiền hàng,
            không giảm phí vận chuyển.

            Mức giảm cuối cùng được máy chủ kiểm tra lại
            khi xác nhận đơn.

        </p>

    </section>

</div>

<?php endif; ?>

</main>

<!-- =====================================
     JAVASCRIPT ÁP DỤNG VOUCHER
===================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('formVoucher');

    if (!form) return;

    const input = document.getElementById('ma_voucher');

    const button = document.getElementById('btnApDungVoucher');

    const status = document.getElementById('voucherStatus');

    const discount = document.getElementById('tienGiam');

    const grandTotal = document.getElementById('tongThanhToan');

    const codeLabel = document.getElementById('maVoucherHienThi');

    const formatMoney = value => {

        return new Intl.NumberFormat('vi-VN').format(
            Number(value) || 0
        ) + 'đ';

    };

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        button.disabled = true;
        button.textContent = 'Đang kiểm tra...';

        status.className = 'voucher-status';
        status.textContent = '';

        try {

            const response = await fetch(form.action, {

                method: 'POST',

                body: new FormData(form),

                credentials: 'same-origin',

                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }

            });

            const result = await response.json();

            // Nếu voucher không hợp lệ
            if (!response.ok || !result.thanh_cong) {

                if (
                    typeof result.tong_thanh_toan !== 'undefined'
                ) {

                    discount.textContent =
                        '-' + formatMoney(result.tien_giam || 0);

                    grandTotal.textContent =
                        formatMoney(result.tong_thanh_toan);

                    codeLabel.textContent =
                        result.ma_code || 'Chưa áp dụng';

                }

                throw new Error(
                    result.thong_bao ||
                    'Không áp dụng được voucher.'
                );
            }

            // Cập nhật số tiền sau khi áp dụng voucher
            discount.textContent =
                '-' + formatMoney(result.tien_giam);

            grandTotal.textContent =
                formatMoney(result.tong_thanh_toan);

            codeLabel.textContent =
                result.ma_code || 'Chưa áp dụng';

            status.className = 'voucher-status ok';

            status.textContent = result.thong_bao;

            input.value = result.ma_code || '';

        } catch (error) {

            status.className = 'voucher-status bad';

            status.textContent = error.message;

        } finally {

            button.disabled = false;

            button.textContent = 'Áp dụng';

        }

    });

});

</script>

</body>
</html>

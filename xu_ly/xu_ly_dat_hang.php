
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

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

// ========================================
// KIỂM TRA THÔNG TIN NHẬN HÀNG
// ========================================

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
    luu_thong_bao('loi', 'Vui lòng nhập địa chỉ giao hàng hợp lệ.');
    header('Location: ' . $trang_dat_hang);
    exit;
}

if (mb_strlen($ghi_chu) > 1000) {
    luu_thong_bao('loi', 'Ghi chú không được vượt quá 1.000 ký tự.');
    header('Location: ' . $trang_dat_hang);
    exit;
}

// ========================================
// HÀM TÍNH TIỀN GIẢM VOUCHER
// ========================================

function tinh_tien_giam_khi_dat_hang(
    array $voucher,
    float $tong_tien_hang
): float {

    if ($voucher['Loai_Giam'] === 'phan_tram') {

        // Voucher giảm theo phần trăm
        $tien_giam = round(
            $tong_tien_hang * (float)$voucher['Gia_Tri'] / 100,
            2
        );

        // Kiểm tra mức giảm tối đa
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

        // Voucher giảm số tiền cố định
        $tien_giam = (float)$voucher['Gia_Tri'];

    } else {

        throw new RuntimeException('Loại voucher không hợp lệ.');
    }

    // Không cho giảm nhiều hơn tiền hàng
    return round(
        min($tong_tien_hang, max(0, $tien_giam)),
        2
    );
}

try {

    // ========================================
    // BẮT ĐẦU GIAO DỊCH
    // ========================================

    $ket_noi->beginTransaction();

    // Khóa giỏ hàng trong lúc tạo đơn
    $stmt = $ket_noi->prepare(
        "SELECT Ma_Gio_Hang
         FROM gio_hang
         WHERE Ma_Nguoi_Dung = :id
         LIMIT 1 FOR UPDATE"
    );

    $stmt->execute([
        ':id' => $ma_nguoi_dung
    ]);

    $gio = $stmt->fetch();

    if (!$gio) {
        throw new RuntimeException('Giỏ hàng đang trống.');
    }

    // ========================================
    // LẤY SẢN PHẨM TRONG GIỎ HÀNG
    // ========================================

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
         FOR UPDATE"
    );

    $stmt->execute([
        ':ma_gio_hang' => (int)$gio['Ma_Gio_Hang']
    ]);

    $san_pham_trong_gio = $stmt->fetchAll();

    if (!$san_pham_trong_gio) {
        throw new RuntimeException('Giỏ hàng đang trống.');
    }

    // Tính tiền hàng
    $tong_tien_hang = 0.0;

    foreach ($san_pham_trong_gio as $sp) {

        if ((int)$sp['Trang_Thai'] !== 1) {
            throw new RuntimeException(
                'Có sản phẩm đã ngừng kinh doanh. Vui lòng kiểm tra lại giỏ hàng.'
            );
        }

        $tong_tien_hang +=
            (float)$sp['Gia_Ban'] *
            (int)$sp['So_Luong'];
    }

    // ========================================
    // KIỂM TRA VOUCHER
    // ========================================

    $ma_voucher = null;
    $ma_code_voucher = null;
    $tien_giam = 0.0;

    // Lấy mã đã áp dụng từ SESSION
    $ma_code_dang_ap_dung = strtoupper(
        trim((string)($_SESSION['voucher_dang_ap_dung'] ?? ''))
    );

    if ($ma_code_dang_ap_dung !== '') {

        // Khóa voucher để tránh vượt số lượt sử dụng
        $sql = "SELECT *,
                       CASE
                           WHEN NOW() BETWEEN Ngay_Bat_Dau AND Ngay_Ket_Thuc
                           THEN 1
                           ELSE 0
                       END AS Con_Han
                FROM voucher
                WHERE UPPER(Ma_Code) = :ma_code
                LIMIT 1
                FOR UPDATE";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_code' => $ma_code_dang_ap_dung
        ]);

        $voucher = $stmt->fetch();

        if (!$voucher) {
            throw new RuntimeException(
                'Voucher không còn tồn tại. Vui lòng chọn lại mã giảm giá.'
            );
        }

        if ((int)$voucher['Trang_Thai'] !== 1) {
            throw new RuntimeException(
                'Voucher hiện không được áp dụng.'
            );
        }

        if ((int)$voucher['Con_Han'] !== 1) {
            throw new RuntimeException(
                'Voucher đã hết hạn hoặc chưa đến thời gian sử dụng.'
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
                'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng voucher này.'
            );
        }

        // Kiểm tra số lần khách hàng đã sử dụng mã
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
            $so_lan_da_dung >= (int)$voucher['So_Lan_Moi_Khach']
        ) {
            throw new RuntimeException(
                'Bạn đã sử dụng mã voucher này đủ số lần cho phép.'
            );
        }

        // Tính tiền giảm ở phía máy chủ
        $ma_voucher = (int)$voucher['Ma_Voucher'];
        $ma_code_voucher = $voucher['Ma_Code'];

        $tien_giam = tinh_tien_giam_khi_dat_hang(
            $voucher,
            $tong_tien_hang
        );
    }

    // ========================================
    // TÍNH TỔNG THANH TOÁN
    // ========================================

    // Voucher chỉ giảm tiền hàng, không giảm phí vận chuyển
    $tong_thanh_toan =
        max(0, $tong_tien_hang - $tien_giam) +
        $phi_van_chuyen;

    // ========================================
    // TẠO ĐƠN HÀNG
    // ========================================

    $stmt = $ket_noi->prepare(
        "INSERT INTO don_hang
        (
            Ma_Nguoi_Dung,
            Ho_Ten_Nhan,
            So_Dien_Thoai_Nhan,
            Dia_Chi_Giao_Hang,
            Ghi_Chu,
            Tong_Tien_Hang,
            Phi_Van_Chuyen,
            Ma_Voucher,
            Ma_Code_Voucher,
            Tien_Giam,
            Tong_Thanh_Toan,
            Trang_Thai
        )
        VALUES
        (
            :nguoi_dung,
            :ho_ten,
            :dien_thoai,
            :dia_chi,
            :ghi_chu,
            :tien_hang,
            :phi_ship,
            :ma_voucher,
            :ma_code_voucher,
            :tien_giam,
            :tong_tien,
            'Cho_xac_nhan'
        )"
    );

    $stmt->execute([
        ':nguoi_dung' => $ma_nguoi_dung,
        ':ho_ten' => $ho_ten,
        ':dien_thoai' => $so_dien_thoai,
        ':dia_chi' => $dia_chi,
        ':ghi_chu' => $ghi_chu !== '' ? $ghi_chu : null,
        ':tien_hang' => $tong_tien_hang,
        ':phi_ship' => $phi_van_chuyen,
        ':ma_voucher' => $ma_voucher,
        ':ma_code_voucher' => $ma_code_voucher,
        ':tien_giam' => $tien_giam,
        ':tong_tien' => $tong_thanh_toan
    ]);

    $ma_don_hang = (int)$ket_noi->lastInsertId();

    // ========================================
    // LƯU CHI TIẾT ĐƠN HÀNG
    // ========================================

    $stmt_chi_tiet = $ket_noi->prepare(
        "INSERT INTO chi_tiet_don_hang
        (
            Ma_Don_Hang,
            Ma_San_Pham,
            Ten_San_Pham,
            Hinh_Anh,
            Don_Gia,
            So_Luong,
            Thanh_Tien
        )
        VALUES
        (
            :don_hang,
            :san_pham,
            :ten,
            :anh,
            :gia,
            :so_luong,
            :thanh_tien
        )"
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

    // ========================================
    // TẠO THÔNG TIN VẬN CHUYỂN
    // ========================================

    $stmt = $ket_noi->prepare(
        "INSERT INTO van_chuyen
        (
            Ma_Don_Hang,
            Phi_Van_Chuyen,
            Trang_Thai_Van_Chuyen
        )
        VALUES
        (
            :don_hang,
            :phi_ship,
            'Cho_xac_nhan'
        )"
    );

    $stmt->execute([
        ':don_hang' => $ma_don_hang,
        ':phi_ship' => $phi_van_chuyen
    ]);

    // ========================================
    // GHI NHẬN LỊCH SỬ SỬ DỤNG VOUCHER
    // ========================================

    if ($ma_voucher !== null) {

        // Lưu lịch sử sử dụng
        $stmt = $ket_noi->prepare(
            "INSERT INTO voucher_da_su_dung
            (
                Ma_Voucher,
                Ma_Nguoi_Dung,
                Ma_Don_Hang,
                Tien_Giam
            )
            VALUES
            (
                :ma_voucher,
                :ma_nguoi_dung,
                :ma_don_hang,
                :tien_giam
            )"
        );

        $stmt->execute([
            ':ma_voucher' => $ma_voucher,
            ':ma_nguoi_dung' => $ma_nguoi_dung,
            ':ma_don_hang' => $ma_don_hang,
            ':tien_giam' => $tien_giam
        ]);

        // Tăng số lượt đã sử dụng
        $stmt = $ket_noi->prepare(
            "UPDATE voucher
             SET So_Luot_Da_Dung = So_Luot_Da_Dung + 1
             WHERE Ma_Voucher = :ma_voucher"
        );

        $stmt->execute([
            ':ma_voucher' => $ma_voucher
        ]);
    }

    // ========================================
    // XÓA GIỎ HÀNG SAU KHI ĐẶT HÀNG
    // ========================================

    $stmt = $ket_noi->prepare(
        "DELETE FROM chi_tiet_gio_hang
         WHERE Ma_Gio_Hang = :id"
    );

    $stmt->execute([
        ':id' => (int)$gio['Ma_Gio_Hang']
    ]);

    // Hoàn tất giao dịch
    $ket_noi->commit();

    // Xóa voucher khỏi SESSION sau khi đặt hàng thành công
    unset($_SESSION['voucher_dang_ap_dung']);

    // Chuyển đến trang chi tiết đơn hàng
    header(
        'Location: /petshop/giao_dien_chinh/chi_tiet_don_hang.php?ma_don_hang=' .
        $ma_don_hang . '&dat_hang=thanh_cong'
    );

    exit;

} catch (Throwable $e) {

    // Hủy giao dịch nếu xảy ra lỗi
    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($e->getMessage());

    $thong_bao_loi = (
        $e instanceof RuntimeException
    )
        ? $e->getMessage()
        : 'Không thể tạo đơn hàng. Vui lòng thử lại.';

    luu_thong_bao('loi', $thong_bao_loi);

    header('Location: ' . $trang_dat_hang);
    exit;
}

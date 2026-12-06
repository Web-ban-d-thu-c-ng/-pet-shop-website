
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// Kiểm tra yêu cầu AJAX
$la_ajax = (
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
);

$trang_gio_hang = '/petshop/giao_dien_chinh/gio_hang.php';
$trang_dang_nhap = '/petshop/giao_dien_chinh/dang_nhap.php';
$trang_san_pham = '/petshop/giao_dien_chinh/san_pham.php';

// Hàm trả kết quả JSON
function tra_ve_json_gio_hang(
    bool $thanh_cong,
    string $thong_bao,
    int $ma_http = 200
): void {
    http_response_code($ma_http);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'thanh_cong' => $thanh_cong,
        'thong_bao' => $thong_bao
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Lấy đường dẫn trang sản phẩm để quay lại
function lay_trang_san_pham_quay_lai(): string
{
    $trang_mac_dinh = '/petshop/giao_dien_chinh/san_pham.php';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';

    if ($referer === '') {
        return $trang_mac_dinh;
    }

    $url = parse_url($referer);

    // Chỉ chấp nhận đường dẫn trang sản phẩm của PET PLANET
    if (
        !is_array($url) ||
        ($url['path'] ?? '') !== $trang_mac_dinh
    ) {
        return $trang_mac_dinh;
    }

    $tham_so = [];

    if (!empty($url['query'])) {
        parse_str($url['query'], $tham_so);
    }

    $tham_so_hop_le = [];

    // Giữ bộ lọc loại thú cưng
    $loai_hop_le = [
        'cho',
        'meo',
        'chuot',
        'bo_sat',
        'chim'
    ];

    if (
        isset($tham_so['loai']) &&
        is_string($tham_so['loai']) &&
        in_array($tham_so['loai'], $loai_hop_le, true)
    ) {
        $tham_so_hop_le['loai'] = $tham_so['loai'];
    }

    // Giữ bộ lọc danh mục
    if (isset($tham_so['danh_muc'])) {
        $ma_danh_muc = filter_var(
            $tham_so['danh_muc'],
            FILTER_VALIDATE_INT
        );

        if ($ma_danh_muc !== false && $ma_danh_muc > 0) {
            $tham_so_hop_le['danh_muc'] = $ma_danh_muc;
        }
    }

    $query = http_build_query($tham_so_hop_le);

    return $trang_mac_dinh . ($query !== '' ? '?' . $query : '');
}

// Chỉ cho phép phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $trang_gio_hang);
    exit;
}

// Kiểm tra mã bảo mật CSRF
$ma_gui_len = $_POST['ma_bao_mat'] ?? '';

if (
    !is_string($ma_gui_len) ||
    empty($_SESSION['ma_bao_mat']) ||
    !hash_equals($_SESSION['ma_bao_mat'], $ma_gui_len)
) {
    if ($la_ajax) {
        tra_ve_json_gio_hang(
            false,
            'Mã bảo mật không hợp lệ. Vui lòng tải lại trang!',
            403
        );
    }

    http_response_code(403);
    exit('Yêu cầu không hợp lệ!');
}

// Lấy mã người dùng từ SESSION
$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

// Kiểm tra đăng nhập
if ($ma_nguoi_dung <= 0) {
    if ($la_ajax) {
        tra_ve_json_gio_hang(
            false,
            'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại!',
            401
        );
    }

    header('Location: ' . $trang_dang_nhap);
    exit;
}

// Lấy hành động từ form
$hanh_dong = $_POST['hanh_dong'] ?? '';

try {

    // Bắt đầu giao dịch database
    $ket_noi->beginTransaction();

    /*
     * CHỨC NĂNG 1: THÊM SẢN PHẨM VÀO GIỎ HÀNG
     */
    if ($hanh_dong === 'them') {

        $ma_san_pham = filter_var(
            $_POST['ma_san_pham'] ?? null,
            FILTER_VALIDATE_INT
        );

        $so_luong = filter_var(
            $_POST['so_luong'] ?? 1,
            FILTER_VALIDATE_INT
        );

        if (!$ma_san_pham || $ma_san_pham <= 0) {
            throw new Exception('Sản phẩm không hợp lệ!');
        }

        if (
            $so_luong === false ||
            $so_luong < 1 ||
            $so_luong > 99
        ) {
            throw new Exception(
                'Số lượng sản phẩm phải từ 1 đến 99!'
            );
        }

        // Kiểm tra sản phẩm tồn tại và đang kinh doanh
        $sql = "SELECT Ma_San_Pham
                FROM san_pham
                WHERE Ma_San_Pham = :ma_san_pham
                  AND CAST(Trang_Thai AS UNSIGNED) = 1
                LIMIT 1";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':ma_san_pham' => $ma_san_pham
        ]);

        if (!$stmt->fetch()) {
            throw new Exception(
                'Sản phẩm không tồn tại hoặc hiện không kinh doanh!'
            );
        }

        // Tạo giỏ hàng nếu người dùng chưa có
        $sql = "INSERT IGNORE INTO gio_hang (Ma_Nguoi_Dung)
                VALUES (:ma_nguoi_dung)";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        // Lấy giỏ hàng của người dùng
        $sql = "SELECT Ma_Gio_Hang
                FROM gio_hang
                WHERE Ma_Nguoi_Dung = :ma_nguoi_dung
                LIMIT 1
                FOR UPDATE";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        $gio_hang = $stmt->fetch();

        if (!$gio_hang) {
            throw new Exception('Không thể tạo giỏ hàng!');
        }

        $ma_gio_hang = (int)$gio_hang['Ma_Gio_Hang'];

        // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
        $sql = "SELECT Ma_Chi_Tiet_Gio_Hang, So_Luong
                FROM chi_tiet_gio_hang
                WHERE Ma_Gio_Hang = :ma_gio_hang
                  AND Ma_San_Pham = :ma_san_pham
                LIMIT 1
                FOR UPDATE";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':ma_gio_hang' => $ma_gio_hang,
            ':ma_san_pham' => $ma_san_pham
        ]);

        $chi_tiet = $stmt->fetch();

        if ($chi_tiet) {

            // Nếu đã có thì cộng thêm số lượng, tối đa 99
            $sql = "UPDATE chi_tiet_gio_hang
                    SET So_Luong = LEAST(So_Luong + :so_luong, 99)
                    WHERE Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet";

            $stmt = $ket_noi->prepare($sql);
            $stmt->execute([
                ':so_luong' => $so_luong,
                ':ma_chi_tiet' => $chi_tiet['Ma_Chi_Tiet_Gio_Hang']
            ]);

        } else {

            // Nếu chưa có thì thêm sản phẩm mới
            $sql = "INSERT INTO chi_tiet_gio_hang
                    (Ma_Gio_Hang, Ma_San_Pham, So_Luong)
                    VALUES
                    (:ma_gio_hang, :ma_san_pham, :so_luong)";

            $stmt = $ket_noi->prepare($sql);
            $stmt->execute([
                ':ma_gio_hang' => $ma_gio_hang,
                ':ma_san_pham' => $ma_san_pham,
                ':so_luong' => $so_luong
            ]);
        }

        // Chỉ lưu thông báo SESSION nếu không dùng AJAX
        if (!$la_ajax) {
            luu_thong_bao(
                'thanh_cong',
                'Đã thêm sản phẩm vào giỏ hàng thành công!'
            );
        }

    /*
     * CHỨC NĂNG 2: CẬP NHẬT SỐ LƯỢNG
     */
    } elseif ($hanh_dong === 'cap_nhat') {

        $ma_chi_tiet = filter_var(
            $_POST['ma_chi_tiet'] ?? null,
            FILTER_VALIDATE_INT
        );

        $so_luong = filter_var(
            $_POST['so_luong'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$ma_chi_tiet || $ma_chi_tiet <= 0) {
            throw new Exception(
                'Chi tiết giỏ hàng không hợp lệ!'
            );
        }

        if (
            $so_luong === false ||
            $so_luong < 1 ||
            $so_luong > 99
        ) {
            throw new Exception(
                'Số lượng phải từ 1 đến 99!'
            );
        }

        // Chỉ cập nhật sản phẩm thuộc giỏ hàng của người dùng
        $sql = "UPDATE chi_tiet_gio_hang ct
                INNER JOIN gio_hang gh
                    ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                SET ct.So_Luong = :so_luong
                WHERE ct.Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet
                  AND gh.Ma_Nguoi_Dung = :ma_nguoi_dung";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':so_luong' => $so_luong,
            ':ma_chi_tiet' => $ma_chi_tiet,
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        // Kiểm tra trường hợp số lượng không thay đổi
        if ($stmt->rowCount() === 0) {

            $sql = "SELECT ct.Ma_Chi_Tiet_Gio_Hang
                    FROM chi_tiet_gio_hang ct
                    INNER JOIN gio_hang gh
                        ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                    WHERE ct.Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet
                      AND gh.Ma_Nguoi_Dung = :ma_nguoi_dung
                    LIMIT 1";

            $stmt = $ket_noi->prepare($sql);
            $stmt->execute([
                ':ma_chi_tiet' => $ma_chi_tiet,
                ':ma_nguoi_dung' => $ma_nguoi_dung
            ]);

            if (!$stmt->fetch()) {
                throw new Exception(
                    'Không tìm thấy sản phẩm trong giỏ hàng!'
                );
            }
        }

        luu_thong_bao(
            'thanh_cong',
            'Cập nhật số lượng sản phẩm thành công!'
        );

    /*
     * CHỨC NĂNG 3: XÓA SẢN PHẨM
     */
    } elseif ($hanh_dong === 'xoa') {

        $ma_chi_tiet = filter_var(
            $_POST['ma_chi_tiet'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$ma_chi_tiet || $ma_chi_tiet <= 0) {
            throw new Exception(
                'Chi tiết giỏ hàng không hợp lệ!'
            );
        }

        // Chỉ xóa sản phẩm thuộc giỏ hàng của người dùng
        $sql = "DELETE ct
                FROM chi_tiet_gio_hang ct
                INNER JOIN gio_hang gh
                    ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                WHERE ct.Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet
                  AND gh.Ma_Nguoi_Dung = :ma_nguoi_dung";

        $stmt = $ket_noi->prepare($sql);
        $stmt->execute([
            ':ma_chi_tiet' => $ma_chi_tiet,
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        if ($stmt->rowCount() === 0) {
            throw new Exception(
                'Không tìm thấy sản phẩm cần xóa!'
            );
        }

        luu_thong_bao(
            'thanh_cong',
            'Đã xóa sản phẩm khỏi giỏ hàng!'
        );

    } else {

        throw new Exception('Hành động không hợp lệ!');

    }

    // Hoàn tất giao dịch
    $ket_noi->commit();

    // Nếu thêm sản phẩm bằng AJAX: trả JSON, không chuyển trang
    if ($la_ajax && $hanh_dong === 'them') {
        tra_ve_json_gio_hang(
            true,
            'Đã thêm sản phẩm vào giỏ hàng thành công!'
        );
    }

    // Nếu không dùng AJAX, thêm sản phẩm xong quay lại trang sản phẩm
    if ($hanh_dong === 'them') {
        header(
            'Location: ' . lay_trang_san_pham_quay_lai()
        );
        exit;
    }

    // Cập nhật hoặc xóa: quay về giỏ hàng
    header('Location: ' . $trang_gio_hang);
    exit;

} catch (Throwable $loi) {

    // Hủy giao dịch nếu có lỗi
    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($loi->getMessage());

    $thong_bao_loi = (
        $loi instanceof Exception &&
        !($loi instanceof PDOException)
    )
        ? $loi->getMessage()
        : 'Có lỗi xảy ra khi xử lý giỏ hàng. Vui lòng thử lại!';

    // Nếu AJAX thêm sản phẩm: trả JSON lỗi
    if ($la_ajax && $hanh_dong === 'them') {
        tra_ve_json_gio_hang(
            false,
            $thong_bao_loi,
            400
        );
    }

    luu_thong_bao('loi', $thong_bao_loi);

    // Nếu thêm sản phẩm bị lỗi: quay lại trang sản phẩm
    if ($hanh_dong === 'them') {
        header(
            'Location: ' . lay_trang_san_pham_quay_lai()
        );
        exit;
    }

    // Các thao tác khác quay lại giỏ hàng
    header('Location: ' . $trang_gio_hang);
    exit;
}


<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// Chỉ cho phép xử lý bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /petshop/giao_dien_chinh/gio_hang.php");
    exit;
}

// Kiểm tra mã bảo mật CSRF
kiem_tra_ma_bao_mat();

// Lấy mã người dùng theo đúng cấu trúc SESSION của dang_nhap.php
$ma_nguoi_dung = (int)($_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0);

// Kiểm tra đăng nhập
if ($ma_nguoi_dung <= 0) {
    header("Location: /petshop/giao_dien_chinh/dang_nhap.php");
    exit;
}

// Lấy hành động từ form
$hanh_dong = $_POST['hanh_dong'] ?? '';

// Chuyển hướng về trang giỏ hàng
$trang_gio_hang = "/petshop/giao_dien_chinh/gio_hang.php";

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
            throw new Exception("Sản phẩm không hợp lệ!");
        }

        if ($so_luong === false || $so_luong < 1 || $so_luong > 99) {
            throw new Exception("Số lượng sản phẩm phải từ 1 đến 99!");
        }

        // Kiểm tra sản phẩm có tồn tại và đang kinh doanh không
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
            throw new Exception("Sản phẩm không tồn tại hoặc hiện không kinh doanh!");
        }

        // Tạo giỏ hàng nếu người dùng chưa có
        // INSERT IGNORE tránh lỗi khi giỏ hàng đã được tạo trước đó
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
            throw new Exception("Không thể tạo giỏ hàng!");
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

            // Nếu sản phẩm đã tồn tại thì cộng thêm số lượng
            $sql = "UPDATE chi_tiet_gio_hang
                    SET So_Luong = LEAST(So_Luong + :so_luong, 99)
                    WHERE Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet";

            $stmt = $ket_noi->prepare($sql);
            $stmt->execute([
                ':so_luong' => $so_luong,
                ':ma_chi_tiet' => $chi_tiet['Ma_Chi_Tiet_Gio_Hang']
            ]);

        } else {

            // Nếu chưa có thì thêm sản phẩm mới vào giỏ hàng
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

        luu_thong_bao(
            'thanh_cong',
            'Đã thêm sản phẩm vào giỏ hàng thành công!'
        );

    /*
     * CHỨC NĂNG 2: CẬP NHẬT SỐ LƯỢNG SẢN PHẨM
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
            throw new Exception("Chi tiết giỏ hàng không hợp lệ!");
        }

        if ($so_luong === false || $so_luong < 1 || $so_luong > 99) {
            throw new Exception("Số lượng phải từ 1 đến 99!");
        }

        // Chỉ cập nhật sản phẩm thuộc giỏ hàng của người dùng đang đăng nhập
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

        if ($stmt->rowCount() === 0) {
            // Kiểm tra trường hợp số lượng không thay đổi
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
                throw new Exception("Không tìm thấy sản phẩm trong giỏ hàng!");
            }
        }

        luu_thong_bao(
            'thanh_cong',
            'Cập nhật số lượng sản phẩm thành công!'
        );

    /*
     * CHỨC NĂNG 3: XÓA SẢN PHẨM KHỎI GIỎ HÀNG
     */
    } elseif ($hanh_dong === 'xoa') {

        $ma_chi_tiet = filter_var(
            $_POST['ma_chi_tiet'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$ma_chi_tiet || $ma_chi_tiet <= 0) {
            throw new Exception("Chi tiết giỏ hàng không hợp lệ!");
        }

        // Chỉ xóa sản phẩm thuộc giỏ hàng của người dùng đang đăng nhập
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
            throw new Exception("Không tìm thấy sản phẩm cần xóa!");
        }

        luu_thong_bao(
            'thanh_cong',
            'Đã xóa sản phẩm khỏi giỏ hàng!'
        );

    } else {

        throw new Exception("Hành động không hợp lệ!");

    }

    // Hoàn tất giao dịch
    $ket_noi->commit();

} catch (Throwable $loi) {

    // Hủy giao dịch nếu có lỗi
    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($loi->getMessage());

    // Hiển thị lỗi nghiệp vụ đã xác định
    if ($loi instanceof Exception && !($loi instanceof PDOException)) {
        luu_thong_bao('loi', $loi->getMessage());
    } else {
        luu_thong_bao(
            'loi',
            'Có lỗi xảy ra khi xử lý giỏ hàng. Vui lòng thử lại!'
        );
    }
}

// Quay lại trang giỏ hàng
header("Location: " . $trang_gio_hang);
exit;

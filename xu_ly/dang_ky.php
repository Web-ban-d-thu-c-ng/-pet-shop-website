
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isset($_SESSION['nguoi_dung'])) {
    header("Location: ../trang_chu.php");
    exit;
}

$danh_sach_loi = [];

$ho_ten = "";
$ten_dang_nhap = "";
$email = "";
$so_dien_thoai = "";

// Xử lý khi người dùng gửi biểu mẫu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    kiem_tra_ma_bao_mat();

    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $ten_dang_nhap = trim($_POST['ten_dang_nhap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $so_dien_thoai = trim($_POST['so_dien_thoai'] ?? '');

    $mat_khau = $_POST['mat_khau'] ?? '';
    $xac_nhan_mat_khau = $_POST['xac_nhan_mat_khau'] ?? '';

    // Kiểm tra họ tên
    if ($ho_ten === '' || mb_strlen($ho_ten) > 100) {
        $danh_sach_loi[] = "Họ tên không được để trống và không vượt quá 100 ký tự!";
    }

    // Kiểm tra tên đăng nhập
    if (!preg_match('/^[a-zA-Z0-9_.-]{4,50}$/', $ten_dang_nhap)) {
        $danh_sach_loi[] = "Tên đăng nhập phải có từ 4 đến 50 ký tự, chỉ gồm chữ, số và dấu chấm, gạch dưới hoặc gạch ngang!";
    }

    // Kiểm tra email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $danh_sach_loi[] = "Địa chỉ email không hợp lệ!";
    }

    $so_dien_thoai = preg_replace('/\s+/', '', $so_dien_thoai);

    if (!preg_match('/^[0-9+()-]{9,15}$/', $so_dien_thoai)) {
        $danh_sach_loi[] = "Số điện thoại không hợp lệ!";
    }

    
    if (strlen($mat_khau) < 8) {
        $danh_sach_loi[] = "Mật khẩu phải có ít nhất 8 ký tự!";
    }

    if ($mat_khau !== $xac_nhan_mat_khau) {
        $danh_sach_loi[] = "Mật khẩu xác nhận không khớp!";
    }

    
    if (empty($danh_sach_loi)) {

        try {

            $cau_lenh = "SELECT Ma_Nguoi_Dung
                         FROM NGUOI_DUNG
                         WHERE Ten_Dang_Nhap = :ten_dang_nhap
                         OR Email = :email";

            $truy_van = $ket_noi->prepare($cau_lenh);

            $truy_van->execute([
                ':ten_dang_nhap' => $ten_dang_nhap,
                ':email' => $email
            ]);

            if ($truy_van->fetch()) {

                $danh_sach_loi[] = "Tên đăng nhập hoặc email đã được sử dụng!";

            } else {

                // Mã hóa mật khẩu
                $mat_khau_da_ma_hoa = password_hash(
                    $mat_khau,
                    PASSWORD_DEFAULT
                );

                // Thêm tài khoản vào cơ sở dữ liệu
                $cau_lenh = "INSERT INTO NGUOI_DUNG (
                                Ten_Dang_Nhap,
                                Mat_Khau,
                                Ho_Ten,
                                Email,
                                So_Dien_Thoai,
                                Vai_Tro,
                                Trang_Thai,
                                Ngay_Tao
                            ) VALUES (
                                :ten_dang_nhap,
                                :mat_khau,
                                :ho_ten,
                                :email,
                                :so_dien_thoai,
                                'KhachHang',
                                b'1',
                                NOW()
                            )";

                $truy_van = $ket_noi->prepare($cau_lenh);

                $truy_van->execute([
                    ':ten_dang_nhap' => $ten_dang_nhap,
                    ':mat_khau' => $mat_khau_da_ma_hoa,
                    ':ho_ten' => $ho_ten,
                    ':email' => $email,
                    ':so_dien_thoai' => $so_dien_thoai
                ]);

                luu_thong_bao(
                    'thanh_cong',
                    'Đăng ký tài khoản thành công! Vui lòng đăng nhập.'
                );

                header("Location: dang_nhap.php");
                exit;

            }

        } catch (PDOException $loi) {

            error_log($loi->getMessage());

            if ($loi->getCode() === '23000') {
                $danh_sach_loi[] = "Tên đăng nhập hoặc email đã tồn tại!";
            } else {
                $danh_sach_loi[] = "Lỗi cơ sở dữ liệu: " . $loi->getMessage();
            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng ký tài khoản | PetShop</title>

   <link rel="stylesheet" href="/petshop/css/giao_dien.css">

</head>

<body>

<div class="khung_dang_nhap">

    <div class="hop_dang_nhap">

        <div class="logo">

            <div class="bieu_tuong">🐾</div>

            <h1>Cửa hàng<span>Thú Cưng</span></h1>

            

        </div>

        <div class="tieu_de">

            <h2>Tạo tài khoản mới</h2>

            <p>Tham gia cộng đồng yêu thú cưng ngay hôm nay!</p>

        </div>

        <?php foreach ($danh_sach_loi as $loi): ?>

            <div class="thong_bao loi">
                <?= xu_ly_du_lieu($loi) ?>
            </div>

        <?php endforeach; ?>

        <form method="POST" action="dang_ky.php">

            <input
                type="hidden"
                name="ma_bao_mat"
                value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
            >

            <div class="nhom_nhap">

                <label>Họ và tên</label>

                <input
                    type="text"
                    name="ho_ten"
                    placeholder="Nhập họ và tên"
                    value="<?= xu_ly_du_lieu($ho_ten) ?>"
                    maxlength="100"
                    required
                >

            </div>

            <div class="nhom_nhap">

                <label>Tên đăng nhập</label>

                <input
                    type="text"
                    name="ten_dang_nhap"
                    placeholder="Nhập tên đăng nhập"
                    value="<?= xu_ly_du_lieu($ten_dang_nhap) ?>"
                    maxlength="50"
                    required
                >

            </div>

            <div class="nhom_nhap">

                <label>Địa chỉ email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Nhập địa chỉ email"
                    value="<?= xu_ly_du_lieu($email) ?>"
                    maxlength="100"
                    required
                >

            </div>

            <div class="nhom_nhap">

                <label>Số điện thoại</label>

                <input
                    type="tel"
                    name="so_dien_thoai"
                    placeholder="Nhập số điện thoại"
                    value="<?= xu_ly_du_lieu($so_dien_thoai) ?>"
                    maxlength="15"
                    required
                >

            </div>

            <div class="nhom_nhap">

                <label>Mật khẩu</label>

                <input
                    type="password"
                    name="mat_khau"
                    placeholder="Nhập mật khẩu"
                    minlength="8"
                    required
                >

            </div>

            <div class="nhom_nhap">

                <label>Xác nhận mật khẩu</label>

                <input
                    type="password"
                    name="xac_nhan_mat_khau"
                    placeholder="Nhập lại mật khẩu"
                    minlength="8"
                    required
                >

            </div>

            <button type="submit" class="nut_dang_nhap">
                ĐĂNG KÝ TÀI KHOẢN
            </button>

        </form>

        <div class="lien_ket">

            Bạn đã có tài khoản?

            <a href="dang_nhap.php">Đăng nhập ngay</a>

        </div>

    </div>

</div>

</body>
</html>

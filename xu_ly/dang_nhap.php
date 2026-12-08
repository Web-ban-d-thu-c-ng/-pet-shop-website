
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

if (isset($_SESSION['nguoi_dung'])) {
    header("Location: /petshop/giao_dien_chinh/trang_chu.php");
exit;
}

$thong_bao_loi = "";
$ten_dang_nhap = "";


$thong_bao_thanh_cong = lay_thong_bao('thanh_cong');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    kiem_tra_ma_bao_mat();

    $ten_dang_nhap = trim($_POST['ten_dang_nhap'] ?? '');
    $mat_khau = $_POST['mat_khau'] ?? '';

    if ($ten_dang_nhap === '' || $mat_khau === '') {

        $thong_bao_loi = "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!";

    } else {

        try {

            
            $cau_lenh = "SELECT
                            Ma_Nguoi_Dung,
                            Ten_Dang_Nhap,
                            Mat_Khau,
                            Ho_Ten,
                            Email,
                            Vai_Tro,
                            CAST(Trang_Thai AS UNSIGNED) AS Trang_Thai
                         FROM NGUOI_DUNG
                         WHERE Ten_Dang_Nhap = :ten_dang_nhap
                         LIMIT 1";

            $truy_van = $ket_noi->prepare($cau_lenh);

            $truy_van->execute([
                ':ten_dang_nhap' => $ten_dang_nhap
            ]);

            $nguoi_dung = $truy_van->fetch();

         
            if (
                !$nguoi_dung ||
                !password_verify($mat_khau, $nguoi_dung['Mat_Khau'])
            ) {

                $thong_bao_loi = "Tên đăng nhập hoặc mật khẩu không chính xác!";

            } elseif ((int)$nguoi_dung['Trang_Thai'] !== 1) {

                $thong_bao_loi = "Tài khoản của bạn hiện đang bị khóa!";

            } else {

       
                session_regenerate_id(true);

             
                $_SESSION['nguoi_dung'] = [
                    'ma_nguoi_dung' => $nguoi_dung['Ma_Nguoi_Dung'],
                    'ten_dang_nhap' => $nguoi_dung['Ten_Dang_Nhap'],
                    'ho_ten' => $nguoi_dung['Ho_Ten'],
                    'email' => $nguoi_dung['Email'],
                    'vai_tro' => $nguoi_dung['Vai_Tro']
                ];

              // Tạo mã bảo mật mới
$_SESSION['ma_bao_mat'] = bin2hex(
    random_bytes(32)
);


$vai_tro = strtolower(
    trim($_SESSION['nguoi_dung']['vai_tro'] ?? '')
);

if (isset($_SESSION['nguoi_dung'])) {

    $vai_tro = strtolower(
        trim($_SESSION['nguoi_dung']['vai_tro'] ?? '')
    );

    if (in_array($vai_tro, ['admin', 'quantri'], true)) {

        header("Location: /petshop/quan_tri/trang_chu.php");

    } else {

        header("Location: /petshop/giao_dien_chinh/trang_chu.php");

    }

    exit;
}

exit;


            }

        } catch (PDOException $loi) {

            error_log($loi->getMessage());

            $thong_bao_loi = "Hệ thống đang gặp sự cố. Vui lòng thử lại!";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập | PetShop</title>

   <link rel="stylesheet" href="/petshop/css/giao_dien.css">

</head>

<body>

<div class="khung_dang_nhap">

    <div class="hop_dang_nhap">

        <div class="logo">

            <div class="bieu_tuong">🐾</div>

            <h1>Cửa hàng<span>Thú cưng</span></h1>

            <p>Người bạn đồng hành của thú cưng</p>

        </div>

        <div class="tieu_de">

            <h2>Chào mừng trở lại!</h2>

            <p>Đăng nhập để tiếp tục mua sắm cùng PetShop.</p>

        </div>

        <?php if ($thong_bao_thanh_cong): ?>

            <div class="thong_bao thanh_cong">
                <?= xu_ly_du_lieu($thong_bao_thanh_cong) ?>
            </div>

        <?php endif; ?>

        <?php if ($thong_bao_loi !== ""): ?>

            <div class="thong_bao loi">
                <?= xu_ly_du_lieu($thong_bao_loi) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="dang_nhap.php">

            <input
                type="hidden"
                name="ma_bao_mat"
                value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
            >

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

                <label>Mật khẩu</label>

                <input
                    type="password"
                    name="mat_khau"
                    placeholder="Nhập mật khẩu"
                    required
                >

            </div>

            <button type="submit" class="nut_dang_nhap">
                ĐĂNG NHẬP
            </button>

        </form>

        <div class="lien_ket">

            Bạn chưa có tài khoản?

            <a href="dang_ky.php">Đăng ký ngay</a>

        </div>

    </div>

</div>

</body>
</html>

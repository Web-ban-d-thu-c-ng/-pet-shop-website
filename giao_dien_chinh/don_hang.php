
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$trang_don_hang = '/petshop/giao_dien_chinh/don_hang.php';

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
// XỬ LÝ HỦY ĐƠN HÀNG NGAY TRONG FILE NÀY
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Kiểm tra mã bảo mật
    kiem_tra_ma_bao_mat();

    // Kiểm tra hành động
    $hanh_dong = $_POST['hanh_dong'] ?? '';

    if ($hanh_dong !== 'huy_don') {
        luu_thong_bao('loi', 'Yêu cầu không hợp lệ!');
        header('Location: ' . $trang_don_hang);
        exit;
    }

    // Lấy mã đơn hàng
    $ma_don_hang = filter_var(
        $_POST['ma_don_hang'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$ma_don_hang || $ma_don_hang <= 0) {

        luu_thong_bao(
            'loi',
            'Mã đơn hàng không hợp lệ!'
        );

        header('Location: ' . $trang_don_hang);
        exit;
    }

    try {

        // Bắt đầu giao dịch
        $ket_noi->beginTransaction();

        // Kiểm tra đơn hàng có thuộc người dùng không
        $sql = "SELECT
                    Ma_Don_Hang,
                    Trang_Thai
                FROM don_hang
                WHERE Ma_Don_Hang = :ma_don_hang
                  AND Ma_Nguoi_Dung = :ma_nguoi_dung
                LIMIT 1
                FOR UPDATE";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_don_hang' => $ma_don_hang,
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        $don_hang_can_huy = $stmt->fetch();

        if (!$don_hang_can_huy) {
            throw new RuntimeException(
                'Không tìm thấy đơn hàng hoặc bạn không có quyền hủy đơn này!'
            );
        }

        // Chỉ cho phép hủy khi đơn đang chờ xác nhận
        if ($don_hang_can_huy['Trang_Thai'] !== 'Cho_xac_nhan') {
            throw new RuntimeException(
                'Đơn hàng đã được xác nhận hoặc đang xử lý nên không thể hủy!'
            );
        }

        // Kiểm tra trạng thái vận chuyển nếu đã có bản ghi
        $sql = "SELECT Trang_Thai_Van_Chuyen
                FROM van_chuyen
                WHERE Ma_Don_Hang = :ma_don_hang
                LIMIT 1
                FOR UPDATE";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_don_hang' => $ma_don_hang
        ]);

        $van_chuyen = $stmt->fetch();

        if (
            $van_chuyen &&
            $van_chuyen['Trang_Thai_Van_Chuyen'] !== 'Cho_xac_nhan'
        ) {
            throw new RuntimeException(
                'Đơn hàng đã được chuyển sang giai đoạn vận chuyển nên không thể hủy!'
            );
        }

        // Cập nhật trạng thái đơn hàng
        $sql = "UPDATE don_hang
                SET Trang_Thai = 'Da_huy'
                WHERE Ma_Don_Hang = :ma_don_hang
                  AND Ma_Nguoi_Dung = :ma_nguoi_dung
                  AND Trang_Thai = 'Cho_xac_nhan'";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_don_hang' => $ma_don_hang,
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Không thể hủy đơn hàng. Vui lòng thử lại!'
            );
        }

        // Cập nhật trạng thái vận chuyển nếu đã có
        $sql = "UPDATE van_chuyen
                SET Trang_Thai_Van_Chuyen = 'Da_huy'
                WHERE Ma_Don_Hang = :ma_don_hang
                  AND Trang_Thai_Van_Chuyen = 'Cho_xac_nhan'";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_don_hang' => $ma_don_hang
        ]);

        // Hoàn thành giao dịch
        $ket_noi->commit();

        // Lưu thông báo thành công
        luu_thong_bao(
            'thanh_cong',
            'Đã hủy đơn hàng #' . $ma_don_hang . ' thành công!'
        );

        // QUAY LẠI TRANG ĐƠN HÀNG
        header('Location: ' . $trang_don_hang);
        exit;

    } catch (Throwable $loi) {

        // Hủy giao dịch nếu có lỗi
        if ($ket_noi->inTransaction()) {
            $ket_noi->rollBack();
        }

        error_log($loi->getMessage());

        if ($loi instanceof PDOException) {
            $thong_bao = 'Hệ thống đang gặp sự cố. Vui lòng thử lại!';
        } else {
            $thong_bao = $loi->getMessage();
        }

        luu_thong_bao('loi', $thong_bao);

        // Có lỗi cũng quay lại danh sách đơn hàng
        header('Location: ' . $trang_don_hang);
        exit;
    }
}

// ========================================
// LẤY THÔNG BÁO
// ========================================
$thong_bao_thanh_cong = lay_thong_bao('thanh_cong');
$thong_bao_loi = lay_thong_bao('loi');

// ========================================
// DANH SÁCH TRẠNG THÁI
// ========================================
$trang_thai_text = [
    'Cho_xac_nhan' => 'Chờ xác nhận',
    'Da_xac_nhan' => 'Đã xác nhận',
    'Dang_chuan_bi' => 'Đang chuẩn bị hàng',
    'Dang_giao' => 'Đang giao hàng',
    'Da_giao' => 'Đã giao thành công',
    'Da_huy' => 'Đã hủy'
];

// ========================================
// LẤY DANH SÁCH ĐƠN HÀNG
// ========================================
$don_hang = [];

try {

    $sql = "SELECT
                dh.Ma_Don_Hang,
                dh.Ngay_Dat,
                dh.Tong_Thanh_Toan,
                dh.Trang_Thai,
                vc.Don_Vi_Van_Chuyen,
                vc.Ma_Van_Don,
                vc.Trang_Thai_Van_Chuyen
            FROM don_hang dh
            LEFT JOIN van_chuyen vc
                ON vc.Ma_Don_Hang = dh.Ma_Don_Hang
            WHERE dh.Ma_Nguoi_Dung = :ma_nguoi_dung
            ORDER BY dh.Ngay_Dat DESC";

    $stmt = $ket_noi->prepare($sql);

    $stmt->execute([
        ':ma_nguoi_dung' => $ma_nguoi_dung
    ]);

    $don_hang = $stmt->fetchAll();

} catch (PDOException $loi) {

    error_log($loi->getMessage());

    $thong_bao_loi = 'Không thể tải danh sách đơn hàng. Vui lòng thử lại!';
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Đơn hàng của tôi | PET PLANET</title>

    <link rel="stylesheet"
          href="/petshop/css/giao_dien.css">

    <style>

        .page_don_hang {
            max-width: 1050px;
            margin: 35px auto;
            padding: 20px;
        }

        .tieu_de_don_hang {
            color: #38291f;
            margin-bottom: 20px;
        }

        .lien_ket_don_hang {
            margin-bottom: 25px;
        }

        .lien_ket_don_hang a {
            color: #d98228;
            text-decoration: none;
            margin-right: 15px;
        }

        .the_don_hang {
            background: #ffffff;
            border: 1px solid #eee2d4;
            border-radius: 14px;
            padding: 22px;
            margin: 18px 0;
            box-shadow: 0 5px 15px #00000008;
        }

        .dau_don_hang,
        .cuoi_don_hang {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .dau_don_hang {
            margin-bottom: 15px;
        }

        .ma_don_hang {
            font-size: 20px;
            color: #38291f;
            font-weight: bold;
        }

        .ngay_dat {
            color: #887565;
            font-size: 14px;
        }

        .trang_thai_don_hang {
            display: inline-block;
            background: #fff1df;
            color: #a85c12;
            border-radius: 20px;
            padding: 7px 14px;
            font-weight: bold;
            margin: 10px 0;
        }

        .trang_thai_don_hang.da_huy {
            background: #fff0ed;
            color: #c0392b;
        }

        .trang_thai_don_hang.da_giao {
            background: #eaf8ef;
            color: #25834b;
        }

        .thong_tin_van_chuyen {
            line-height: 1.9;
            color: #66584b;
            margin: 10px 0 18px;
        }

        .cuoi_don_hang {
            border-top: 1px solid #eee2d4;
            padding-top: 17px;
            margin-top: 15px;
        }

        .tong_thanh_toan {
            color: #df8125;
            font-size: 19px;
            font-weight: bold;
        }

        .nhom_nut_don_hang {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .nut_chi_tiet {
            display: inline-block;
            padding: 11px 16px;
            background: #f39632;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: .3s;
        }

        .nut_chi_tiet:hover {
            background: #d97b1e;
        }

        .nut_huy_don {
            padding: 11px 16px;
            background: #fff0ed;
            color: #c0392b;
            border: 1px solid #f1c4bd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .nut_huy_don:hover {
            background: #c0392b;
            color: white;
        }

        .ghi_chu_huy {
            color: #a09488;
            font-size: 13px;
            margin-top: 12px;
        }

        .thong_bao {
            padding: 14px 18px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .thong_bao.thanh_cong {
            background: #eaf8ef;
            color: #25834b;
            border: 1px solid #c8ecd3;
        }

        .thong_bao.loi {
            background: #fff0ed;
            color: #c0392b;
            border: 1px solid #ffd4cc;
        }

        .don_hang_trong {
            background: #ffffff;
            padding: 45px 20px;
            border-radius: 14px;
            border: 1px solid #eee2d4;
            text-align: center;
        }

        .don_hang_trong h2 {
            margin-bottom: 12px;
            color: #38291f;
        }

        .don_hang_trong p {
            color: #887565;
            margin-bottom: 20px;
        }

        .nut_mua_sam {
            display: inline-block;
            padding: 12px 20px;
            background: #f39632;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        @media(max-width: 600px) {

            .page_don_hang {
                margin: 15px auto;
                padding: 12px;
            }

            .the_don_hang {
                padding: 16px;
            }

            .cuoi_don_hang {
                align-items: flex-start;
                flex-direction: column;
            }

            .nhom_nut_don_hang {
                width: 100%;
            }

            .nhom_nut_don_hang a,
            .nhom_nut_don_hang button {
                flex: 1;
                text-align: center;
            }
        }

    </style>

</head>

<body>

<main class="page_don_hang">

    <h1 class="tieu_de_don_hang">
        📦 Đơn hàng của tôi
    </h1>

    <div class="lien_ket_don_hang">

        <a href="/petshop/giao_dien_chinh/trang_chu.php">
            ← Trang chủ
        </a>

        <a href="/petshop/giao_dien_chinh/gio_hang.php">
            Giỏ hàng
        </a>

    </div>

    <!-- THÔNG BÁO THÀNH CÔNG -->
    <?php if ($thong_bao_thanh_cong): ?>

        <div class="thong_bao thanh_cong">
            ✓ <?= xu_ly_du_lieu($thong_bao_thanh_cong) ?>
        </div>

    <?php endif; ?>

    <!-- THÔNG BÁO LỖI -->
    <?php if ($thong_bao_loi): ?>

        <div class="thong_bao loi">
            ! <?= xu_ly_du_lieu($thong_bao_loi) ?>
        </div>

    <?php endif; ?>

    <?php if (empty($don_hang)): ?>

        <div class="don_hang_trong">

            <h2>Bạn chưa có đơn hàng</h2>

            <p>
                Hãy khám phá các sản phẩm dành cho thú cưng
                tại PET PLANET nhé!
            </p>

            <a class="nut_mua_sam"
               href="/petshop/giao_dien_chinh/san_pham.php">
                Mua sắm ngay
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($don_hang as $dh): ?>

            <?php

            $trang_thai = $dh['Trang_Thai_Van_Chuyen']
                ?: $dh['Trang_Thai'];

            // Chỉ hủy khi đơn đang chờ xác nhận
            $co_the_huy = (
                $dh['Trang_Thai'] === 'Cho_xac_nhan' &&
                (
                    $dh['Trang_Thai_Van_Chuyen'] === null ||
                    $dh['Trang_Thai_Van_Chuyen'] === 'Cho_xac_nhan'
                )
            );

            $class_trang_thai = '';

            if ($trang_thai === 'Da_huy') {
                $class_trang_thai = 'da_huy';
            } elseif ($trang_thai === 'Da_giao') {
                $class_trang_thai = 'da_giao';
            }

            ?>

            <section class="the_don_hang">

                <div class="dau_don_hang">

                    <strong class="ma_don_hang">
                        Đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?>
                    </strong>

                    <span class="ngay_dat">
                        <?= xu_ly_du_lieu(
                            date('d/m/Y H:i', strtotime($dh['Ngay_Dat']))
                        ) ?>
                    </span>

                </div>

                <p>
                    Trạng thái:

                    <span class="trang_thai_don_hang <?= $class_trang_thai ?>">

                        <?= xu_ly_du_lieu(
                            $trang_thai_text[$trang_thai] ?? $trang_thai
                        ) ?>

                    </span>
                </p>

                <div class="thong_tin_van_chuyen">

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

                </div>

                <div class="cuoi_don_hang">

                    <strong class="tong_thanh_toan">

                        Tổng thanh toán:

                        <?= number_format(
                            (float)$dh['Tong_Thanh_Toan'],
                            0,
                            ',',
                            '.'
                        ) ?>đ

                    </strong>

                    <div class="nhom_nut_don_hang">

                        <!-- XEM CHI TIẾT -->
                        <a
                            class="nut_chi_tiet"
                            href="/petshop/giao_dien_chinh/chi_tiet_don_hang.php?ma_don_hang=<?= (int)$dh['Ma_Don_Hang'] ?>"
                        >
                            Xem chi tiết
                        </a>

                        <!-- HỦY ĐƠN HÀNG -->
                        <?php if ($co_the_huy): ?>

                            <form
                                method="POST"
                                action="/petshop/giao_dien_chinh/don_hang.php"
                                onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng #<?= (int)$dh['Ma_Don_Hang'] ?> không?');"
                            >

                                <input
                                    type="hidden"
                                    name="ma_bao_mat"
                                    value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="hanh_dong"
                                    value="huy_don"
                                >

                                <input
                                    type="hidden"
                                    name="ma_don_hang"
                                    value="<?= (int)$dh['Ma_Don_Hang'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="nut_huy_don"
                                >
                                    ✕ Hủy đơn hàng
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

                <?php if (
                    !$co_the_huy &&
                    !in_array($trang_thai, ['Da_huy', 'Da_giao'], true)
                ): ?>

                    <p class="ghi_chu_huy">
                        Đơn hàng đã được xác nhận hoặc đang vận chuyển,
                        bạn không thể hủy trực tiếp.
                    </p>

                <?php endif; ?>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

</body>
</html>

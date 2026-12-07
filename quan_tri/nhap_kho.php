<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

$thong_bao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $ma_kho = (int)($_POST['ma_kho'] ?? 0);

    $so_luong = (int)($_POST['so_luong'] ?? 0);

    $ghi_chu = trim(
        $_POST['ghi_chu'] ?? ''
    );

    if (
        $ma_kho > 0 &&
        $so_luong > 0
    ) {

        try {

            $ket_noi->beginTransaction();

            $stmt = $ket_noi->prepare("
            UPDATE KHO
            SET So_Luong_Ton =
                So_Luong_Ton + ?
            WHERE Ma_Kho = ?
            ");

            $stmt->execute([
                $so_luong,
                $ma_kho
            ]);

            $stmt = $ket_noi->prepare("
            INSERT INTO GIAO_DICH_KHO
            (
                Ma_Kho,
                Loai_Giao_Dich,
                So_Luong,
                Thoi_Gian,
                Ghi_Chu
            )
            VALUES
            (
                ?,
                'NHAP',
                ?,
                NOW(),
                ?
            )
            ");

            $stmt->execute([
                $ma_kho,
                $so_luong,
                $ghi_chu
            ]);

            $ket_noi->commit();

            $thong_bao =
            "Nhập kho thành công.";

        } catch (Exception $e) {

            $ket_noi->rollBack();

            $thong_bao =
            "Có lỗi xảy ra.";
        }
    }
}

$danh_sach_kho =
$ket_noi
->query("
SELECT

k.Ma_Kho,
sp.Ten_San_Pham

FROM KHO k

INNER JOIN SAN_PHAM sp
ON sp.Ma_San_Pham =
k.Ma_San_Pham

ORDER BY
sp.Ten_San_Pham ASC
")
->fetchAll();

?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>

Nhập kho

</title>

<link
rel="stylesheet"
href="../css/admin.css">

</head>

<body>

<div class="wrapper">

    <!-- MENU -->

    <div class="menu">

        <div class="menu-box">

            <div class="menu-title">

                Danh mục

            </div>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="san_pham.php">
                Sản phẩm
            </a>

            <a href="danh_muc.php">
                Danh mục
            </a>

            <a href="kho.php">
                Kho hàng
            </a>

            <a
            href="nhap_kho.php"
            class="active">

                Nhập kho

            </a>

            <a href="xuat_kho.php">
                Xuất kho
            </a>

            <a href="giao_dich_kho.php">
                Giao dịch kho
            </a>

            <a href="don_hang.php">
                Đơn hàng
            </a>

            <a href="../giao_dien_chinh/trang_chu.php">

                Trang chủ website

            </a>

        </div>

    </div>

    <!-- CONTENT -->

    <div class="content">

        <div class="page-title">

            <h1>

                Nhập kho

            </h1>

            <p>

                Cập nhật số lượng sản phẩm trong kho

            </p>

        </div>

        <div class="form-box">

            <?php if($thong_bao != ''): ?>

                <div class="alert-success">

                    <?= $thong_bao ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">

                    <label>

                        Sản phẩm

                    </label>

                    <select
                        name="ma_kho"
                        required>

                        <option value="">

                            Chọn sản phẩm

                        </option>

                        <?php
                        foreach(
                        $danh_sach_kho
                        as $sp
                        ):
                        ?>

                        <option
                        value="<?= $sp['Ma_Kho'] ?>">

                            <?= htmlspecialchars(
                            $sp['Ten_San_Pham']
                            ) ?>

                        </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>

                        Số lượng nhập

                    </label>

                    <input
                        type="number"
                        min="1"
                        name="so_luong"
                        required>

                </div>

                <div class="form-group">

                    <label>

                        Ghi chú

                    </label>

                    <textarea
                        name="ghi_chu"
                        rows="4">

                    </textarea>

                </div>

                <button
                    class="btn-primary"
                    type="submit">

                    Lưu phiếu nhập

                </button>

            </form>

        </div>

    </div>

</div>

</body>

</html>

<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

$trang_dang_nhap = '/petshop/giao_dien_chinh/dang_nhap.php';
$trang_xu_ly = '/petshop/xu_ly/xu_ly_gio_hang.php';

// ==============================
// HÀM TRẢ KẾT QUẢ AJAX
// ==============================
function tra_ve_json($thanh_cong, $thong_bao, $du_lieu = [], $ma_http = 200)
{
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

// ==============================
// XỬ LÝ AJAX TĂNG GIẢM SỐ LƯỢNG
// ==============================
$la_ajax = (
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
);

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $la_ajax &&
    ($_POST['hanh_dong'] ?? '') === 'cap_nhat'
) {

    if ($ma_nguoi_dung <= 0) {
        tra_ve_json(
            false,
            'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại!',
            [],
            401
        );
    }

    // Kiểm tra CSRF
    $ma_bao_mat = $_POST['ma_bao_mat'] ?? '';

    if (
        !is_string($ma_bao_mat) ||
        empty($_SESSION['ma_bao_mat']) ||
        !hash_equals($_SESSION['ma_bao_mat'], $ma_bao_mat)
    ) {
        tra_ve_json(
            false,
            'Mã bảo mật không hợp lệ. Vui lòng tải lại trang!',
            [],
            403
        );
    }

    $ma_chi_tiet = filter_var(
        $_POST['ma_chi_tiet'] ?? null,
        FILTER_VALIDATE_INT
    );

    $so_luong = filter_var(
        $_POST['so_luong'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$ma_chi_tiet || $ma_chi_tiet <= 0) {
        tra_ve_json(false, 'Sản phẩm không hợp lệ!', [], 400);
    }

    if ($so_luong === false || $so_luong < 1 || $so_luong > 99) {
        tra_ve_json(
            false,
            'Số lượng phải từ 1 đến 99!',
            [],
            400
        );
    }

    try {

        $ket_noi->beginTransaction();

        // Chỉ cập nhật sản phẩm thuộc giỏ hàng người đang đăng nhập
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

        // Đọc lại dữ liệu đã lưu
        $sql = "SELECT
                    ct.So_Luong,
                    sp.Gia_Ban
                FROM chi_tiet_gio_hang ct
                INNER JOIN gio_hang gh
                    ON ct.Ma_Gio_Hang = gh.Ma_Gio_Hang
                INNER JOIN san_pham sp
                    ON ct.Ma_San_Pham = sp.Ma_San_Pham
                WHERE ct.Ma_Chi_Tiet_Gio_Hang = :ma_chi_tiet
                  AND gh.Ma_Nguoi_Dung = :ma_nguoi_dung
                LIMIT 1";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_chi_tiet' => $ma_chi_tiet,
            ':ma_nguoi_dung' => $ma_nguoi_dung
        ]);

        $san_pham = $stmt->fetch();

        if (!$san_pham) {
            throw new Exception(
                'Không tìm thấy sản phẩm trong giỏ hàng!'
            );
        }

        $ket_noi->commit();

        tra_ve_json(
            true,
            'Cập nhật số lượng thành công!',
            [
                'so_luong' => (int)$san_pham['So_Luong'],
                'gia_ban' => (float)$san_pham['Gia_Ban']
            ]
        );

    } catch (Throwable $loi) {

        if ($ket_noi->inTransaction()) {
            $ket_noi->rollBack();
        }

        error_log($loi->getMessage());

        tra_ve_json(
            false,
            $loi instanceof PDOException
                ? 'Không thể cập nhật giỏ hàng. Vui lòng thử lại!'
                : $loi->getMessage(),
            [],
            400
        );
    }
}

// ==============================
// KIỂM TRA ĐĂNG NHẬP
// ==============================
if ($ma_nguoi_dung <= 0) {
    header("Location: " . $trang_dang_nhap);
    exit;
}

// ==============================
// LẤY THÔNG BÁO
// ==============================
$thong_bao_thanh_cong = lay_thong_bao('thanh_cong');
$thong_bao_loi = lay_thong_bao('loi');

// ==============================
// LẤY GIỎ HÀNG
// ==============================
$danh_sach_gio_hang = [];
$tong_tien = 0;
$tong_so_luong = 0;

try {

    $sql = "SELECT Ma_Gio_Hang
            FROM gio_hang
            WHERE Ma_Nguoi_Dung = :ma_nguoi_dung
            LIMIT 1";

    $stmt = $ket_noi->prepare($sql);

    $stmt->execute([
        ':ma_nguoi_dung' => $ma_nguoi_dung
    ]);

    $gio_hang = $stmt->fetch();

    if ($gio_hang) {

        $ma_gio_hang = (int)$gio_hang['Ma_Gio_Hang'];

        $sql = "SELECT
                    ct.Ma_Chi_Tiet_Gio_Hang,
                    ct.So_Luong,
                    sp.Ma_San_Pham,
                    sp.Ten_San_Pham,
                    sp.Gia_Ban,
                    sp.Hinh_Anh,
                    CAST(sp.Trang_Thai AS UNSIGNED) AS Trang_Thai
                FROM chi_tiet_gio_hang ct
                INNER JOIN san_pham sp
                    ON ct.Ma_San_Pham = sp.Ma_San_Pham
                WHERE ct.Ma_Gio_Hang = :ma_gio_hang
                ORDER BY ct.Ma_Chi_Tiet_Gio_Hang DESC";

        $stmt = $ket_noi->prepare($sql);

        $stmt->execute([
            ':ma_gio_hang' => $ma_gio_hang
        ]);

        $danh_sach_gio_hang = $stmt->fetchAll();

        foreach ($danh_sach_gio_hang as $san_pham) {

            $tong_tien +=
                (float)$san_pham['Gia_Ban'] *
                (int)$san_pham['So_Luong'];

            $tong_so_luong += (int)$san_pham['So_Luong'];
        }
    }

} catch (PDOException $loi) {

    error_log($loi->getMessage());

    $thong_bao_loi = 'Không thể tải giỏ hàng. Vui lòng thử lại!';
}

// ==============================
// XỬ LÝ ĐƯỜNG DẪN ẢNH
// ==============================
function lay_anh_gio_hang($hinh_anh)
{
    $hinh_anh = trim((string)$hinh_anh);

    if ($hinh_anh === '') {
        return '/petshop/img/no-image.png';
    }

    if (preg_match('/^https?:\/\//i', $hinh_anh)) {
        return $hinh_anh;
    }

    return '/petshop/img/' . rawurlencode(basename($hinh_anh));
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Giỏ hàng | PET PLANET</title>

    <meta name="ma-bao-mat"
          content="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>">

    <link rel="stylesheet" href="/petshop/css/giao_dien.css">
    <link rel="stylesheet" href="/petshop/css/gio_hang.css">

    <style>
        .thong_bao_gio_hang {
            padding: 14px 18px;
            margin-bottom: 20px;
            border-radius: 10px;
        }

        .thong_bao_gio_hang.thanh_cong {
            background: #e8f7e9;
            color: #26743a;
            border: 1px solid #b9e5c0;
        }

        .thong_bao_gio_hang.loi {
            background: #fff0ed;
            color: #b42318;
            border: 1px solid #f2c2ba;
        }

        .thong_tin_gio_hang {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .khu_vuc_so_luong {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0;
        }

        .bo_dieu_chinh_so_luong {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fff8ef;
            border: 1px solid #f0d7ba;
            border-radius: 10px;
            padding: 5px 8px;
        }

        .nut_dieu_chinh {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 7px;
            background: #f39632;
            color: white;
            font-size: 23px;
            font-weight: bold;
            cursor: pointer;
        }

        .nut_dieu_chinh:hover:not(:disabled) {
            background: #d97b1e;
        }

        .nut_dieu_chinh:disabled {
            background: #d8cfc5;
            cursor: not-allowed;
        }

        .so_luong_hien_tai {
            min-width: 25px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
        }

        .dong_thanh_tien {
            margin: 15px 0;
            font-size: 17px;
        }

        .thanh_tien_san_pham {
            color: #df8125;
            font-size: 20px;
            font-weight: bold;
        }

        .nut_xoa {
            margin-top: 10px;
            padding: 10px 15px;
            background: #fff0ed;
            color: #c0392b;
            border: 1px solid #f1c4bd;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
        }

        .nut_xoa:hover {
            background: #fce0db;
        }

        .tong_ket_gio_hang {
            max-width: 450px;
            margin: 30px 0 0 auto;
            padding: 25px;
            background: white;
            border: 1px solid #eee2d4;
            border-radius: 15px;
        }

        .dong_tong_tien {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .tong_tien_gio_hang {
            color: #df8125;
            font-size: 27px;
            font-weight: bold;
        }

        .gio_hang_trong {
            text-align: center;
            background: white;
            border: 1px solid #eee2d4;
            border-radius: 18px;
            padding: 55px 20px;
        }

        .bieu_tuong_trong {
            font-size: 65px;
            margin-bottom: 15px;
        }

        .gio_hang_trong p {
            color: #887565;
            margin-bottom: 25px;
        }

        @media(max-width: 600px) {
            .tong_ket_gio_hang {
                max-width: 100%;
            }
        }
    </style>

</head>

<body>

<header class="thanh_cua_hang">

    <a href="/petshop/giao_dien_chinh/trang_chu.php"
       class="ten_cua_hang">
        PET PLANET
    </a>

    <nav>
        <a href="/petshop/giao_dien_chinh/trang_chu.php">Trang chủ</a>
        <a href="/petshop/giao_dien_chinh/san_pham.php">Sản phẩm</a>
        <a href="/petshop/giao_dien_chinh/gio_hang.php">Giỏ hàng</a>
    </nav>

</header>

<main class="khung_cua_hang">

    <div class="tieu_de_cua_hang">
        <h1>Giỏ hàng của bạn</h1>
        <p>Kiểm tra những sản phẩm bạn đã chọn tại PET PLANET.</p>
    </div>

    <?php if ($thong_bao_thanh_cong): ?>
        <div class="thong_bao_gio_hang thanh_cong">
            <?= xu_ly_du_lieu($thong_bao_thanh_cong) ?>
        </div>
    <?php endif; ?>

    <?php if ($thong_bao_loi): ?>
        <div class="thong_bao_gio_hang loi">
            <?= xu_ly_du_lieu($thong_bao_loi) ?>
        </div>
    <?php endif; ?>

    <div id="thong_bao_ajax"
         class="thong_bao_gio_hang"
         hidden>
    </div>

    <?php if (empty($danh_sach_gio_hang)): ?>

        <div class="gio_hang_trong">
            <div class="bieu_tuong_trong">🛒</div>
            <h2>Giỏ hàng đang trống</h2>
            <p>Bạn chưa có sản phẩm nào trong giỏ hàng.</p>

            <a href="/petshop/giao_dien_chinh/san_pham.php"
               class="nut_mua_hang">
                Tiếp tục mua sắm
            </a>
        </div>

    <?php else: ?>

        <div class="thong_tin_gio_hang">

            <p>
                Bạn đang có
                <strong id="so_luong_dau_trang">
                    <?= $tong_so_luong ?>
                </strong>
                sản phẩm trong giỏ hàng.
            </p>

            <a href="/petshop/giao_dien_chinh/san_pham.php"
               class="nut_mua_hang">
                Tiếp tục mua sắm
            </a>

        </div>

        <div class="luoi_san_pham">

            <?php foreach ($danh_sach_gio_hang as $san_pham): ?>

                <?php
                    $ma_chi_tiet = (int)$san_pham['Ma_Chi_Tiet_Gio_Hang'];
                    $so_luong = (int)$san_pham['So_Luong'];
                    $gia_ban = (float)$san_pham['Gia_Ban'];

                    $thanh_tien = $gia_ban * $so_luong;

                    $anh_san_pham = lay_anh_gio_hang(
                        $san_pham['Hinh_Anh']
                    );
                ?>

                <div class="the_san_pham"
                     data-ma-chi-tiet="<?= $ma_chi_tiet ?>"
                     data-gia="<?= xu_ly_du_lieu($gia_ban) ?>"
                     data-so-luong="<?= $so_luong ?>">

                    <img
                        src="<?= xu_ly_du_lieu($anh_san_pham) ?>"
                        alt="<?= xu_ly_du_lieu($san_pham['Ten_San_Pham']) ?>"
                        class="anh_san_pham"
                        onerror="this.onerror=null;this.src='/petshop/img/no-image.png';"
                    >

                    <div class="thong_tin_san_pham">

                        <h3>
                            <?= xu_ly_du_lieu($san_pham['Ten_San_Pham']) ?>
                        </h3>

                        <p>
                            Mã sản phẩm:
                            <?= (int)$san_pham['Ma_San_Pham'] ?>
                        </p>

                        <div class="gia_san_pham">
                            <?= number_format($gia_ban, 0, ',', '.') ?>đ
                        </div>

                        <div class="khu_vuc_so_luong">

                            <span>Số lượng:</span>

                            <div class="bo_dieu_chinh_so_luong">

                                <button
                                    type="button"
                                    class="nut_dieu_chinh"
                                    data-thay-doi="-1"
                                    aria-label="Giảm số lượng"
                                >−</button>

                                <span class="so_luong_hien_tai">
                                    <?= $so_luong ?>
                                </span>

                                <button
                                    type="button"
                                    class="nut_dieu_chinh"
                                    data-thay-doi="1"
                                    aria-label="Tăng số lượng"
                                >+</button>

                            </div>

                        </div>

                        <p class="dong_thanh_tien">
                            Thành tiền:
                            <strong class="thanh_tien_san_pham">
                                <?= number_format($thanh_tien, 0, ',', '.') ?>đ
                            </strong>
                        </p>

                        <?php if ((int)$san_pham['Trang_Thai'] !== 1): ?>
                            <p style="color:#c0392b;">
                                Sản phẩm hiện không còn kinh doanh.
                            </p>
                        <?php endif; ?>

                        <!-- Xóa sản phẩm vẫn dùng file xử lý cũ -->
                        <form
                            method="POST"
                            action="<?= $trang_xu_ly ?>"
                            onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?');"
                        >

                            <input
                                type="hidden"
                                name="ma_bao_mat"
                                value="<?= xu_ly_du_lieu(tao_ma_bao_mat()) ?>"
                            >

                            <input
                                type="hidden"
                                name="hanh_dong"
                                value="xoa"
                            >

                            <input
                                type="hidden"
                                name="ma_chi_tiet"
                                value="<?= $ma_chi_tiet ?>"
                            >

                            <button type="submit" class="nut_xoa">
                                Xóa sản phẩm
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="tong_ket_gio_hang">

            <div class="dong_tong_tien">
                <span>Tổng số lượng:</span>

                <strong id="tong_so_luong">
                    <?= $tong_so_luong ?>
                </strong>
            </div>

            <div class="dong_tong_tien">
                <span>Tổng thanh toán:</span>

                <span class="tong_tien_gio_hang"
                      id="tong_tien_gio_hang">
                    <?= number_format($tong_tien, 0, ',', '.') ?>đ
                </span>
            </div>
                <a href="/petshop/giao_dien_chinh/dat_hang.php"
                    class="nut_mua_hang"
                    style="display:block; text-align:center; margin-top:20px;">
                    ĐẶT HÀNG NGAY
                </a>
        </div>

    <?php endif; ?>

</main>

<script>
(function () {

    const maBaoMat = document.querySelector(
        'meta[name="ma-bao-mat"]'
    )?.content;

    const dinhDangTien = new Intl.NumberFormat('vi-VN', {
        maximumFractionDigits: 0
    });

    const thongBao = document.getElementById('thong_bao_ajax');

    // Hiển thị thông báo
    function hienThiThongBao(noiDung, thanhCong = false) {

        if (!thongBao) return;

        thongBao.hidden = false;
        thongBao.textContent = noiDung;

        thongBao.className = thanhCong
            ? 'thong_bao_gio_hang thanh_cong'
            : 'thong_bao_gio_hang loi';
    }

    // Cập nhật trạng thái nút
    function capNhatNut(card) {

        const soLuong = Number(card.dataset.soLuong);

        const nutGiam = card.querySelector(
            '[data-thay-doi="-1"]'
        );

        const nutTang = card.querySelector(
            '[data-thay-doi="1"]'
        );

        if (nutGiam) {
            nutGiam.disabled = soLuong <= 1;
        }

        if (nutTang) {
            nutTang.disabled = soLuong >= 99;
        }
    }

    // Tính toán tổng tiền
    function tinhLaiTongTien() {

        const danhSach = document.querySelectorAll(
            '.the_san_pham[data-ma-chi-tiet]'
        );

        let tongTien = 0;
        let tongSoLuong = 0;

        danhSach.forEach(card => {

            const gia = Number(card.dataset.gia);
            const soLuong = Number(card.dataset.soLuong);

            const thanhTien = gia * soLuong;

            tongTien += thanhTien;
            tongSoLuong += soLuong;

            const oThanhTien = card.querySelector(
                '.thanh_tien_san_pham'
            );

            if (oThanhTien) {
                oThanhTien.textContent =
                    dinhDangTien.format(thanhTien) + 'đ';
            }

            const oSoLuong = card.querySelector(
                '.so_luong_hien_tai'
            );

            if (oSoLuong) {
                oSoLuong.textContent = soLuong;
            }

            capNhatNut(card);
        });

        const oTongTien = document.getElementById(
            'tong_tien_gio_hang'
        );

        const oTongSoLuong = document.getElementById(
            'tong_so_luong'
        );

        const oSoLuongDauTrang = document.getElementById(
            'so_luong_dau_trang'
        );

        if (oTongTien) {
            oTongTien.textContent =
                dinhDangTien.format(tongTien) + 'đ';
        }

        if (oTongSoLuong) {
            oTongSoLuong.textContent = tongSoLuong;
        }

        if (oSoLuongDauTrang) {
            oSoLuongDauTrang.textContent = tongSoLuong;
        }
    }

    // Khởi tạo nút
    document.querySelectorAll(
        '.the_san_pham[data-ma-chi-tiet]'
    ).forEach(capNhatNut);

    // Xử lý nút cộng trừ
    document.addEventListener('click', async function (event) {

        const nut = event.target.closest('.nut_dieu_chinh');

        if (!nut) return;

        const card = nut.closest('.the_san_pham');

        if (!card || !maBaoMat) return;

        if (card.dataset.dangCapNhat === '1') {
            return;
        }

        const soLuongCu = Number(card.dataset.soLuong);
        const thayDoi = Number(nut.dataset.thayDoi);

        const soLuongMoi = Math.max(
            1,
            Math.min(99, soLuongCu + thayDoi)
        );

        if (soLuongMoi === soLuongCu) return;

        const cacNut = card.querySelectorAll(
            '.nut_dieu_chinh'
        );

        card.dataset.dangCapNhat = '1';

        cacNut.forEach(button => {
            button.disabled = true;
        });

        // Hiển thị số lượng và tiền mới ngay lập tức
        card.dataset.soLuong = String(soLuongMoi);

        tinhLaiTongTien();

        try {

            const duLieu = new FormData();

            duLieu.append('ma_bao_mat', maBaoMat);
            duLieu.append('hanh_dong', 'cap_nhat');

            duLieu.append(
                'ma_chi_tiet',
                card.dataset.maChiTiet
            );

            duLieu.append('so_luong', soLuongMoi);

            const phanHoi = await fetch(
                window.location.pathname,
                {
                    method: 'POST',
                    body: duLieu,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            const ketQua = await phanHoi.json();

            if (!phanHoi.ok || !ketQua.thanh_cong) {
                throw new Error(
                    ketQua.thong_bao || 'Không thể cập nhật số lượng!'
                );
            }

            // Nhận dữ liệu thực tế từ database
            card.dataset.soLuong = String(ketQua.so_luong);
            card.dataset.gia = String(ketQua.gia_ban);

            tinhLaiTongTien();

            hienThiThongBao(
                'Đã cập nhật số lượng sản phẩm thành công!',
                true
            );

        } catch (loi) {

            // Khôi phục số lượng khi lưu thất bại
            card.dataset.soLuong = String(soLuongCu);

            tinhLaiTongTien();

            hienThiThongBao(
                loi.message || 'Có lỗi xảy ra. Vui lòng thử lại!'
            );

        } finally {

            card.dataset.dangCapNhat = '0';

            cacNut.forEach(button => {
                button.disabled = false;
            });

            capNhatNut(card);
        }

    });

    tinhLaiTongTien();

})();
</script>

</body>
</html>

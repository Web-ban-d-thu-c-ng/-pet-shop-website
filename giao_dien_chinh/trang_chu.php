
<?php
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

$da_dang_nhap = isset($_SESSION['nguoi_dung']);
$nguoi_dung = $da_dang_nhap ? $_SESSION['nguoi_dung'] : null;



$danh_sach_thu_cung = [
    [
        'ma_loai' => 'cho',
        'ten' => 'Dành cho chó',
        'hinh_anh' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?w=600&fit=crop',
        'mo_ta' => 'Chăm sóc người bạn trung thành'
    ],
    [
        'ma_loai' => 'meo',
        'ten' => 'Dành cho mèo',
        'hinh_anh' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=600&fit=crop',
        'mo_ta' => 'Yêu thương những bé mèo'
    ],
    [
        'ma_loai' => 'chuot',
        'ten' => 'Chuột cảnh',
        'hinh_anh' => 'https://images.unsplash.com/photo-1425082661705-1834bfd09dca?w=600&fit=crop',
        'mo_ta' => 'Chăm sóc những bạn nhỏ'
    ],
 [
    'ma_loai' => 'bo_sat',
    'ten' => 'Bò sát cảnh',
    'hinh_anh' => 'https://images.pexels.com/photos/2364787/pexels-photo-2364787.jpeg?auto=compress&cs=tinysrgb&w=600',
    'mo_ta' => 'Khám phá thế giới độc đáo'
],
    [
        'ma_loai' => 'chim',
        'ten' => 'Chim cảnh',
        'hinh_anh' => 'https://images.unsplash.com/photo-1552728089-57bdde30beb3?w=600&fit=crop',
        'mo_ta' => 'Yêu thương những đôi cánh nhỏ'
    ]
];

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>PET PLANET - Thế giới dành cho thú cưng</title>
<link rel="stylesheet" href="/petshop/css/giao_dien.css">
<link rel="stylesheet" href="/petshop/css/danh_muc.css">
<link rel="stylesheet" href="/petshop/css/menu.css?v=1">
</head>

<body>


<header class="dau_trang">

    <div class="thanh_dieu_huong">

        <a href="/petshop/giao_dien_chinh/trang_chu.php"
           class="thuong_hieu">

            <span class="bieu_tuong_thuong_hieu">🐾</span>

            <div class="noi_dung_thuong_hieu">

                <div class="ten_thuong_hieu">
                    PET <span>PLANET</span>
                </div>

                <div class="mo_ta_thuong_hieu">
                    CỬA HÀNG THÚ CƯNG
                </div>

            </div>

        </a>



       
<nav class="menu_chinh">


    <div class="muc_menu">
        <a href="/petshop/giao_dien_chinh/trang_chu.php"
           class="dang_chon">
            Trang chủ
        </a>
    </div>


    <div class="muc_menu">

        <a href="#danh-muc">
            Danh mục <span class="mui_ten_menu">⌄</span>
        </a>

        <div class="menu_con">

    <a href="san_pham.php?loai=cho">
        Dành cho chó
    </a>

    <a href="san_pham.php?loai=meo">
        Dành cho mèo
    </a>

    <a href="san_pham.php?loai=chuot">
        Chuột cảnh
    </a>

    <a href="san_pham.php?loai=bo_sat">
        Bò sát cảnh
    </a>

    <a href="san_pham.php?loai=chim">
        Chim cảnh
    </a>

</div>

    </div>

  

    <div class="muc_menu">

        <a href="san_pham.php">
            Sản phẩm <span class="mui_ten_menu">⌄</span>
        </a>

        <div class="menu_con">

            <a href="san_pham.php">
                Tất cả sản phẩm
            </a>

            <a href="san_pham.php?nhom=thuc_an">
                Thức ăn
            </a>

            <a href="san_pham.php?nhom=banh_thuong">
                Bánh thưởng
            </a>

            <a href="san_pham.php?nhom=do_choi">
                Đồ chơi
            </a>

            <a href="san_pham.php?nhom=cham_soc">
                Chăm sóc
            </a>

            <a href="san_pham.php?nhom=ve_sinh">
                Vệ sinh
            </a>

            <a href="san_pham.php?nhom=thoi_trang">
                Thời trang
            </a>

            <a href="san_pham.php?nhom=phu_kien">
                Phụ kiện
            </a>

            <a href="san_pham.php?nhom=chuong">
                Chuồng và ổ nằm
            </a>

            <a href="san_pham.php?nhom=an_uong">
                Dụng cụ ăn uống
            </a>

        </div>

    </div>

    
    <div class="muc_menu">

        <a href="#gioi-thieu">
            Giới thiệu <span class="mui_ten_menu">⌄</span>
        </a>

        <div class="menu_con">

            <a href="#gioi-thieu">
                Về PET PLANET
            </a>

            <a href="#gioi-thieu">
                Ưu điểm cửa hàng
            </a>

        </div>

    </div>



    <div class="muc_menu">

        <a href="#lien-he">
            Liên hệ <span class="mui_ten_menu">⌄</span>
        </a>

        <div class="menu_con">

            <a href="#lien-he">
                Thông tin liên hệ
            </a>

        </div>

    </div>



    <div class="muc_menu">

        <a href="gio_hang.php">
            🛒 Giỏ hàng
            <span class="mui_ten_menu">⌄</span>
        </a>

        <div class="menu_con">

            <a href="gio_hang.php">
                Xem giỏ hàng
            </a>

        </div>

    </div>

    <?php if ($da_dang_nhap): ?>

        <div class="muc_menu">
            <a href="/petshop/giao_dien_chinh/don_hang.php"
                class="nut_don_hang_menu">
                📦 Đơn hàng
            </a>
        </div>

    <?php endif; ?>

</nav>


    

        <div class="khu_vuc_tai_khoan">

            <?php if ($da_dang_nhap): ?>

                <span class="loi_chao">
                    Xin chào,
                    <strong>
                        <?= htmlspecialchars($nguoi_dung['ho_ten'] ?? 'Bạn') ?>
                    </strong>
                </span>

                <form action="/petshop/xu_ly/dang_xuat.php"
                      method="POST">

                    <input type="hidden"
                           name="ma_bao_mat"
                           value="<?= htmlspecialchars(tao_ma_bao_mat()) ?>">

                    <button type="submit"
                            class="nut nut_dang_nhap">
                        Đăng xuất
                    </button>

                </form>

            <?php else: ?>

                <a href="/petshop/xu_ly/dang_nhap.php"
                   class="nut_dang_nhap">
                    Đăng nhập
                </a>

                <a href="/petshop/xu_ly/dang_ky.php"
                   class="nut nut_dang_ky">
                    Đăng ký
                </a>


            <?php endif; ?>

        </div>

    </div>

</header>


<main>

   

    <section class="phan_gioi_thieu">

        <div class="noi_dung_gioi_thieu">

            <span class="nhan_gioi_thieu">
                🐾 Người bạn đồng hành của thú cưng
            </span>

            <h1>
                Yêu thương thú cưng,
                <span>chăm sóc mỗi ngày!</span>
            </h1>

            <p>
                Khám phá thế giới sản phẩm dành cho thú cưng
                tại PET PLANET. Từ thức ăn, đồ chơi, phụ kiện
                đến những sản phẩm chăm sóc dành riêng cho
                chó, mèo, chuột cảnh, bò sát và chim cảnh.
            </p>

            <div class="nhom_nut_gioi_thieu">

                <a href="#danh-muc"
                   class="nut nut_mua_sam">
                    Khám phá ngay <span>→</span>
                </a>

                <a href="#gioi-thieu"
                   class="nut nut_tim_hieu">
                    Tìm hiểu thêm
                </a>

            </div>

            <div class="thong_tin_noi_bat">

                <div>
                    <strong>100%</strong>
                    <span>Yêu thương</span>
                </div>

                <div>
                    <strong>5 nhóm</strong>
                    <span>Thú cưng</span>
                </div>

                <div>
                    <strong>Pet Planet</strong>
                    <span>Chăm sóc tận tâm</span>
                </div>

            </div>

        </div>

        <div class="hinh_gioi_thieu">

            <div class="vong_tron_trang_tri"></div>

            <img src="/petshop/img/hinhbia.png"
                 alt="Thú cưng PET PLANET"
                 class="anh_thu_cung">

        </div>

    </section>

    

    <section class="khu_vuc_thu_cung" id="danh-muc">

        <div class="tieu_de_thu_cung">

            <span>KHÁM PHÁ PET PLANET</span>

            <h2>Thế giới thú cưng của bạn</h2>

            <p>
                Lựa chọn sản phẩm dành riêng cho
                những người bạn nhỏ
            </p>

        </div>

        <div class="danh_sach_thu_cung">

            <?php foreach ($danh_sach_thu_cung as $thu_cung): ?>

                <a href="/petshop/giao_dien_chinh/san_pham.php?loai=<?= urlencode($thu_cung['ma_loai']) ?>"
                   class="the_thu_cung">

                    <div class="khung_anh_thu_cung">

                        <img
                            src="<?= htmlspecialchars($thu_cung['hinh_anh']) ?>"
                            alt="<?= htmlspecialchars($thu_cung['ten']) ?>"
                            loading="lazy">

                    </div>

                    <h3>
                        <?= htmlspecialchars($thu_cung['ten']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($thu_cung['mo_ta']) ?>
                    </p>

                    <span class="nut_kham_pha">
                        Khám phá →
                    </span>

                </a>

            <?php endforeach; ?>

        </div>

    </section>


    <section class="phan_uu_diem" id="gioi-thieu">

        <div class="tieu_de_phan">

            <span>VÌ SAO CHỌN PET PLANET?</span>

            <h2>Chăm sóc bằng cả sự yêu thương</h2>

        </div>

        <div class="luoi_uu_diem">

            <div class="the_uu_diem">

                <span>📦</span>

                <h3>Sản phẩm đa dạng</h3>

                <p>
                    Nhiều nhóm sản phẩm phục vụ nhu cầu
                    chăm sóc của từng loài thú cưng.
                </p>

            </div>

            <div class="the_uu_diem">

                <span>🧡</span>

                <h3>Quan tâm tận tâm</h3>

                <p>
                    Luôn hướng đến trải nghiệm mua sắm
                    thân thiện và tiện lợi.
                </p>

            </div>

            <div class="the_uu_diem">

                <span>🚚</span>

                <h3>Giao hàng thuận tiện</h3>

                <p>
                    Hỗ trợ quá trình mua sắm và
                    nhận hàng dễ dàng hơn.
                </p>

            </div>

        </div>

    </section>



    <section class="phan_loi_moi">

        <div>

            <span>
                🐾 CÙNG PET PLANET CHĂM SÓC THÚ CƯNG
            </span>

            <h2>Mỗi ngày đều là một ngày hạnh phúc!</h2>

            <p>
                Hãy bắt đầu hành trình chăm sóc
                người bạn nhỏ ngay hôm nay.
            </p>

        </div>

        <?php if ($da_dang_nhap): ?>

            <a href="/petshop/giao_dien_chinh/san_pham.php"
               class="nut nut_mua_sam">
                Mua sắm ngay →
            </a>

        <?php else: ?>

            <a href="/petshop/xu_ly/dang_ky.php"
               class="nut nut_mua_sam">
                Tham gia ngay →
            </a>

        <?php endif; ?>

    </section>

</main>


<footer class="chan_trang" id="lien-he">

    <div class="noi_dung_chan_trang">

        <!-- CỘT THƯƠNG HIỆU -->

        <div class="cot_chan_trang">

            <a href="/petshop/giao_dien_chinh/trang_chu.php"
               class="logo logo_chan_trang">
                🐾 PET <span>PLANET</span>
            </a>

            <p>
                Đồng hành cùng bạn trên hành trình
                chăm sóc và yêu thương thú cưng.
            </p>

        </div>

        <!-- CỘT DANH MỤC -->

        <div class="cot_chan_trang">

            <h3>Danh mục thú cưng</h3>

            <?php foreach ($danh_sach_thu_cung as $thu_cung): ?>

                <a href="/petshop/giao_dien_chinh/san_pham.php?loai=<?= urlencode($thu_cung['ma_loai']) ?>">

                    <?= htmlspecialchars($thu_cung['ten']) ?>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- CỘT HỖ TRỢ -->

        <div class="cot_chan_trang">

            <h3>Hỗ trợ khách hàng</h3>

            <a href="#gioi-thieu">Giới thiệu cửa hàng</a>

            <a href="/petshop/giao_dien_chinh/san_pham.php">
                Danh sách sản phẩm
            </a>

            <a href="/petshop/giao_dien_chinh/gio_hang.php">
                Giỏ hàng của bạn
            </a>

            <?php if (!$da_dang_nhap): ?>

                <a href="/petshop/xu_ly/dang_nhap.php">
                    Đăng nhập tài khoản
                </a>

                <a href="/petshop/xu_ly/dang_ky.php">
                    Đăng ký thành viên
                </a>

            <?php endif; ?>

        </div>

        <!-- CỘT LIÊN HỆ -->

        <div class="cot_chan_trang">

            <h3>Thông tin liên hệ</h3>

            <p>📍 Hà Nội, Việt Nam</p>

            <p>🐾 Cửa hàng PET PLANET</p>

            <p>
                Đồng hành cùng thú cưng mỗi ngày.
            </p>

        </div>

    </div>

    <div class="ban_quyen">

        © <?= date('Y') ?> PET PLANET.
        Bản quyền thuộc về Nguyễn Thu Hiền và nhóm 6.

    </div>

</footer>

</body>

</html>

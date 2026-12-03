
<?php

// Thông tin kết nối cơ sở dữ liệu
$may_chu = "localhost";
$ten_co_so_du_lieu = "petshop_db";
$ten_tai_khoan = "root";
$mat_khau_co_so_du_lieu = "";


try {

    $ket_noi = new PDO(
        "mysql:host=$may_chu;dbname=$ten_co_so_du_lieu;charset=utf8mb4",
        $ten_tai_khoan,
        $mat_khau_co_so_du_lieu
    );

   
    $ket_noi->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    
    $ket_noi->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $loi) {

    error_log($loi->getMessage());

    die("Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra lại!");

}

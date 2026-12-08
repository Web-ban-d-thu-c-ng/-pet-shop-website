
<?php

require_once __DIR__ . '/../cau_hinh/ham_chung.php';
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ma_nguoi_dung = (int)(
    $_SESSION['nguoi_dung']['ma_nguoi_dung'] ?? 0
);

$ma_don_hang = (int)($_GET['ma_don_hang'] ?? 0);

if ($ma_nguoi_dung <= 0 || $ma_don_hang <= 0) {
    echo json_encode([
        'thanh_cong' => false,
        'thong_bao' => 'Yêu cầu không hợp lệ.'
    ]);
    exit;
}

try {

    $sql = "SELECT tt.Trang_Thai
            FROM THANH_TOAN tt
            INNER JOIN DON_HANG dh
                ON tt.Ma_Don_Hang = dh.Ma_Don_Hang
            WHERE dh.Ma_Don_Hang = ?
            AND dh.Ma_Nguoi_Dung = ?";

    $truy_van = $ket_noi->prepare($sql);

    $truy_van->execute([
        $ma_don_hang,
        $ma_nguoi_dung
    ]);

    $thanh_toan = $truy_van->fetch(PDO::FETCH_ASSOC);

    if (!$thanh_toan) {
        echo json_encode([
            'thanh_cong' => false,
            'thong_bao' => 'Không tìm thấy đơn hàng.'
        ]);
        exit;
    }

    echo json_encode([
        'thanh_cong' => true,
        'trang_thai' => $thanh_toan['Trang_Thai'],
        'da_thanh_toan' =>
            $thanh_toan['Trang_Thai'] === 'DaThanhToan'
    ]);

} catch (Throwable $loi) {

    error_log($loi->getMessage());

    echo json_encode([
        'thanh_cong' => false,
        'thong_bao' => 'Không thể kiểm tra giao dịch.'
    ]);
}


<?php

function chat_html($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function chat_khach_hang($ket_noi, $id) {
    $stmt = $ket_noi->prepare("
        SELECT Ma_Nguoi_Dung, Ho_Ten, Email,
               So_Dien_Thoai
        FROM nguoi_dung
        WHERE Ma_Nguoi_Dung = ?
          AND LOWER(Vai_Tro) = 'khachhang'
    ");

    $stmt->execute([$id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function chat_tao_cuoc_tro_chuyen($ket_noi, $id) {

    $stmt = $ket_noi->prepare("
        INSERT INTO cuoc_tro_chuyen
            (Ma_Khach_Hang, Trang_Thai)
        VALUES (?, 'ChoHoTro')
        ON DUPLICATE KEY UPDATE
            Ma_Khach_Hang = VALUES(Ma_Khach_Hang)
    ");

    $stmt->execute([$id]);

    $stmt = $ket_noi->prepare("
        SELECT Ma_Cuoc_Tro_Chuyen
        FROM cuoc_tro_chuyen
        WHERE Ma_Khach_Hang = ?
    ");

    $stmt->execute([$id]);

    return (int)$stmt->fetchColumn();
}

function chat_lay_tin_nhan($ket_noi, $ma) {

    $stmt = $ket_noi->prepare("
        SELECT
            t.Ma_Tin_Nhan,
            t.Ma_Nguoi_Gui,
            t.Noi_Dung,
            t.Ngay_Gui,
            t.Da_Doc,
            nd.Ho_Ten
        FROM tin_nhan t
        INNER JOIN nguoi_dung nd
            ON nd.Ma_Nguoi_Dung = t.Ma_Nguoi_Gui
        WHERE t.Ma_Cuoc_Tro_Chuyen = ?
        ORDER BY t.Ma_Tin_Nhan ASC
    ");

    $stmt->execute([$ma]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function chat_gui_tin_nhan(
    $ket_noi,
    $ma,
    $nguoi_gui,
    $noi_dung
) {

    $noi_dung = trim($noi_dung);

    if ($noi_dung === '') {
        throw new InvalidArgumentException(
            'Vui lòng nhập nội dung tin nhắn.'
        );
    }

    if (mb_strlen($noi_dung) > 2000) {
        throw new InvalidArgumentException(
            'Tin nhắn không được vượt quá 2000 ký tự.'
        );
    }

    $stmt = $ket_noi->prepare("
        INSERT INTO tin_nhan (
            Ma_Cuoc_Tro_Chuyen,
            Ma_Nguoi_Gui,
            Noi_Dung
        ) VALUES (?, ?, ?)
    ");

    $stmt->execute([
        $ma,
        $nguoi_gui,
        $noi_dung
    ]);
}

function chat_danh_dau_da_doc(
    $ket_noi,
    $ma,
    $ma_khach,
    $la_admin
) {

    $dieu_kien = $la_admin
        ? 'Ma_Nguoi_Gui = ?'
        : 'Ma_Nguoi_Gui <> ?';

    $stmt = $ket_noi->prepare("
        UPDATE tin_nhan
        SET Da_Doc = 1,
            Ngay_Doc = NOW()
        WHERE Ma_Cuoc_Tro_Chuyen = ?
          AND Da_Doc = 0
          AND $dieu_kien
    ");

    $stmt->execute([$ma, $ma_khach]);
}

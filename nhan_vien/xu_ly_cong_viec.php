
<?php
require_once __DIR__ . '/kiem_tra_quyen.php';

$tab = 'cong_viec';

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Yêu cầu không hợp lệ.');
    }

    if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
        throw new Exception('Mã bảo mật không hợp lệ.');
    }

    $hanh_dong = $_POST['hanh_dong'] ?? '';

    // DANG XUAT

    if ($hanh_dong === 'dang_xuat') {

        $_SESSION = [];
        session_destroy();

        header('Location: /petshop/xu_ly/dang_nhap.php');
        exit;
    }

    // DOI MAT KHAU

    if ($hanh_dong === 'doi_mat_khau') {

        $tab = 'tai_khoan';

        $cu = $_POST['mat_khau_cu'] ?? '';
        $moi = $_POST['mat_khau_moi'] ?? '';
        $xac_nhan = $_POST['xac_nhan_mat_khau'] ?? '';

        if (
            strlen($moi) < 12 ||
            strlen($moi) > 72 ||
            $moi !== $xac_nhan
        ) {
            throw new Exception(
                'Mật khẩu mới không hợp lệ hoặc xác nhận không khớp.'
            );
        }

        $ket_noi->beginTransaction();

        $stmt = $ket_noi->prepare("
            SELECT Mat_Khau
            FROM nguoi_dung
            WHERE Ma_Nguoi_Dung = ?
            FOR UPDATE
        ");

        $stmt->execute([$ma_nhan_vien]);

        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($cu, $hash)) {
            throw new Exception('Mật khẩu hiện tại không đúng.');
        }

        $stmt = $ket_noi->prepare("
            UPDATE nguoi_dung
            SET Mat_Khau = ?
            WHERE Ma_Nguoi_Dung = ?
        ");

        $stmt->execute([
            password_hash($moi, PASSWORD_DEFAULT),
            $ma_nhan_vien
        ]);

        $ket_noi->commit();

        session_regenerate_id(true);

        $_SESSION['thong_bao_nv'] = 'Đổi mật khẩu thành công.';

        header('Location: trang_chu.php?tab=tai_khoan', true, 303);
        exit;
    }

    // DANH DAU THONG BAO DA DOC

    if ($hanh_dong === 'da_doc') {

        $stmt = $ket_noi->prepare("
            UPDATE thong_bao_cong_viec
            SET Da_Doc = 1
            WHERE Ma_Thong_Bao = ?
            AND Ma_Nguoi_Dung = ?
        ");

        $stmt->execute([
            (int)($_POST['ma_thong_bao'] ?? 0),
            $ma_nhan_vien
        ]);

        header('Location: trang_chu.php?tab=thong_bao', true, 303);
        exit;
    }

    // XU LY CONG VIEC

    $ma = (int)($_POST['ma_cong_viec'] ?? 0);

    $ket_noi->beginTransaction();

    $stmt = $ket_noi->prepare("
        SELECT *
        FROM cong_viec
        WHERE Ma_Cong_Viec = ?
        AND Nguoi_Nhan = ?
        FOR UPDATE
    ");

    $stmt->execute([$ma, $ma_nhan_vien]);

    $cv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cv) {
        throw new Exception(
            'Bạn không có quyền xử lý công việc này.'
        );
    }

    $trang_thai_cu = $cv['Trang_Thai'];

    switch ($hanh_dong) {

        case 'tiep_nhan':

            if ($trang_thai_cu !== 'ChoTiepNhan') {
                throw new Exception('Công việc đã được tiếp nhận.');
            }

            $stmt = $ket_noi->prepare("
                UPDATE cong_viec
                SET Trang_Thai = 'DangThucHien',
                    Ngay_Tiep_Nhan = NOW()
                WHERE Ma_Cong_Viec = ?
                AND Nguoi_Nhan = ?
            ");

            $stmt->execute([$ma, $ma_nhan_vien]);

            $trang_thai_moi = 'DangThucHien';
            $noi_dung = 'Nhân viên đã tiếp nhận công việc.';
            $tieu_de_tb = 'Nhân viên đã nhận việc';

            break;

        case 'cap_nhat':

            if ($trang_thai_cu !== 'DangThucHien') {
                throw new Exception('Không thể cập nhật công việc.');
            }

            $tien_do = filter_var(
                $_POST['tien_do'] ?? '',
                FILTER_VALIDATE_INT,
                ['options' => [
                    'min_range' => 0,
                    'max_range' => 99
                ]]
            );

            $ket_qua = trim($_POST['ket_qua'] ?? '');

            if ($tien_do === false || mb_strlen($ket_qua) > 5000) {
                throw new Exception('Thông tin cập nhật không hợp lệ.');
            }

            $stmt = $ket_noi->prepare("
                UPDATE cong_viec
                SET Tien_Do = ?,
                    Ket_Qua = ?
                WHERE Ma_Cong_Viec = ?
                AND Nguoi_Nhan = ?
            ");

            $stmt->execute([
                $tien_do,
                $ket_qua,
                $ma,
                $ma_nhan_vien
            ]);

            $trang_thai_moi = 'DangThucHien';

            $noi_dung = 'Đã cập nhật tiến độ: ' . $tien_do . '%';

            $tieu_de_tb = 'Công việc được cập nhật';

            break;

        case 'gui_ket_qua':

            if ($trang_thai_cu !== 'DangThucHien') {
                throw new Exception('Không thể gửi kết quả.');
            }

            $ket_qua = trim($_POST['ket_qua'] ?? '');

            if ($ket_qua === '' || mb_strlen($ket_qua) > 5000) {
                throw new Exception(
                    'Vui lòng nhập báo cáo kết quả hợp lệ.'
                );
            }

            $stmt = $ket_noi->prepare("
                UPDATE cong_viec
                SET Trang_Thai = 'ChoKiemTra',
                    Tien_Do = 100,
                    Ket_Qua = ?,
                    Ngay_Gui_Ket_Qua = NOW()
                WHERE Ma_Cong_Viec = ?
                AND Nguoi_Nhan = ?
            ");

            $stmt->execute([
                $ket_qua,
                $ma,
                $ma_nhan_vien
            ]);

            $trang_thai_moi = 'ChoKiemTra';
            $noi_dung = $ket_qua;
            $tieu_de_tb = 'Nhân viên đã gửi báo cáo';

            break;

        default:

            throw new Exception('Thao tác không được cấp quyền.');
    }

    // LUU LICH SU CONG VIEC

    $stmt = $ket_noi->prepare("
        INSERT INTO lich_su_cong_viec (
            Ma_Cong_Viec,
            Ma_Nguoi_Thuc_Hien,
            Hanh_Dong,
            Trang_Thai_Cu,
            Trang_Thai_Moi,
            Noi_Dung
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $ma,
        $ma_nhan_vien,
        $hanh_dong,
        $trang_thai_cu,
        $trang_thai_moi,
        $noi_dung
    ]);

    // GUI THONG BAO VE ADMIN

    $stmt = $ket_noi->prepare("
        INSERT INTO thong_bao_cong_viec (
            Ma_Nguoi_Dung,
            Ma_Cong_Viec,
            Tieu_De,
            Noi_Dung
        )
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $cv['Nguoi_Giao'],
        $ma,
        $tieu_de_tb,
        $nhan_vien['Ho_Ten'] . ' — ' .
        $cv['Tieu_De'] . ': ' . $noi_dung
    ]);

    $ket_noi->commit();

    $_SESSION['thong_bao_nv'] =
        'Cập nhật công việc thành công.';

} catch (Throwable $e) {

    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    error_log($e->getMessage());

    $_SESSION['loi_nv'] = $e instanceof PDOException
        ? 'Không thể xử lý dữ liệu. Vui lòng thử lại.'
        : $e->getMessage();
}

header('Location: trang_chu.php?tab=' . $tab, true, 303);
exit;

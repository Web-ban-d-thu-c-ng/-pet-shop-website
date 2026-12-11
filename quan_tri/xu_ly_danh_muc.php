
<?php

require_once __DIR__ . '/kiem_tra_quyen.php';
require_once __DIR__ . '/../cau_hinh/ham_chung.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: danh_muc.php');
    exit;
}

$hanh_dong = $_POST['hanh_dong'] ?? '';
$ma = (int)($_POST['ma_danh_muc'] ?? 0);

$anh_moi = null;

try {

    if (!kiem_tra_ma_bao_mat($_POST['ma_bao_mat'] ?? '')) {
        throw new InvalidArgumentException(
            'Mã bảo mật không hợp lệ.'
        );
    }

    $ket_noi->beginTransaction();

    // KIEM TRA DANH MUC HIEN TAI

    $danh_muc = null;

    if ($hanh_dong !== 'them') {

        $stmt = $ket_noi->prepare(
            "SELECT * FROM danh_muc
             WHERE Ma_Danh_Muc = ?
             FOR UPDATE"
        );

        $stmt->execute([$ma]);

        $danh_muc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$danh_muc) {
            throw new InvalidArgumentException(
                'Không tìm thấy danh mục.'
            );
        }
    }

    // THEM VA SUA DANH MUC

    if (in_array($hanh_dong, ['them', 'sua'], true)) {

        $ten = trim($_POST['ten_danh_muc'] ?? '');
        $mo_ta = trim($_POST['mo_ta'] ?? '');

        $ma_cha = (int)($_POST['ma_danh_muc_cha'] ?? 0);
        $ma_cha = $ma_cha > 0 ? $ma_cha : null;

        if ($ten === '' || mb_strlen($ten) > 100) {

            throw new InvalidArgumentException(
                'Tên danh mục phải từ 1 đến 100 ký tự.'
            );
        }

        // KIEM TRA TEN TRUNG

        $stmt = $ket_noi->prepare(
            "SELECT COUNT(*)
             FROM danh_muc
             WHERE Ten_Danh_Muc = ?
             AND Ma_Danh_Muc_Cha <=> ?
             AND Ma_Danh_Muc <> ?"
        );

        $stmt->execute([$ten, $ma_cha, $ma]);

        if ($stmt->fetchColumn() > 0) {

            throw new InvalidArgumentException(
                'Tên danh mục đã tồn tại trong cùng nhóm.'
            );
        }

        // KIEM TRA DANH MUC CHA

        if ($ma_cha !== null) {

            if ($ma_cha === $ma) {

                throw new InvalidArgumentException(
                    'Danh mục không thể là cha của chính nó.'
                );
            }

            $stmt = $ket_noi->prepare(
                "SELECT * FROM danh_muc
                 WHERE Ma_Danh_Muc = ?
                 FOR UPDATE"
            );

            $stmt->execute([$ma_cha]);

            $cha = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$cha ||
                $cha['Ma_Danh_Muc_Cha'] !== null
            ) {

                throw new InvalidArgumentException(
                    'Danh mục cha không hợp lệ.'
                );
            }

            if ((int)$cha['Trang_Thai'] !== 1) {

                throw new InvalidArgumentException(
                    'Danh mục cha đang ngừng hoạt động.'
                );
            }

            // KHONG CHO TAO QUA HAI CAP

            if ($hanh_dong === 'sua') {

                $stmt = $ket_noi->prepare(
                    "SELECT COUNT(*) FROM danh_muc
                     WHERE Ma_Danh_Muc_Cha = ?"
                );

                $stmt->execute([$ma]);

                if ($stmt->fetchColumn() > 0) {

                    throw new InvalidArgumentException(
                        'Danh mục này đang có danh mục con.'
                    );
                }
            }
        }

        // GIU LAI ANH CU

        $hinh_anh = $danh_muc['Hinh_Anh'] ?? null;

        // TAI ANH MOI

        if (
            isset($_FILES['hinh_anh']) &&
            $_FILES['hinh_anh']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['hinh_anh'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                throw new InvalidArgumentException(
                    'Tải hình ảnh không thành công.'
                );
            }

            if ($file['size'] > 5 * 1024 * 1024) {

                throw new InvalidArgumentException(
                    'Hình ảnh không được vượt quá 5MB.'
                );
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $mime = $finfo->file($file['tmp_name']);

            $dinh_dang = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset($dinh_dang[$mime]) ||
                !@getimagesize($file['tmp_name'])
            ) {

                throw new InvalidArgumentException(
                    'Định dạng hình ảnh không hợp lệ.'
                );
            }

            $thu_muc = __DIR__ . '/../img/';

            if (!is_dir($thu_muc)) {
                mkdir($thu_muc, 0755, true);
            }

            $ten_file = 'danh_muc_'
                . bin2hex(random_bytes(12))
                . '.'
                . $dinh_dang[$mime];

            $duong_dan = $thu_muc . $ten_file;

            if (!move_uploaded_file(
                $file['tmp_name'],
                $duong_dan
            )) {

                throw new RuntimeException(
                    'Không thể lưu hình ảnh.'
                );
            }

            $anh_moi = $duong_dan;
            $hinh_anh = $ten_file;
        }

        // THEM DANH MUC

        if ($hanh_dong === 'them') {

            $stmt = $ket_noi->prepare(
                "INSERT INTO danh_muc
                (
                    Ten_Danh_Muc,
                    Mo_Ta,
                    Hinh_Anh,
                    Ma_Danh_Muc_Cha,
                    Trang_Thai
                )
                VALUES (?, ?, ?, ?, 1)"
            );

            $stmt->execute([
                $ten,
                $mo_ta,
                $hinh_anh,
                $ma_cha
            ]);

            $thong_bao = 'Thêm danh mục thành công!';

        } else {

            // SUA DANH MUC

            $stmt = $ket_noi->prepare(
                "UPDATE danh_muc
                 SET Ten_Danh_Muc = ?,
                     Mo_Ta = ?,
                     Hinh_Anh = ?,
                     Ma_Danh_Muc_Cha = ?
                 WHERE Ma_Danh_Muc = ?"
            );

            $stmt->execute([
                $ten,
                $mo_ta,
                $hinh_anh,
                $ma_cha,
                $ma
            ]);

            $thong_bao = 'Cập nhật danh mục thành công!';
        }

    } elseif ($hanh_dong === 'ngung') {

        // NGUNG DANH MUC VA CAC DANH MUC CON

        $stmt = $ket_noi->prepare(
            "UPDATE danh_muc
             SET Trang_Thai = 0
             WHERE Ma_Danh_Muc = ?
             OR Ma_Danh_Muc_Cha = ?"
        );

        $stmt->execute([$ma, $ma]);

        $thong_bao = 'Đã ngừng hoạt động danh mục.';

    } elseif ($hanh_dong === 'khoi_phuc') {

        // KIEM TRA TRANG THAI DANH MUC CHA

        if ($danh_muc['Ma_Danh_Muc_Cha']) {

            $stmt = $ket_noi->prepare(
                "SELECT Trang_Thai
                 FROM danh_muc
                 WHERE Ma_Danh_Muc = ?
                 FOR UPDATE"
            );

            $stmt->execute([
                $danh_muc['Ma_Danh_Muc_Cha']
            ]);

            if ((int)$stmt->fetchColumn() !== 1) {

                throw new InvalidArgumentException(
                    'Hãy khôi phục danh mục cha trước.'
                );
            }
        }

        $stmt = $ket_noi->prepare(
            "UPDATE danh_muc
             SET Trang_Thai = 1
             WHERE Ma_Danh_Muc = ?"
        );

        $stmt->execute([$ma]);

        $thong_bao = 'Khôi phục danh mục thành công!';

    } else {

        throw new InvalidArgumentException(
            'Thao tác không hợp lệ.'
        );
    }

    $ket_noi->commit();

    $_SESSION['thong_bao_danh_muc'] = $thong_bao;

} catch (Throwable $loi) {

    if ($ket_noi->inTransaction()) {
        $ket_noi->rollBack();
    }

    if ($anh_moi && is_file($anh_moi)) {
        unlink($anh_moi);
    }

    error_log($loi->getMessage());

    $_SESSION['loi_danh_muc'] =
        $loi instanceof InvalidArgumentException
        ? $loi->getMessage()
        : 'Không thể xử lý danh mục. Vui lòng kiểm tra lại.';
}

header('Location: danh_muc.php', true, 303);

exit;

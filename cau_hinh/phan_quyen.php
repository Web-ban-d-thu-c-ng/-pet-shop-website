
<?php

function la_quan_tri($vai_tro) {

    return in_array(
        strtolower(trim($vai_tro)),
        ['admin', 'quantri'],
        true
    );
}

function la_nhan_vien($vai_tro) {

    return in_array(
        strtolower(trim($vai_tro)),
        [
            'nhanvienkho',
            'thungan',
            'nhanvienhotro',
            'nhanvien'
        ],
        true
    );
}

function ten_chuc_vu($vai_tro) {

    $danh_sach = [
        'admin' => 'Quản trị viên',
        'quantri' => 'Quản trị viên',
        'nhanvienkho' => 'Nhân viên kho',
        'thungan' => 'Thu ngân',
        'nhanvienhotro' => 'Nhân viên hỗ trợ',
        'nhanvien' => 'Nhân viên bán hàng',
        'khachhang' => 'Khách hàng'
    ];

    return $danh_sach[strtolower($vai_tro)]
        ?? 'Không xác định';
}

function chuyen_trang_theo_vai_tro($vai_tro) {

    if (la_quan_tri($vai_tro)) {

        header('Location: /petshop/quan_tri/trang_chu.php');
        exit;
    }

    if (la_nhan_vien($vai_tro)) {

        header('Location: /petshop/nhan_vien/trang_chu.php');
        exit;
    }

    if (strtolower($vai_tro) === 'khachhang') {

        header('Location: /petshop/giao_dien_chinh/trang_chu.php');
        exit;
    }

    http_response_code(403);
    exit('Tài khoản chưa được cấp quyền.');
}

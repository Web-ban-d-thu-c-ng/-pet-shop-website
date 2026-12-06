
document.addEventListener("DOMContentLoaded", function () {

    const oNhap = document.getElementById("ma_voucher");

    const nutApDung = document.getElementById(
        "nut_ap_dung_voucher"
    );

    const nutBoMa = document.getElementById(
        "nut_bo_voucher"
    );

    const thongBao = document.getElementById(
        "thong_bao_voucher"
    );

    const maBaoMat = document.querySelector(
        'meta[name="ma_bao_mat"]'
    )?.content;

    if (!oNhap || !nutApDung || !nutBoMa || !thongBao) {
        return;
    }

    let maDangApDung = "";
    let phienYeuCau = 0;

    function dinhDangTien(tien) {
        return Number(tien).toLocaleString("vi-VN") + "đ";
    }

    function laySanPhamDaChon() {

        return Array.from(
            document.querySelectorAll(".dong_gio_hang")
        ).filter(dong =>
            dong.querySelector(".chon_san_pham").checked
        );
    }

    function layTamTinh() {

        return laySanPhamDaChon().reduce((tong, dong) => {

            const gia = Number(dong.dataset.gia);

            const soLuong = Number(
                dong.querySelector(".so_luong").value
            );

            return tong + gia * soLuong;

        }, 0);
    }

    function hienThiThongBao(noiDung, thanhCong) {

        thongBao.textContent = noiDung;

        thongBao.style.color = thanhCong
            ? "#278347"
            : "#b74736";
    }

    function capNhatTien(giamGia) {

        document.getElementById("tien_giam").textContent =
            "-" + dinhDangTien(giamGia);

        document.getElementById("tong_tien").textContent =
            dinhDangTien(
                Math.max(0, layTamTinh() - giamGia)
            );
    }

    async function apDungVoucher() {

        const phien = ++phienYeuCau;

        const ma = oNhap.value.trim().toUpperCase();

        maDangApDung = "";
        nutBoMa.hidden = true;

        capNhatTien(0);

        if (!ma) {
            hienThiThongBao(
                "Vui lòng nhập mã giảm giá.", false
            );
            return;
        }

        const danhSach = laySanPhamDaChon();

        if (danhSach.length === 0) {
            hienThiThongBao(
                "Vui lòng chọn sản phẩm.", false
            );
            return;
        }

        const duLieu = new FormData();

        duLieu.append("ma_voucher", ma);
        duLieu.append("ma_bao_mat", maBaoMat || "");

        danhSach.forEach(dong => {

            duLieu.append(
                "danh_sach[]",
                dong.dataset.ma
            );
        });

        nutApDung.disabled = true;

        try {

            const phanHoi = await fetch(
                "../xu_ly/xu_ly_voucher.php",
                {
                    method: "POST",
                    body: duLieu
                }
            );

            const ketQua = await phanHoi.json();

            if (phien !== phienYeuCau) return;

            if (!ketQua.thanh_cong) {

                capNhatTien(0);

                hienThiThongBao(
                    ketQua.thong_bao, false
                );

                return;
            }

            maDangApDung = ma;

            capNhatTien(Number(ketQua.giam_gia));

            hienThiThongBao(
                ketQua.thong_bao, true
            );

            nutBoMa.hidden = false;

        } catch (loi) {

            if (phien !== phienYeuCau) return;

            hienThiThongBao(
                "Không thể kết nối hệ thống.", false
            );

        } finally {

            if (phien === phienYeuCau) {
                nutApDung.disabled = false;
            }
        }
    }

    nutApDung.addEventListener("click", apDungVoucher);

    nutBoMa.addEventListener("click", function () {

        phienYeuCau++;

        maDangApDung = "";

        oNhap.value = "";

        capNhatTien(0);

        thongBao.textContent = "";

        nutBoMa.hidden = true;
        nutApDung.disabled = false;
    });

    // Huy voucher khi gio hang thay doi
    // Khach hang co the ap dung lai ma

    document.addEventListener(
        "gio_hang_thay_doi",
        function () {

            phienYeuCau++;

            if (maDangApDung || nutApDung.disabled) {

                maDangApDung = "";

                capNhatTien(0);

                nutBoMa.hidden = true;

                hienThiThongBao(
                    "Giỏ hàng đã thay đổi. Vui lòng áp dụng lại mã.",
                    false
                );
            }

            nutApDung.disabled = false;
        }
    );
});

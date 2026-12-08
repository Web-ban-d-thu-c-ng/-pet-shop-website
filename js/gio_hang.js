
document.addEventListener("DOMContentLoaded", function () {

    const chonTatCa = document.getElementById("chon_tat_ca");
    const nutXoaDaChon = document.getElementById("xoa_da_chon");
    const nutDatHang = document.getElementById("nut_dat_hang");

    const maBaoMat = document.querySelector(
        'meta[name="ma_bao_mat"]'
    )?.content;

    let dangXuLy = false;

    function layDanhSach() {
        return Array.from(
            document.querySelectorAll(".dong_gio_hang")
        );
    }

    function dinhDangTien(tien) {
        return Number(tien).toLocaleString("vi-VN") + "đ";
    }

    // TINH TONG TIEN

    function tinhTongTien() {

        let tongSoLuong = 0;
        let tamTinh = 0;
        let soDongDaChon = 0;

        const danhSach = layDanhSach();

        danhSach.forEach(function (dong) {

            const gia = Number(dong.dataset.gia);
            const soLuong = Number(
                dong.querySelector(".so_luong").value
            );

            const daChon = dong.querySelector(
                ".chon_san_pham"
            ).checked;

            const thanhTien = gia * soLuong;

            dong.querySelector(".thanh_tien").textContent =
                dinhDangTien(thanhTien);

            if (daChon) {
                tongSoLuong += soLuong;
                tamTinh += thanhTien;
                soDongDaChon++;
            }
        });

        document.getElementById("tong_so_luong").textContent =
            tongSoLuong;

        document.getElementById("tam_tinh").textContent =
            dinhDangTien(tamTinh);

        document.getElementById("tien_giam").textContent = "0đ";

        document.getElementById("tong_tien").textContent =
            dinhDangTien(tamTinh);

        if (chonTatCa) {

            chonTatCa.checked =
                danhSach.length > 0 &&
                soDongDaChon === danhSach.length;

            chonTatCa.indeterminate =
                soDongDaChon > 0 &&
                soDongDaChon < danhSach.length;
        }

        if (nutXoaDaChon) {
            nutXoaDaChon.disabled = soDongDaChon === 0;
        }

        if (nutDatHang) {
            nutDatHang.disabled = soDongDaChon === 0;
        }
        document.dispatchEvent(
    new Event("gio_hang_thay_doi")
);
    }

    // GUI YEU CAU DEN PHP

    async function guiYeuCau(duLieu) {

        if (dangXuLy) {
            throw new Error("Vui lòng đợi trong giây lát.");
        }

        dangXuLy = true;

        try {

            duLieu.append("ma_bao_mat", maBaoMat || "");

            const phanHoi = await fetch(
                "../xu_ly/cap_nhat_gio_hang.php",
                {
                    method: "POST",
                    body: duLieu
                }
            );

            const ketQua = await phanHoi.json();

            if (!ketQua.thanh_cong) {
                throw new Error(ketQua.thong_bao);
            }

            return ketQua;

        } finally {
            dangXuLy = false;
        }
    }

    // CAP NHAT SO LUONG

    async function capNhatSoLuong(dong, soLuong) {

        const oNhap = dong.querySelector(".so_luong");
        const soLuongCu = Number(oNhap.dataset.soLuongCu);

        if (dangXuLy) {
            oNhap.value = soLuongCu;
            return;
        }

        soLuong = Math.max(
            1, Math.min(999, Math.floor(Number(soLuong) || 1))
        );

        const duLieu = new FormData();

        duLieu.append("hanh_dong", "cap_nhat");
        duLieu.append("ma", dong.dataset.ma);
        duLieu.append("so_luong", soLuong);

        try {

            await guiYeuCau(duLieu);

            oNhap.value = soLuong;
            oNhap.dataset.soLuongCu = soLuong;

        } catch (loi) {

            oNhap.value = soLuongCu;
            alert(loi.message);
        }

        tinhTongTien();
    }

    // XOA SAN PHAM

    async function xoaSanPham(danhSach) {

        if (dangXuLy || danhSach.length === 0) return;

        if (!confirm("Bạn có muốn xóa sản phẩm đã chọn?")) {
            return;
        }

        const duLieu = new FormData();

        duLieu.append("hanh_dong", "xoa");

        danhSach.forEach(function (dong) {
            duLieu.append("danh_sach[]", dong.dataset.ma);
        });

        try {

            await guiYeuCau(duLieu);

            danhSach.forEach(dong => dong.remove());

            if (layDanhSach().length === 0) {
                location.reload();
                return;
            }

            tinhTongTien();

        } catch (loi) {
            alert(loi.message);
        }
    }

    // CHON TAT CA

    chonTatCa?.addEventListener("change", function () {

        layDanhSach().forEach(function (dong) {

            dong.querySelector(".chon_san_pham").checked =
                chonTatCa.checked;
        });

        tinhTongTien();
    });

    // XOA HANG LOAT

    nutXoaDaChon?.addEventListener("click", function () {

        const danhSach = layDanhSach().filter(
            dong => dong.querySelector(".chon_san_pham").checked
        );

        xoaSanPham(danhSach);
    });

    // SU KIEN TUNG SAN PHAM

    layDanhSach().forEach(function (dong) {

        const oNhap = dong.querySelector(".so_luong");

        oNhap.dataset.soLuongCu = oNhap.value;

        dong.querySelector(".chon_san_pham")
            .addEventListener("change", tinhTongTien);

        dong.querySelector(".tang_so_luong")
            .addEventListener("click", function () {

                capNhatSoLuong(dong, Number(oNhap.value) + 1);
            });

        dong.querySelector(".giam_so_luong")
            .addEventListener("click", function () {

                capNhatSoLuong(dong, Number(oNhap.value) - 1);
            });

        oNhap.addEventListener("change", function () {
            capNhatSoLuong(dong, oNhap.value);
        });

        dong.querySelector(".xoa_san_pham")
            .addEventListener("click", function () {
                xoaSanPham([dong]);
            });
    });

    // THANH TOAN SE DUOC KET NOI O BUOC TIEP THEO
nutDatHang?.addEventListener("click", function () {

    const danhSach = layDanhSach().filter(dong =>
        dong.querySelector(".chon_san_pham").checked
    );

    if (danhSach.length === 0) {
        alert("Vui lòng chọn sản phẩm cần thanh toán.");
        return;
    }

    const form = document.createElement("form");

    form.method = "POST";
    form.action = "../giao_dien_chinh/thanh_toan.php";

    function themDuLieu(ten, giaTri) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = ten;
        input.value = giaTri;
        form.appendChild(input);
    }

    danhSach.forEach(dong => {
        themDuLieu("danh_sach[]", dong.dataset.ma);
    });

    themDuLieu("ma_bao_mat", maBaoMat || "");

    themDuLieu(
        "ma_voucher",
        document.getElementById("ma_voucher")?.value || ""
    );

    document.body.appendChild(form);
    form.submit();
});

    if (layDanhSach().length > 0) {
        tinhTongTien();
    }
});

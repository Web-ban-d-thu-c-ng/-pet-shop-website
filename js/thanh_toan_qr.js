
document.addEventListener("DOMContentLoaded", function () {

    const khung = document.getElementById("khung_thanh_toan");

    if (!khung) return;

    const maDonHang = khung.dataset.maDonHang;

    const thongBao = document.getElementById(
        "trang_thai_thanh_toan"
    );

    let dangKiemTra = false;

    async function kiemTraThanhToan() {

        if (dangKiemTra) return;

        dangKiemTra = true;

        try {

            const phanHoi = await fetch(
                "../xu_ly/kiem_tra_thanh_toan.php?ma_don_hang="
                + encodeURIComponent(maDonHang),
                { cache: "no-store" }
            );

            const ketQua = await phanHoi.json();

            if (!ketQua.thanh_cong) {
                thongBao.textContent = ketQua.thong_bao;
                return;
            }

            if (ketQua.da_thanh_toan) {

                clearInterval(boDem);

                thongBao.textContent =
                    "Thanh toán thành công!";

                window.location.href =
                    "hoan_tat_don_hang.php?ma_don_hang="
                    + encodeURIComponent(maDonHang);

            } else {

                thongBao.textContent =
                    "Đang chờ xác nhận giao dịch...";
            }

        } catch (loi) {

            thongBao.textContent =
                "Đang kết nối lại hệ thống...";

        } finally {

            dangKiemTra = false;
        }
    }

    const boDem = setInterval(kiemTraThanhToan, 3000);

    kiemTraThanhToan();
});

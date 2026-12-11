
document.addEventListener("DOMContentLoaded", function () {

    /* KHOI TAO BIEU TUONG */

    if (typeof lucide !== "undefined") {
        lucide.createIcons();
    }

    /* HIEN THI NGAY HIEN TAI */

    const ngayHienTai =
        document.getElementById("ngay_hien_tai");

    if (ngayHienTai) {

        ngayHienTai.textContent =
            new Intl.DateTimeFormat("vi-VN", {
                weekday: "long",
                day: "2-digit",
                month: "2-digit",
                year: "numeric"
            }).format(new Date());

    }

    /* DONG MO MENU */

    const nutMenu = document.getElementById("nut_menu");
    const lopPhu = document.getElementById("lop_phu");

    nutMenu?.addEventListener("click", function () {

        if (window.innerWidth <= 1000) {

            document.body.classList.toggle("mo_menu");

        } else {

            document.body.classList.toggle(
                "thu_gon_menu"
            );

        }

    });

    lopPhu?.addEventListener("click", function () {

        document.body.classList.remove("mo_menu");

    });

    document.addEventListener("keydown", function (e) {

        if (e.key === "Escape") {

            document.body.classList.remove("mo_menu");

        }

    });

    window.addEventListener("resize", function () {

        if (window.innerWidth > 1000) {

            document.body.classList.remove("mo_menu");

        } else {

            document.body.classList.remove(
                "thu_gon_menu"
            );

        }

    });

    /* THONG BAO NHANH */

    let boDemThongBao;

    function hienThongBao(noiDung) {

        const thongBao = document.getElementById(
            "thong_bao_nhanh"
        );

        if (!thongBao) return;

        clearTimeout(boDemThongBao);

        thongBao.textContent = noiDung;
        thongBao.hidden = false;

        boDemThongBao = setTimeout(function () {

            thongBao.hidden = true;

        }, 3500);

    }

    /* MENU CHUA DUOC TRIEN KHAI */

    document.querySelectorAll(
        '[data-chua-co="true"]'
    ).forEach(function (muc) {

        muc.addEventListener("click", function (e) {

            e.preventDefault();

            hienThongBao(
                "Trang quản lý này chưa được triển khai."
            );

        });

    });

    /* NUT THONG BAO */

    document.getElementById("nut_thong_bao")
        ?.addEventListener("click", function () {

            document.getElementById("cong_viec")
                ?.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });

        });

    /* TIM KIEM VA LOC DON HANG */

    const oTimKiem = document.getElementById(
        "tim_kiem_don_hang"
    );

    const oTrangThai = document.getElementById(
        "loc_trang_thai"
    );

    const danhSachDong = document.querySelectorAll(
        "#danh_sach_don_hang tr"
    );

    function locDonHang() {

        const tuKhoa =
            (oTimKiem?.value || "")
                .trim()
                .toLowerCase();

        const trangThai =
            oTrangThai?.value || "";

        let soDongHienThi = 0;

        danhSachDong.forEach(function (dong) {

            const noiDung =
                dong.textContent.toLowerCase();

            const dungTuKhoa =
                noiDung.includes(tuKhoa);

            const dungTrangThai =
                trangThai === "" ||
                dong.dataset.trangThai === trangThai;

            const hienThi =
                dungTuKhoa && dungTrangThai;

            dong.hidden = !hienThi;

            if (hienThi) {
                soDongHienThi++;
            }

        });

        const thongBaoTrong =
            document.getElementById(
                "khong_co_don_hang"
            );

        if (thongBaoTrong) {

            thongBaoTrong.hidden =
                soDongHienThi !== 0;

        }

    }

    oTimKiem?.addEventListener(
        "input", locDonHang
    );

    oTrangThai?.addEventListener(
        "change", locDonHang
    );

    /* BIEU DO DON HANG */

    const canvas = document.getElementById(
        "bieu_do_don_hang"
    );

    const duLieu = document.getElementById(
        "du_lieu_bieu_do"
    );

    if (canvas && duLieu) {

        const thongKe = JSON.parse(
            duLieu.textContent
        );

        const tong = thongKe.gia_tri.reduce(
            (a, b) => a + b, 0
        );

        if (typeof Chart === "undefined" || tong === 0) {

            const thongBao = document.createElement("p");

            thongBao.className = "du_lieu_trong";

            thongBao.textContent =
                tong === 0
                    ? "Chưa có dữ liệu đơn hàng."
                    : "Không tải được thư viện biểu đồ.";

            canvas.replaceWith(thongBao);

        } else {

            new Chart(canvas, {

                type: "doughnut",

                data: {

                    labels: thongKe.nhan,

                    datasets: [{

                        data: thongKe.gia_tri,

                        backgroundColor: [
                            "#d8a66d",
                            "#7897b6",
                            "#82a98a",
                            "#d28b80",
                            "#b7a89a"
                        ],

                        borderColor: "#ffffff",

                        borderWidth: 4,

                        hoverOffset: 7

                    }]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: "70%",

                    plugins: {

                        legend: {

                            position: "bottom",

                            labels: {

                                usePointStyle: true,

                                padding: 16,

                                font: {
                                    size: 11
                                }

                            }

                        }

                    }

                }

            });

        }

    }

});

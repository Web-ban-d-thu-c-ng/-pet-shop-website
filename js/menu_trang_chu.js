
document.addEventListener("DOMContentLoaded", function () {

    const danhSachMenu =
        document.querySelectorAll(".muc_menu");

    function dongTatCa() {

        danhSachMenu.forEach(function (muc) {

            muc.classList.remove("mo_menu");

            const nut = muc.querySelector(":scope > a");

            if (nut && muc.querySelector(".menu_con")) {
                nut.setAttribute("aria-expanded", "false");
            }

        });
    }

    danhSachMenu.forEach(function (muc) {

        const nutMenu = muc.querySelector(":scope > a");
        const menuCon = muc.querySelector(".menu_con");

        if (!nutMenu || !menuCon) return;

        nutMenu.setAttribute("aria-expanded", "false");

        nutMenu.addEventListener("click", function (suKien) {

            suKien.preventDefault();

            const dangMo =
                muc.classList.contains("mo_menu");

            dongTatCa();

            if (!dangMo) {
                muc.classList.add("mo_menu");
                nutMenu.setAttribute("aria-expanded", "true");
            }

        });

    });

    document.addEventListener("click", function (suKien) {

        if (!suKien.target.closest(".muc_menu")) {
            dongTatCa();
        }

    });

    document.addEventListener("keydown", function (suKien) {

        if (suKien.key === "Escape") {
            dongTatCa();
        }

    });

});

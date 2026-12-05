document.addEventListener("DOMContentLoaded", function () {

    const formHapus = document.querySelectorAll(".form-hapus-keranjang");

    formHapus.forEach(function (form) {
        form.addEventListener("submit", function (event) {

            const konfirmasi = confirm(
                "Apakah kamu yakin ingin menghapus produk ini dari keranjang?"
            );

            if (!konfirmasi) {
                event.preventDefault();
            }

        });
    });

});
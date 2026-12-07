// Satu-satunya JavaScript di aplikasi ini:
// menampilkan dialog konfirmasi untuk elemen yang punya atribut data-confirm
// (tombol Hapus dan tautan Logout). Jika pengguna menekan Cancel, aksi dibatalkan.
document.addEventListener("click", function (event) {
    const elemen = event.target.closest("[data-confirm]");

    if (elemen && !confirm(elemen.dataset.confirm)) {
        event.preventDefault();
    }
});

<?php
include_once "service/database.php";
require_once "fungsi.php";

$judul_halaman = "Detail Koleksi";
$nomor         = trim($_GET["no"] ?? "");      // String : nomor inventaris dari alamat
$koleksi       = false;

if ($nomor !== "") {
    $koleksi = ambil_satu(jalankan(
        "SELECT k.nomor_inventaris, k.judul_koleksi, k.deskripsi, k.gambar, k.tahun_pembuatan, k.tanggal_masuk,
                c.nama_kategori, t.nama_teknik
         FROM koleksi_batik AS k
         INNER JOIN kategori_koleksi AS c ON k.id_kategori = c.id_kategori
         INNER JOIN teknik_pembuatan AS t ON k.id_teknik = t.id_teknik
         WHERE k.nomor_inventaris = ? LIMIT 1",
        "s", [$nomor]
    ));
}

// Gambar: dari unggahan admin (kolom gambar) atau, bila tidak ada, dari folder images/ (BATIK + JUDUL HURUF BESAR)
$berkas_gambar = "";
if ($koleksi !== false) {
    $berkas_gambar = gambar_koleksi($koleksi["judul_koleksi"], $koleksi["gambar"] ?? "");
}

include "layout/header.php";
?>
    <main class="formulir-halaman halaman-katalog">
        <a href="katalog.php" class="tombol-kembali">Kembali ke katalog</a>

        <?php if ($koleksi === false): ?>
            <div class="hasil hasil-gagal" role="status">
                <p>Koleksi tidak ditemukan. Periksa nomor inventaris pada alamat, atau kembali ke <a href="katalog.php">katalog</a>.</p>
            </div>
        <?php else: ?>
            <?php if (isset($_GET["diubah"])): ?>
                <div class="hasil hasil-sukses" role="status"><p>Perubahan koleksi berhasil disimpan.</p></div>
            <?php endif; ?>
            <div class="judul-baris">
                <h2 class="halaman-judul"><?= e($koleksi["judul_koleksi"]) ?></h2>
                <?php if (adalah_admin()): ?>
                <div class="kartu-aksi">
                    <a href="edit_koleksi.php?no=<?= urlencode($koleksi["nomor_inventaris"]) ?>" class="tombol-edit">Edit</a>
                    <form action="hapus_koleksi.php" method="POST"
                          onsubmit="return confirm(<?= e(json_encode("Hapus koleksi \"" . $koleksi["judul_koleksi"] . "\"? Tindakan ini tidak dapat dibatalkan.", JSON_UNESCAPED_UNICODE)) ?>);">
                        <?= input_csrf() ?>
                        <input type="hidden" name="nomor_inventaris" value="<?= e($koleksi["nomor_inventaris"]) ?>">
                        <button type="submit" class="tombol-hapus">Hapus</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <div class="detail-koleksi">
                <?php if ($berkas_gambar !== ""): ?>
                    <img src="<?= e($berkas_gambar) ?>" alt="Batik <?= e($koleksi["judul_koleksi"]) ?>">
                <?php else: ?>
                    <div class="gambar-kosong" role="img" aria-label="Gambar belum tersedia">Gambar belum tersedia</div>
                <?php endif; ?>

                <table class="metadata">
                    <tbody>
                        <tr><th scope="row">Nomor Inventaris</th><td><?= e($koleksi["nomor_inventaris"]) ?></td></tr>
                        <tr><th scope="row">Judul Koleksi</th><td><?= e($koleksi["judul_koleksi"]) ?></td></tr>
                        <tr><th scope="row">Kategori</th><td><?= e($koleksi["nama_kategori"]) ?></td></tr>
                        <tr><th scope="row">Teknik Pembuatan</th><td><?= e($koleksi["nama_teknik"]) ?></td></tr>
                        <tr><th scope="row">Tahun Pembuatan</th><td><?= $koleksi["tahun_pembuatan"] !== null ? e($koleksi["tahun_pembuatan"]) : "Belum diketahui" ?></td></tr>
                        <tr><th scope="row">Tanggal Masuk</th><td><?= e(date("d-m-Y H:i", strtotime($koleksi["tanggal_masuk"]))) ?></td></tr>
                        <tr><th scope="row">Pengelola</th><td>Galeri Seni Batik Cirebon</td></tr>
                    </tbody>
                </table>
            </div>

            <section class="deskripsi-koleksi" aria-labelledby="judul-deskripsi">
                <h3 id="judul-deskripsi">Deskripsi Koleksi</h3>
                <?php if (trim((string) ($koleksi["deskripsi"] ?? "")) !== ""): ?>
                    <p><?= nl2br(e($koleksi["deskripsi"])) ?></p>
                <?php else: ?>
                    <p class="deskripsi-kosong">Deskripsi untuk koleksi ini belum tersedia.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
<?php include "layout/footer.php"; ?>
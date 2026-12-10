<?php
/*
 * detail_artikel.php
 * Halaman baca artikel gaya jurnal: judul, penulis, abstrak, daftar isi, pembahasan (isi artikel),
 * cara mengutip, lalu PDF (bila ada) yang dapat dibaca langsung atau diunduh.
 * Hanya artikel berstatus 'Diposting' yang tampil untuk pengunjung; admin boleh melihat semua
 * status sebagai pratinjau.
 * Isi pembahasan diambil dari kolom isi_artikel (lihat format_isi_artikel() di fungsi.php).
 */
require_once "fungsi.php";

$judul_halaman = "Detail Artikel";
$id            = (int) ($_GET["id"] ?? 0);
$artikel       = ($id > 0) ? ambil_artikel_id($id) : false;
$boleh_tampil  = ($artikel !== false && ($artikel["status_seleksi"] === "Diposting" || adalah_admin()));

$ada_pdf = false;
$isi     = ["html" => "", "daftar_isi" => [], "jumlah_kata" => 0];
$menit   = 1;
if ($boleh_tampil) {
    $judul_halaman = $artikel["judul_artikel"];
    if (($artikel["berkas_pdf"] ?? "") !== "") {
        $ada_pdf = is_file(__DIR__ . "/uploads/artikel/" . basename($artikel["berkas_pdf"]));
    }
    $isi = format_isi_artikel($artikel["isi_artikel"] ?? "");
    $jumlah_baca = ($isi["jumlah_kata"] > 0) ? $isi["jumlah_kata"] : (int) $artikel["jumlah_kata"];
    $menit       = max(1, (int) ceil($jumlah_baca / 200));   // perkiraan 200 kata per menit
}
$ada_isi = ($isi["html"] !== "");

include "layout/header.php";
?>
    <main class="formulir-halaman halaman-jurnal">
        <a href="artikel.php" class="tombol-kembali">Kembali ke daftar artikel</a>

        <?php if (!$boleh_tampil): ?>
            <div class="hasil hasil-gagal" role="status">
                <p>Artikel tidak ditemukan atau belum diterbitkan. Kembali ke <a href="artikel.php">daftar artikel</a>.</p>
            </div>
        <?php else: ?>
            <?php if ($artikel["status_seleksi"] !== "Diposting"): ?>
                <div class="hasil hasil-gagal" role="status"><p>Pratinjau admin: artikel ini belum terbit (status: <strong><?= e($artikel["status_seleksi"]) ?></strong>).</p></div>
            <?php endif; ?>

            <article class="jurnal">
                <header class="jurnal-kepala">
                    <p class="jurnal-label">Artikel Jurnal &middot; Galeri Seni Batik Cirebon</p>
                    <h2 class="jurnal-judul"><?= e($artikel["judul_artikel"]) ?></h2>
                    <div class="jurnal-penulis-baris">
                        <span class="jurnal-inisial" aria-hidden="true"><?= e(strtoupper(mb_substr($artikel["penulis"], 0, 1))) ?></span>
                        <div>
                            <p class="jurnal-penulis"><?= e($artikel["penulis"]) ?></p>
                            <p class="jurnal-meta">Diterbitkan <?= e(date("d-m-Y", strtotime($artikel["tanggal_posting"] ?? $artikel["tanggal_unggah"]))) ?> &middot; <?= (int) $jumlah_baca ?> kata &middot; &plusmn; <?= $menit ?> menit baca</p>
                        </div>
                    </div>

                    <div class="jurnal-aksi">
                        <?php if ($ada_isi): ?>
                            <a href="#pembahasan" class="tombol-tambah">Baca Pembahasan</a>
                        <?php endif; ?>
                        <?php if ($ada_pdf): ?>
                            <a href="#baca-pdf" class="tombol-unduh">Baca PDF</a>
                            <a href="uploads/artikel/<?= e(basename($artikel["berkas_pdf"])) ?>" class="tombol-unduh" download>&#x2B07; Unduh PDF</a>
                        <?php endif; ?>
                    </div>
                </header>

                <section class="jurnal-abstrak-kotak" aria-labelledby="judul-abstrak">
                    <h3 class="jurnal-bagian" id="judul-abstrak">Abstrak</h3>
                    <p class="jurnal-abstrak"><?= nl2br(e($artikel["abstrak"])) ?></p>
                </section>

                <?php if (count($isi["daftar_isi"]) >= 2): ?>
                <nav class="jurnal-daftar-isi" aria-label="Daftar isi artikel">
                    <h3 class="jurnal-bagian">Daftar Isi</h3>
                    <ol>
                        <?php foreach ($isi["daftar_isi"] as $id_bagian => $judul_bagian): ?>
                            <li><a href="#<?= e($id_bagian) ?>"><?= e($judul_bagian) ?></a></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
                <?php endif; ?>

                <section class="jurnal-isi" id="pembahasan" aria-labelledby="judul-pembahasan">
                    <h3 class="jurnal-bagian" id="judul-pembahasan">Pembahasan</h3>
                    <?php if ($ada_isi): ?>
                        <div class="jurnal-teks"><?= $isi["html"] /* sudah di-escape di format_isi_artikel() */ ?></div>
                    <?php else: ?>
                        <p class="hasil hasil-gagal">Pembahasan lengkap artikel ini belum ditambahkan<?= $ada_pdf ? ". Silakan baca teks lengkap pada berkas PDF di bawah." : "." ?></p>
                    <?php endif; ?>
                </section>

                <section class="jurnal-sitasi-kotak" aria-labelledby="judul-sitasi">
                    <h3 class="jurnal-bagian" id="judul-sitasi">Cara Mengutip (APA 7)</h3>
                    <p class="sitasi"><?= e(format_sitasi($artikel["penulis"], $artikel["tahun_terbit"], $artikel["judul_artikel"])) ?></p>
                </section>

                <?php if ($ada_pdf): ?>
                <section id="baca-pdf" aria-labelledby="judul-pdf">
                    <h3 class="jurnal-bagian" id="judul-pdf">Teks Lengkap (PDF)</h3>
                    <iframe class="jurnal-pdf" src="uploads/artikel/<?= e(basename($artikel["berkas_pdf"])) ?>" title="PDF: <?= e($artikel["judul_artikel"]) ?>"></iframe>
                    <p class="form-bantuan" style="margin-left:0;">Jika PDF tidak tampil di peramban, gunakan tombol <strong>Unduh PDF</strong>.</p>
                </section>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </main>
<?php include "layout/footer.php"; ?>
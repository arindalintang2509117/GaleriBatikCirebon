<?php
require_once "fungsi.php";

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman  = "Artikel";
$login_berhasil = isset($_SESSION["id_anggota"]);   // Boolean : status login dari sesi
$kata_kunci     = trim($_GET["q"] ?? "");           // String  : kata kunci pencarian
$jumlah_tampil  = 0;                                // Integer : jumlah artikel yang cocok
$admin          = adalah_admin();                   // Boolean : true bila yang login berperan admin
$lihat_publik   = (($_GET["tampilan"] ?? "") === "pengunjung");   // Boolean : admin melihat tampilan pengunjung
$panel_admin    = ($admin && !$lihat_publik);                     // Boolean : tampilkan panel admin (sidebar + kiriman)
$terhapus       = isset($_GET["terhapus"]);                       // Boolean : artikel baru saja dihapus
$hapus_gagal    = isset($_GET["hapus_gagal"]);                    // Boolean : penghapusan gagal
$pesan_aksi     = $_GET["pesan"] ?? "";                           // String  : hasil tombol Posting / Revisi (dari proses_artikel.php)

// Filter status untuk daftar kiriman (hanya dipakai admin)
$daftar_status = daftar_status_artikel();
$filter        = $_GET["status"] ?? "Semua";
if (!in_array($filter, $daftar_status, true)) {
    $filter = "Semua";
}

// ===================== AMBIL DATA DARI MYSQL =====================
$artikel_tampil = $panel_admin ? [] : ambil_artikel_terbit($kata_kunci);

// SITASI APA 7 disusun untuk setiap artikel (ITERATION)
foreach ($artikel_tampil as $i => $a) {
    $artikel_tampil[$i]["sitasi"] = format_sitasi($a["penulis"], $a["tahun_terbit"], $a["judul_artikel"]);
}
$jumlah_tampil = count($artikel_tampil);

// Kiriman pengguna (semua status): hanya diambil bila yang login admin
$kiriman       = $panel_admin ? ambil_kiriman_admin($filter) : [];
$jumlah_status = $panel_admin ? hitung_kiriman_per_status() : [];

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
<?php if ($panel_admin): ?>
    <main class="halaman-koleksi halaman-admin-artikel">
        <section class="koleksi-isi" id="kiriman-admin">
            <div class="judul-baris">
                <h2 class="halaman-judul">Kiriman Artikel</h2>
            </div>
            <?php if ($terhapus): ?>
                <div class="hasil hasil-sukses" role="status"><p>Artikel berhasil dihapus.</p></div>
            <?php endif; ?>
            <?php if ($hapus_gagal): ?>
                <div class="hasil hasil-gagal" role="status"><p>Artikel tidak dapat dihapus. Silakan coba lagi.</p></div>
            <?php endif; ?>
            <?php if ($pesan_aksi === "diposting"): ?>
                <div class="hasil hasil-sukses" role="status"><p>Artikel berhasil diposting dan kini tampil di halaman Artikel untuk pengunjung.</p></div>
            <?php elseif ($pesan_aksi === "revisi"): ?>
                <div class="hasil hasil-sukses" role="status"><p>Permintaan revisi beserta catatannya tersimpan. Status artikel menjadi Revisi.</p></div>
            <?php elseif ($pesan_aksi === "catatan_kurang"): ?>
                <div class="hasil hasil-gagal" role="status"><p>Catatan revisi wajib diisi (10-1.000 karakter) agar penulis tahu apa yang perlu diperbaiki.</p></div>
            <?php elseif ($pesan_aksi === "gagal"): ?>
                <div class="hasil hasil-gagal" role="status"><p>Aksi tidak dapat dijalankan. Hanya artikel berstatus Lolos Seleksi yang bisa diposting atau direvisi.</p></div>
            <?php endif; ?>
            <p class="form-pengantar">Bagian ini hanya terlihat oleh admin. Menampilkan <strong><?= count($kiriman) ?></strong> artikel<?= $filter !== "Semua" ? " berstatus \"" . e($filter) . "\"" : "" ?>.</p>

            <?php foreach ($kiriman as $k): ?>
                <?php
                    $kriteria   = hitung_kriteria($k);   // pemeriksaan awal otomatis (skor dihitung ulang dari kriteria)
                    $nama_naskah = basename((string) $k["nama_berkas"]);
                    $ada_naskah  = ($nama_naskah !== "" && is_file(__DIR__ . "/uploads/artikel/" . $nama_naskah));
                ?>
                <article class="artikel-item admin-artikel">
                    <div class="admin-artikel-kepala">
                        <h3><?= e($k["judul_artikel"]) ?></h3>
                        <span class="status status-<?= e(str_replace(" ", "-", strtolower($k["status_seleksi"]))) ?>"><?= e($k["status_seleksi"]) ?></span>
                    </div>
                    <p class="artikel-meta">
                        Pengunggah: <strong><?= e($k["penulis"]) ?></strong> (<?= e($k["email_penulis"]) ?>) &middot; <?= e($k["kategori_anggota"]) ?><br>
                        Diunggah <?= e(date("d-m-Y H:i", strtotime($k["tanggal_unggah"]))) ?> &middot; <?= (int) $k["jumlah_kata"] ?> kata &middot; sumber terlama <?= e($k["tahun_sumber_terlama"]) ?>
                    </p>
                    <p><?= e($k["abstrak"]) ?></p>
                    <p class="pemeriksaan">
                        Pemeriksaan awal:
                        <span class="<?= $kriteria["tema"] ? "ok" : "tidak" ?>">Tema batik <?= $kriteria["tema"] ? "&#10003;" : "&#10007;" ?></span>
                        <span class="<?= $kriteria["sitasi"] ? "ok" : "tidak" ?>">Sitasi <?= $kriteria["sitasi"] ? "&#10003;" : "&#10007;" ?></span>
                        <span class="<?= (int) $k["orisinal"] === 1 ? "ok" : "tidak" ?>">Orisinal <?= (int) $k["orisinal"] === 1 ? "&#10003;" : "&#10007;" ?></span>
                        &middot; skor <strong><?= $kriteria["skor"] ?>/3</strong>
                    </p>
                    <p class="admin-berkas">
                        <?php if ($ada_naskah): ?>
                            <a href="uploads/artikel/<?= e($nama_naskah) ?>" download>&#x2B07; Unduh naskah lama (<?= e($nama_naskah) ?>)</a> &middot;
                        <?php endif; ?>
                        <a href="detail_artikel.php?id=<?= (int) $k["id_artikel"] ?>">Pratinjau halaman baca &gt;</a>
                    </p>
                    <?php if ($k["status_seleksi"] === "Revisi" && trim((string) $k["catatan_revisi"]) !== ""): ?>
                        <div class="catatan-revisi">
                            <strong>Catatan revisi dari admin:</strong>
                            <p><?= nl2br(e($k["catatan_revisi"])) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($k["status_seleksi"] === "Diposting" && !empty($k["tanggal_posting"])): ?>
                        <p class="admin-berkas">Diposting <?= e(date("d-m-Y H:i", strtotime($k["tanggal_posting"]))) ?> &middot; tampil untuk pengunjung di halaman Artikel.</p>
                    <?php endif; ?>
                    <div class="kartu-aksi kartu-aksi-kiri">
                        <?php if ($k["status_seleksi"] === "Lolos Seleksi"): ?>
                            <form action="proses_artikel.php" method="POST" class="aksi-posting"
                                  onsubmit="return confirm(<?= e(json_encode("Posting artikel \"" . $k["judul_artikel"] . "\"? Artikel akan langsung tampil untuk pengunjung.", JSON_UNESCAPED_UNICODE)) ?>);">
                                <?= input_csrf() ?>
                                <input type="hidden" name="id_artikel" value="<?= (int) $k["id_artikel"] ?>">
                                <input type="hidden" name="status" value="<?= e($filter) ?>">
                                <input type="hidden" name="aksi" value="posting">
                                <button type="submit" class="tombol-posting">Posting</button>
                            </form>
                            <details class="revisi-kotak">
                                <summary class="tombol-revisi">Revisi</summary>
                                <form action="proses_artikel.php" method="POST" class="revisi-form">
                                    <?= input_csrf() ?>
                                    <input type="hidden" name="id_artikel" value="<?= (int) $k["id_artikel"] ?>">
                                    <input type="hidden" name="status" value="<?= e($filter) ?>">
                                    <input type="hidden" name="aksi" value="revisi">
                                    <label for="catatan-<?= (int) $k["id_artikel"] ?>">Catatan revisi untuk penulis</label>
                                    <textarea id="catatan-<?= (int) $k["id_artikel"] ?>" name="catatan" rows="4" minlength="10" maxlength="1000" required
                                              placeholder="Tuliskan bagian yang perlu diperbaiki (10-1.000 karakter)..."></textarea>
                                    <button type="submit" class="tombol-revisi-kirim">Kirim Revisi</button>
                                </form>
                            </details>
                        <?php endif; ?>
                        <form action="hapus_artikel.php" method="POST" class="aksi-hapus"
                              onsubmit="return confirm(<?= e(json_encode("Hapus artikel \"" . $k["judul_artikel"] . "\"? Tindakan ini tidak dapat dibatalkan.", JSON_UNESCAPED_UNICODE)) ?>);">
                            <?= input_csrf() ?>
                            <input type="hidden" name="id_artikel" value="<?= (int) $k["id_artikel"] ?>">
                            <input type="hidden" name="status" value="<?= e($filter) ?>">
                            <button type="submit" class="tombol-hapus">Hapus</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (count($kiriman) === 0): ?>
                <p class="hasil hasil-gagal">Belum ada kiriman artikel<?= $filter !== "Semua" ? " dengan status \"" . e($filter) . "\"" : "" ?>.</p>
            <?php endif; ?>
        </section>

        <aside class="katalog-samping" aria-label="Menu admin artikel">
            <h3>Kiriman Pengguna:</h3>
            <ul class="admin-menu">
                <?php foreach ($daftar_status as $st): ?>
                    <li>
                        <a href="artikel.php?status=<?= urlencode($st) ?>" class="<?= $filter === $st ? "aktif" : "" ?>"<?= $filter === $st ? ' aria-current="page"' : "" ?>>
                            <span><?= e($st) ?></span>
                            <span class="jumlah"><?= (int) ($jumlah_status[$st] ?? 0) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <h3>Pintasan:</h3>
            <a href="unggah.php" class="tombol-terapkan">Unggah Artikel</a>
            <a href="artikel.php?tampilan=pengunjung" class="tombol-samping-garis">Lihat tampilan pengunjung</a>
        </aside>
    </main>
<?php else: ?>
    <main class="formulir-halaman">
        <?php if ($admin && $lihat_publik): ?>
            <div class="hasil hasil-sukses" role="status"><p>Anda melihat tampilan pengunjung. <a href="artikel.php">Kembali ke panel admin</a>.</p></div>
        <?php endif; ?>

        <section id="daftar-artikel">
            <h2 class="halaman-judul">Artikel</h2>
            <p class="form-pengantar">Siapa saja boleh membaca abstrak, melihat sitasi, dan mencari artikel di sini tanpa perlu login.
                <?php if ($kata_kunci !== ""): ?>
                    Menampilkan <strong><?= $jumlah_tampil ?></strong> artikel untuk kata kunci "<strong><?= e($kata_kunci) ?></strong>".
                <?php endif; ?>
            </p>

            <?php foreach ($artikel_tampil as $a): ?>
            <article class="artikel-item">
                <h3><?= e($a["judul_artikel"]) ?></h3>
                <p class="artikel-meta"><?= e($a["penulis"]) ?> &middot; <?= e($a["tahun_terbit"]) ?></p>
                <p><?= e($a["abstrak"]) ?></p>
                <p class="artikel-baca"><a href="detail_artikel.php?id=<?= (int) $a["id_artikel"] ?>">Baca selengkapnya &gt;</a></p>
                <details>
                    <summary>Lihat sitasi (APA 7)</summary>
                    <p class="sitasi"><?= e($a["sitasi"]) ?></p>
                </details>
            </article>
            <?php endforeach; ?>

            <?php if ($jumlah_tampil === 0): ?>
                <p class="hasil hasil-gagal">Tidak ada artikel yang cocok<?= $kata_kunci !== "" ? " dengan kata kunci \"" . e($kata_kunci) . "\"" : "" ?>. <a href="artikel.php">Tampilkan semua artikel</a>.</p>
            <?php endif; ?>
        </section>

        <section id="unggah-artikel">
            <h3 class="metadata-judul">Unggah Artikel</h3>
            <?php if ($login_berhasil): ?>
                <p class="form-pengantar">Kamu sudah masuk sebagai <strong><?= e($_SESSION["nama"]) ?></strong>, jadi kamu dapat mengunggah artikel.</p>
                <a href="unggah.php" class="tombol-kirim">Unggah Artikel</a>
            <?php else: ?>
                <div class="hasil hasil-gagal" role="status">
                    <p>Untuk mengunggah artikel, kamu perlu punya akun dan login terlebih dahulu.</p>
                    <p><a href="anggota.php?tab=masuk">Masuk</a> atau <a href="anggota.php">buat akun baru</a>.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php endif; ?>
<?php include "layout/footer.php"; ?>
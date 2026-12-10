<?php
require_once "fungsi.php";

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman    = "Unggah Artikel";
$tahun_min        = TAHUN_MIN_SUMBER;   // Integer : tahun terlama sumber rujukan
$kata_min         = 800;                // Integer : batas bawah panjang artikel
$kata_maks        = 2500;               // Integer : batas atas panjang artikel
$login_berhasil   = isset($_SESSION["id_anggota"]);   // Boolean : status login dari sesi
$nama_pengunjung  = $_SESSION["nama"] ?? "";
$kategori_anggota = $_SESSION["kategori"] ?? "";
$tampil_hasil     = false;
$setuju           = false;
$ada_pustaka      = false;
$orisinal         = false;
$pesan            = "";
$jenis_pesan      = "info";
$status_artikel   = "";
$skor             = 0;
$id_artikel_baru  = 0;                  // Integer : id artikel yang baru disimpan
$judul            = "";
$abstrak          = "";
$isi_artikel      = "";                // String : isi artikel yang ditulis pengguna
$isi_maks         = 50000;             // Integer : batas panjang isi artikel (karakter)
$jumlah_kata      = 0;                 // Integer : dihitung otomatis dari isi artikel
$tahun_terlama    = 0;
$judul_kata       = 0;

// ===================== PEMROSESAN FORMULIR ARTIKEL =====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tampil_hasil  = true;
    $judul         = trim($_POST["judul"] ?? "");
    $abstrak       = trim($_POST["abstrak"] ?? "");
    $isi_artikel   = trim(str_replace("\r\n", "\n", $_POST["isi_artikel"] ?? ""));
    $jumlah_kata   = ($isi_artikel === "") ? 0 : count(preg_split("/\s+/u", $isi_artikel, -1, PREG_SPLIT_NO_EMPTY));
    $tahun_terlama = (int) ($_POST["tahun_terlama"] ?? 0);
    $ada_pustaka   = isset($_POST["ada_pustaka"]);
    $orisinal      = isset($_POST["orisinal"]);
    $setuju        = isset($_POST["setuju"]);

    // SELECTION 1: pengiriman artikel hanya boleh dilakukan setelah login
    if (!$login_berhasil) {
        $pesan       = "Silakan login terlebih dahulu sebelum mengunggah artikel.";
        $jenis_pesan = "gagal";
    } else {
        // Hitung jumlah kata judul
        $judul_kata = count(preg_split("/\s+/u", $judul, -1, PREG_SPLIT_NO_EMPTY));

        // SELECTION 2: validasi syarat pengiriman artikel (diperiksa berurutan)
        if (!$setuju) {
            $pesan       = "Pernyataan persetujuan wajib disetujui sebelum mengunggah artikel.";
            $jenis_pesan = "gagal";
        } elseif ($judul === "" || $abstrak === "" || $isi_artikel === "") {
            $pesan       = "Judul, abstrak, dan isi artikel wajib diisi.";
            $jenis_pesan = "gagal";
        } elseif (mb_strlen($isi_artikel) > $isi_maks) {
            $pesan       = "Isi artikel maksimal " . number_format($isi_maks, 0, ",", ".") . " karakter (saat ini " . number_format(mb_strlen($isi_artikel), 0, ",", ".") . " karakter).";
            $jenis_pesan = "gagal";
        } elseif ($judul_kata < 8 || $judul_kata > 15) {
            $pesan       = "Judul harus terdiri dari 8-15 kata (saat ini " . $judul_kata . " kata).";
            $jenis_pesan = "gagal";
        } elseif ($jumlah_kata < $kata_min || $jumlah_kata > $kata_maks) {
            $pesan       = "Panjang artikel harus " . $kata_min . "-" . $kata_maks . " kata (saat ini " . $jumlah_kata . " kata).";
            $jenis_pesan = "gagal";
        } else {
            // Hitung kriteria seleksi (tema, sitasi, orisinal), lalu tentukan statusnya
            $kriteria = hitung_kriteria([
                "judul_artikel"        => $judul,
                "abstrak"              => $abstrak,
                "ada_pustaka"          => $ada_pustaka ? 1 : 0,
                "tahun_sumber_terlama" => $tahun_terlama,
                "orisinal"             => $orisinal ? 1 : 0,
            ]);
            $skor           = $kriteria["skor"];
            $status_artikel = tentukan_status($kriteria);

            // Simpan artikel ke tabel artikel (INSERT). Artikel ditulis langsung di formulir, jadi tidak ada berkas.
            $id_artikel_baru = tambah_artikel((int) $_SESSION["id_anggota"], [
                "judul"         => $judul,
                "abstrak"       => $abstrak,
                "isi"           => $isi_artikel,
                "nama_berkas"   => "",
                "jumlah_kata"   => $jumlah_kata,
                "tahun_terlama" => $tahun_terlama,
                "ada_pustaka"   => $ada_pustaka,
                "orisinal"      => $orisinal,
                "status"        => $status_artikel,
            ]);

            $pesan       = "Artikel berhasil dikirim dan disimpan ke basis data.";
            $jenis_pesan = "sukses";
        }
    }
}

// ===================== ITERATION: tabel artikel terbaru dari MySQL =====================
$hasil_seleksi = [];
foreach ((adalah_admin() ? ambil_antrean(10) : []) as $baris) {   // daftar kiriman hanya untuk admin
    $kriteria = hitung_kriteria($baris);   // skor dihitung dari kriteria, tidak diambil dari tabel
    $hasil_seleksi[] = [
        "judul"   => $baris["judul_artikel"],
        "penulis" => $baris["penulis"],
        "skor"    => $kriteria["skor"],
        "status"  => $baris["status_seleksi"],
        "baru"    => ((int) $baris["id_artikel"] === $id_artikel_baru),
    ];
}

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
    <main class="formulir-halaman">
        <section id="tentang">
            <h2 class="halaman-judul">Unggah Artikel</h2>
            <p class="form-pengantar">Semua anggota yang sudah login dapat mengirim artikel tentang batik, tidak harus peneliti, selama mengikuti syarat penulisan. Belum punya akun? <a href="anggota.php">Daftar di sini</a>. Membaca artikel tidak memerlukan login, silakan kunjungi <a href="artikel.php">halaman Artikel</a>.</p>
        </section>

        <section id="syarat" class="syarat">
            <h3 class="metadata-judul">Ringkasan Syarat Penulisan Artikel</h3>
            <ol>
                <li>Pengirim memiliki akun aktif dan sudah login.</li>
                <li>Artikel membahas batik atau kesenian batik; ditulis dalam Bahasa Indonesia atau Inggris.</li>
                <li>Judul 8-15 kata; panjang artikel <?= $kata_min ?>-<?= number_format($kata_maks, 0, ",", ".") ?> kata, dihitung otomatis dari isi artikel yang Anda tulis.</li>
                <li>Isi artikel ditulis langsung pada formulir di bawah, tidak perlu mengunggah berkas.</li>
                <li>Sitasi dan daftar pustaka memakai APA 7, dengan sumber rujukan tahun <?= $tahun_min ?> ke atas.</li>
                <li>Artikel orisinal dan penulis menyetujui pernyataan persetujuan pengiriman.</li>
            </ol>
            <p class="form-bantuan" style="margin-left:0;">Ketentuan lengkap: dokumen Syarat dan Ketentuan Pengiriman Artikel.</p>
        </section>

        <?php if ($tampil_hasil): ?>
        <section id="hasil" class="hasil hasil-<?= e($jenis_pesan) ?>" role="status">
            <h3>Hasil Pemrosesan</h3>
            <p><?= e($pesan) ?></p>
            <?php if ($status_artikel !== ""): ?>
                <p>Artikel: <strong><?= e($judul) ?></strong><br>
                   Skor: <strong><?= $skor ?> dari 3</strong> &middot; Status: <strong><?= e($status_artikel) ?></strong></p>
                <?php if ($status_artikel === "Lolos Seleksi"): ?>
                    <p>Artikelmu lolos seleksi awal. Artikel akan tampil di halaman Artikel setelah diposting oleh admin, atau dikembalikan dengan catatan bila perlu direvisi.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <section id="unggah">
            <?php if ($login_berhasil): ?>
            <form class="form-kartu" action="unggah.php#hasil" method="POST">
                <fieldset>
                    <legend>Anggota</legend>
                    <p>Masuk sebagai <strong><?= e($nama_pengunjung) ?></strong> (<?= e($kategori_anggota) ?>). <a class="tautan-tab" href="keluar.php">Keluar</a></p>
                </fieldset>

                <fieldset>
                    <legend>Data Artikel</legend>
                    <label for="judul">Judul Artikel <span class="wajib">*</span></label>
                    <input type="text" id="judul" name="judul" placeholder="Judul 8-15 kata yang menggambarkan isi artikel" required value="<?= e($judul) ?>">

                    <label for="abstrak">Abstrak <span class="wajib">*</span></label>
                    <textarea id="abstrak" name="abstrak" rows="4" placeholder="Ringkasan artikel..." required><?= e($abstrak) ?></textarea>

                    <label for="isi_artikel">Isi Artikel <span class="wajib">*</span></label>
                    <textarea id="isi_artikel" name="isi_artikel" rows="16" placeholder="Tulis isi artikel di sini..." required><?= e($isi_artikel) ?></textarea>
                    <small class="form-bantuan" id="hitung-kata" data-min="<?= $kata_min ?>" data-maks="<?= $kata_maks ?>">Jumlah kata: <strong id="angka-kata"><?= $jumlah_kata ?></strong> (syarat <?= $kata_min ?>-<?= number_format($kata_maks, 0, ",", ".") ?> kata, dihitung otomatis).</small>
                    <small class="form-bantuan">Pisahkan paragraf dengan satu baris kosong. Awali baris dengan <code>## </code> untuk membuat subjudul (otomatis masuk daftar isi) atau dengan <code>- </code> untuk daftar berbutir. Maksimal <?= number_format($isi_maks, 0, ",", ".") ?> karakter.</small>

                    <label for="tahun_terlama">Tahun Sumber Rujukan Terlama <span class="wajib">*</span></label>
                    <input type="number" id="tahun_terlama" name="tahun_terlama" min="1901" max="<?= date("Y") ?>" placeholder="Contoh: 2018" required value="<?= $tahun_terlama > 0 ? $tahun_terlama : "" ?>">
                    <small class="form-bantuan">Sumber rujukan sebaiknya tahun <?= $tahun_min ?> ke atas.</small>
                </fieldset>

                <fieldset>
                    <legend>Pernyataan Penulis</legend>
                    <label class="form-pilihan"><input type="checkbox" name="ada_pustaka" value="ya" <?= $ada_pustaka ? "checked" : "" ?>> Artikel menyertakan sitasi dan daftar pustaka (APA 7)</label>
                    <label class="form-pilihan"><input type="checkbox" name="orisinal" value="ya" <?= $orisinal ? "checked" : "" ?>> Saya menyatakan artikel ini orisinal dan tidak melanggar hak cipta</label>
                    <label class="form-pilihan"><input type="checkbox" name="setuju" value="ya" required <?= $setuju ? "checked" : "" ?>> Saya menyetujui syarat dan ketentuan pengiriman artikel <span class="wajib">*</span></label>
                </fieldset>

                <div class="form-aksi">
                    <button type="submit" class="tombol-kirim">Unggah Artikel</button>
                    <button type="reset" class="tombol-reset">Kosongkan</button>
                </div>
            </form>
            <?php else: ?>
            <div class="hasil hasil-gagal" role="status">
                <h3>Login diperlukan</h3>
                <p>Untuk mengunggah artikel, silakan login terlebih dahulu.</p>
                <p><a href="anggota.php?tab=masuk">Masuk</a> atau <a href="anggota.php">buat akun baru</a>.</p>
            </div>
            <?php endif; ?>
        </section>

        <?php if (adalah_admin()): ?>
        <section id="antrean">
            <h3 class="metadata-judul">Artikel Terbaru dan Hasil Seleksi (khusus admin)</h3>
            <table class="tabel-seleksi">
                <thead>
                    <tr><th>No</th><th>Judul Artikel</th><th>Penulis</th><th>Skor</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($hasil_seleksi as $no => $baris): ?>
                    <tr<?= $baris["baru"] ? ' class="baris-baru"' : "" ?>>
                        <td><?= $no + 1 ?></td>
                        <td><?= e($baris["judul"]) ?><?= $baris["baru"] ? " <em>(baru)</em>" : "" ?></td>
                        <td><?= e($baris["penulis"]) ?></td>
                        <td><?= $baris["skor"] ?>/3</td>
                        <td><span class="status status-<?= e(str_replace(" ", "-", strtolower($baris["status"]))) ?>"><?= e($baris["status"]) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($hasil_seleksi) === 0): ?>
                    <tr><td colspan="5">Belum ada artikel di basis data.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php endif; ?>
    </main>
    <script>
        // Penghitung kata otomatis pada kolom isi artikel
        (function () {
            var kolom = document.getElementById("isi_artikel");
            var angka = document.getElementById("angka-kata");
            var info  = document.getElementById("hitung-kata");
            if (!kolom || !angka || !info) { return; }
            var min = parseInt(info.getAttribute("data-min"), 10);
            var maks = parseInt(info.getAttribute("data-maks"), 10);
            function hitung() {
                var teks = kolom.value.trim();
                var jumlah = teks === "" ? 0 : teks.split(/\s+/).length;
                angka.textContent = jumlah;
                info.style.color = (jumlah >= min && jumlah <= maks) ? "#6fdc8c" : "";
            }
            kolom.addEventListener("input", hitung);
            if (kolom.form) {
                kolom.form.addEventListener("reset", function () { setTimeout(hitung, 0); });
            }
            hitung();
        })();
    </script>
<?php include "layout/footer.php"; ?>
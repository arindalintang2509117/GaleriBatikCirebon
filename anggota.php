<?php
require_once "fungsi.php";

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman = "Keanggotaan";
$mode_polos    = true;
$tab_aktif     = "daftar";
$sudah_login   = isset($_SESSION["id_anggota"]);

$pesan_daftar = "";
$jenis_daftar = "info";
$pesan_masuk  = "";
$jenis_masuk  = "info";

$nama = $tgl_lahir = $email = $wa = $sandi = $kategori = $lembaga = $alasan = "";
$minat = [];
$email_masuk = "";
$sandi_masuk = "";
$email_terdaftar = false;
$login_berhasil  = false;

// Daftar pilihan yang diizinkan (kode => label). Label sama persis dengan nilai ENUM di tabel.
$daftar_kategori = [
    "pelajar"   => "Pelajar / Mahasiswa",
    "umum"      => "Umum",
    "peneliti"  => "Peneliti / Akademisi",
    "pengrajin" => "Pengrajin / Pelaku Usaha Batik",
];
$daftar_minat = [
    "keraton" => "Motif Keraton",
    "pesisir" => "Motif Pesisir",
    "lukisan" => "Lukisan Batik",
];
$daftar_lembaga = [
    "sekolah"            => "Sekolah",
    "perguruan-tinggi"   => "Perguruan Tinggi",
    "museum-galeri"      => "Museum / Galeri",
    "perpustakaan-arsip" => "Perpustakaan / Arsip",
    "komunitas"          => "Komunitas Batik",
    "usaha"              => "Usaha / Industri Batik",
    "lainnya"            => "Lainnya",
];

if (($_GET["tab"] ?? "") === "masuk") {
    $tab_aktif = "masuk";
}

// ===================== PEMROSESAN FORMULIR =====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "daftar") {
        // ---------- PENDAFTARAN ANGGOTA ----------
        $tab_aktif = "daftar";
        $nama      = trim($_POST["nama"] ?? "");
        $tgl_lahir = trim($_POST["tgl_lahir"] ?? "");
        $email     = trim($_POST["email"] ?? "");
        $wa        = trim($_POST["wa"] ?? "");
        $sandi     = $_POST["sandi"] ?? "";
        $kategori  = $_POST["kategori"] ?? "";
        $lembaga   = $_POST["lembaga"] ?? "";
        $alasan    = trim($_POST["alasan"] ?? "");
        $minat     = array_values(array_intersect((array) ($_POST["minat"] ?? []), array_keys($daftar_minat)));

        // Validasi tanggal lahir: format Y-m-d, tanggal nyata, dan bukan di masa depan
        $tgl_obj   = DateTime::createFromFormat("Y-m-d", $tgl_lahir);
        $tgl_valid = ($tgl_obj !== false
                      && $tgl_obj->format("Y-m-d") === $tgl_lahir
                      && $tgl_obj <= new DateTime("today"));

        // SELECTION: pemeriksaan berurutan, pesan muncul pada syarat pertama yang gagal
        if ($nama === "" || $tgl_lahir === "" || $email === "" || $wa === "" || $sandi === "" || $kategori === "" || $lembaga === "") {
            $pesan_daftar = "Lengkapi semua kolom yang wajib diisi.";
            $jenis_daftar = "gagal";
        } elseif (!preg_match('/^[A-Za-z .\'\-]{3,60}$/', $nama)) {
            $pesan_daftar = "Nama hanya boleh berisi huruf dan spasi (3-60 karakter).";
            $jenis_daftar = "gagal";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan_daftar = "Format email tidak valid.";
            $jenis_daftar = "gagal";
        } elseif (!preg_match('/^08[0-9]{8,11}$/', $wa)) {
            $pesan_daftar = "Nomor WhatsApp harus diawali 08 dan berisi 10-13 angka.";
            $jenis_daftar = "gagal";
        } elseif (strlen($sandi) < 8 || !preg_match('/[A-Za-z]/', $sandi) || !preg_match('/[0-9]/', $sandi)) {
            $pesan_daftar = "Kata sandi minimal 8 karakter dan memuat huruf serta angka.";
            $jenis_daftar = "gagal";
        } elseif (!$tgl_valid) {
            $pesan_daftar = "Tanggal lahir tidak valid.";
            $jenis_daftar = "gagal";
        } elseif (!isset($daftar_kategori[$kategori]) || !isset($daftar_lembaga[$lembaga])) {
            $pesan_daftar = "Kategori anggota atau jenis lembaga tidak dikenali.";
            $jenis_daftar = "gagal";
        } else {
            // Cek email kembar langsung ke basis data (SELECT ... WHERE email = ?)
            $email_terdaftar = (cari_anggota_email($email) !== false);

            if ($email_terdaftar) {
                $pesan_daftar = "Email sudah terdaftar. Silakan masuk atau gunakan email lain.";
                $jenis_daftar = "gagal";
            } else {
                // Ubah kode minat menjadi label (sama dengan nama_kategori di tabel kategori_koleksi)
                $minat_labels = [];
                foreach ($minat as $kode) {
                    $minat_labels[] = $daftar_minat[$kode];
                }

                // Simpan anggota baru (INSERT ke tabel anggota dan minat_anggota)
                $id_baru = tambah_anggota([
                    "nama"       => $nama,
                    "email"      => $email,
                    "wa"         => $wa,
                    "tgl_lahir"  => $tgl_lahir,
                    "sandi_hash" => password_hash($sandi, PASSWORD_DEFAULT),
                    "kategori"   => $daftar_kategori[$kategori],
                    "lembaga"    => $daftar_lembaga[$lembaga],
                    "alasan"     => $alasan,
                ], $minat_labels);

                if ($id_baru === false) {
                    $pesan_daftar = "Pendaftaran gagal disimpan. Silakan coba lagi.";
                    $jenis_daftar = "gagal";
                } else {
                    // Setelah mendaftar, anggota langsung masuk lalu mengatur profil
                    atur_sesi(cari_anggota_id($id_baru));
                    header("Location: profil.php");
                    exit;
                }
            }
        }
    } elseif ($aksi === "masuk") {
        // ---------- LOGIN ANGGOTA ----------
        $tab_aktif   = "masuk";
        $email_masuk = trim($_POST["email"] ?? "");
        $sandi_masuk = $_POST["sandi"] ?? "";

        if ($email_masuk === "" || $sandi_masuk === "") {
            $pesan_masuk = "Email dan kata sandi wajib diisi.";
            $jenis_masuk = "gagal";
        } else {
            // Cari anggota di basis data berdasarkan email (hasil: satu baris atau false)
            $data_anggota = cari_anggota_email($email_masuk);

            // SELECTION: mencocokkan kata sandi dan memeriksa status akun
            if ($data_anggota !== false && password_verify($sandi_masuk, $data_anggota["kata_sandi"])) {
                if ($data_anggota["status_akun"] === "aktif") {
                    $login_berhasil = true;
                    atur_sesi($data_anggota);
                    header("Location: index.php");
                    exit;
                } else {
                    $pesan_masuk = "Akun Anda tidak aktif. Hubungi pengelola galeri.";
                    $jenis_masuk = "gagal";
                }
            } else {
                $pesan_masuk = "Email atau kata sandi salah.";
                $jenis_masuk = "gagal";
            }
        }
    }
}

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
    <main class="formulir-halaman halaman-akun">
        <h2 class="halaman-judul">Keanggotaan</h2>

        <!-- Pengalih tab (CSS saja): "Buat Akun Baru" atau "Masuk" -->
        <input type="radio" name="tab-akun" id="tab-daftar" class="tab-radio" <?= $tab_aktif === "daftar" ? "checked" : "" ?>>
        <input type="radio" name="tab-akun" id="tab-masuk" class="tab-radio" <?= $tab_aktif === "masuk" ? "checked" : "" ?>>
        <div class="tab-bar">
            <label for="tab-daftar">Buat Akun Baru</label>
            <label for="tab-masuk">Masuk</label>
        </div>

        <!-- ===================== PANEL: BUAT AKUN BARU ===================== -->
        <section class="panel panel-daftar">
            <p class="form-pengantar">Daftarkan diri sebagai anggota Galeri Seni Batik Cirebon. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

            <?php if ($pesan_daftar !== ""): ?>
                <div class="hasil hasil-<?= e($jenis_daftar) ?>" role="status"><p><?= e($pesan_daftar) ?></p></div>
            <?php endif; ?>

            <form class="form-kartu" action="anggota.php" method="POST">
                <input type="hidden" name="aksi" value="daftar">
                <fieldset>
                    <legend>Data Akun</legend>

                    <label for="nama">Nama Lengkap <span class="wajib">*</span></label>
                    <input type="text" id="nama" name="nama" placeholder="Contoh: Arinda Lintang Aulia"
                        required minlength="3" maxlength="60" pattern="[A-Za-z .'\-]{3,60}"
                        title="Isi 3-60 karakter, hanya huruf, spasi, titik, apostrof, atau tanda hubung."
                        value="<?= e($nama) ?>">
                    <small class="form-bantuan">Hanya huruf dan spasi (3-60 karakter).</small>

                    <label for="tgl-lahir">Tanggal Lahir <span class="wajib">*</span></label>
                    <input type="date" id="tgl-lahir" name="tgl_lahir" min="1920-01-01" max="<?= date("Y-m-d") ?>" required value="<?= e($tgl_lahir) ?>">

                    <label for="email-daftar">Alamat Email <span class="wajib">*</span></label>
                    <input type="email" id="email-daftar" name="email" placeholder="nama@contoh.com" required value="<?= e($email) ?>">
                    <small class="form-bantuan">Format: nama@domain.com</small>

                    <label for="wa">Nomor WhatsApp <span class="wajib">*</span></label>
                    <input type="tel" id="wa" name="wa" placeholder="081234567890" required
                        pattern="08[0-9]{8,11}" title="Mulai dengan 08, diikuti 8-11 angka (tanpa spasi atau tanda hubung)."
                        value="<?= e($wa) ?>">
                    <small class="form-bantuan">Diawali 08, 10-13 angka.</small>

                    <label for="sandi-daftar">Kata Sandi <span class="wajib">*</span></label>
                    <input type="password" id="sandi-daftar" name="sandi" placeholder="Minimal 8 karakter" required
                        minlength="8" maxlength="40" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,40}"
                        title="Minimal 8 karakter dan memuat huruf serta angka.">
                    <small class="form-bantuan">Minimal 8 karakter, memuat huruf dan angka.</small>
                </fieldset>

                <fieldset>
                    <legend>Kategori Anggota <span class="wajib">*</span></legend>
                    <?php foreach ($daftar_kategori as $nilai => $label): ?>
                        <label class="form-pilihan"><input type="radio" name="kategori" value="<?= e($nilai) ?>" required <?= $kategori === $nilai ? "checked" : "" ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset>
                    <legend>Minat Kategori Koleksi</legend>
                    <?php foreach ($daftar_minat as $nilai => $label): ?>
                        <label class="form-pilihan"><input type="checkbox" name="minat[]" value="<?= e($nilai) ?>" <?= in_array($nilai, $minat, true) ? "checked" : "" ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                    <small class="form-bantuan">Opsional. Boleh memilih lebih dari satu.</small>
                </fieldset>

                <fieldset>
                    <legend>Informasi Tambahan</legend>

                    <label for="lembaga">Jenis Lembaga Asal <span class="wajib">*</span></label>
                    <select id="lembaga" name="lembaga" required>
                        <option value="" disabled <?= $lembaga === "" ? "selected" : "" ?>>-- Pilih jenis lembaga --</option>
                        <?php foreach ($daftar_lembaga as $nilai => $label): ?>
                            <option value="<?= e($nilai) ?>" <?= $lembaga === $nilai ? "selected" : "" ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="alasan" style="margin-top:1rem;">Alasan Bergabung</label>
                    <textarea id="alasan" name="alasan" rows="4" maxlength="300" placeholder="Ceritakan singkat alasan Anda bergabung..."><?= e($alasan) ?></textarea>
                    <small class="form-bantuan">Opsional, maksimal 300 karakter.</small>
                </fieldset>

                <div class="form-aksi">
                    <button type="submit" class="tombol-kirim">Buat Akun</button>
                    <button type="reset" class="tombol-reset">Kosongkan</button>
                </div>
                <p class="tautan-alih">Sudah punya akun? <label for="tab-masuk" class="tautan-tab">Masuk di sini</label></p>
            </form>
        </section>

        <!-- ===================== PANEL: MASUK ===================== -->
        <section class="panel panel-masuk">
            <p class="form-pengantar">Masuk menggunakan email dan kata sandi akun Anda. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

            <?php if ($sudah_login): ?>
                <div class="hasil hasil-sukses" role="status">
                    <p>Anda sudah masuk sebagai <strong><?= e($_SESSION["nama"]) ?></strong>. <a href="index.php">Ke beranda</a> &middot; <a href="profil.php">Atur profil</a> &middot; <a href="keluar.php">Keluar</a></p>
                </div>
            <?php endif; ?>

            <?php if ($pesan_masuk !== ""): ?>
                <div class="hasil hasil-<?= e($jenis_masuk) ?>" role="status"><p><?= e($pesan_masuk) ?></p></div>
            <?php endif; ?>

            <form class="form-kartu" action="anggota.php" method="POST">
                <input type="hidden" name="aksi" value="masuk">
                <fieldset>
                    <legend>Masuk ke Akun</legend>

                    <label for="email-masuk">Alamat Email <span class="wajib">*</span></label>
                    <input type="email" id="email-masuk" name="email" placeholder="nama@contoh.com" required value="<?= e($email_masuk) ?>">

                    <label for="sandi-masuk">Kata Sandi <span class="wajib">*</span></label>
                    <input type="password" id="sandi-masuk" name="sandi" placeholder="Kata sandi" required>
                </fieldset>

                <div class="form-aksi">
                    <button type="submit" class="tombol-kirim">Masuk</button>
                </div>
                <p class="tautan-alih">Belum punya akun? <label for="tab-daftar" class="tautan-tab">Buat akun baru</label></p>
            </form>
        </section>

        <a href="index.php" class="tombol-kembali">Kembali</a>
    </main>
<?php include "layout/footer.php"; ?>
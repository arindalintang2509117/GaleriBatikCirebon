<?php
include_once "service/database.php";
require_once "fungsi.php";

wajib_admin();   // penjaga sesi: hanya admin yang boleh membuka halaman ini (termasuk saat POST)

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman = "Tambah Koleksi";
$pesan         = "";
$jenis_pesan   = "info";
$nomor         = "";
$judul         = "";
$deskripsi     = "";
$tahun         = "";
$gambar_maks   = 2;                // Integer : batas ukuran gambar (MB)
$id_kategori   = 0;
$id_teknik     = 0;
$tahun_ini     = (int) date("Y");

// ===================== PEMROSESAN FORMULIR (POST) =====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    periksa_csrf();   // tolak kiriman formulir yang tidak membawa token CSRF sesi ini

    // Sanitasi: buang spasi berlebih dan tag HTML, nomor inventaris dijadikan huruf besar
    $nomor       = strtoupper(trim($_POST["nomor_inventaris"] ?? ""));
    $judul       = trim(preg_replace("/\s+/", " ", strip_tags($_POST["judul_koleksi"] ?? "")));
    $deskripsi   = trim(strip_tags($_POST["deskripsi"] ?? ""));
    $tahun       = trim($_POST["tahun_pembuatan"] ?? "");
    $id_kategori = (int) ($_POST["id_kategori"] ?? 0);
    $id_teknik   = (int) ($_POST["id_teknik"] ?? 0);

    // Gambar (opsional): periksa berkas yang dikirim lewat $_FILES
    $ada_gambar  = isset($_FILES["gambar"]) && $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE;
    $kode_gambar = $ada_gambar ? $_FILES["gambar"]["error"] : UPLOAD_ERR_NO_FILE;
    $info_gambar = ($ada_gambar && $kode_gambar === UPLOAD_ERR_OK) ? @getimagesize($_FILES["gambar"]["tmp_name"]) : false;

    // SELECTION: validasi berurutan, pesan muncul pada syarat pertama yang gagal
    if ($nomor === "" || $judul === "" || $id_kategori === 0 || $id_teknik === 0) {
        $pesan       = "Nomor inventaris, judul, kategori, dan teknik wajib diisi.";
        $jenis_pesan = "gagal";
    } elseif (!preg_match('/^[A-Z0-9]+(-[A-Z0-9]+)+$/', $nomor) || strlen($nomor) > 30) {
        $pesan       = "Nomor inventaris memakai huruf besar, angka, dan tanda hubung (contoh: BTK-PSR-011), maksimal 30 karakter.";
        $jenis_pesan = "gagal";
    } elseif (mb_strlen($judul) < 3 || mb_strlen($judul) > 150) {
        $pesan       = "Judul koleksi harus 3-150 karakter.";
        $jenis_pesan = "gagal";
    } elseif ($tahun !== "" && (!ctype_digit($tahun) || (int) $tahun < 1000 || (int) $tahun > $tahun_ini)) {
        $pesan       = "Tahun pembuatan harus berupa angka antara 1000 dan " . $tahun_ini . " (boleh dikosongkan).";
        $jenis_pesan = "gagal";
    } elseif (mb_strlen($deskripsi) > 2000) {
        $pesan       = "Deskripsi maksimal 2000 karakter (saat ini " . mb_strlen($deskripsi) . " karakter).";
        $jenis_pesan = "gagal";
    } elseif ($ada_gambar && ($kode_gambar === UPLOAD_ERR_INI_SIZE || $kode_gambar === UPLOAD_ERR_FORM_SIZE || $_FILES["gambar"]["size"] > $gambar_maks * 1024 * 1024)) {
        $pesan       = "Ukuran gambar maksimal " . $gambar_maks . " MB.";
        $jenis_pesan = "gagal";
    } elseif ($ada_gambar && $kode_gambar !== UPLOAD_ERR_OK) {
        $pesan       = "Gambar gagal diunggah. Silakan coba lagi.";
        $jenis_pesan = "gagal";
    } elseif ($ada_gambar && ($info_gambar === false || !in_array($info_gambar["mime"], ["image/jpeg", "image/png"], true))) {
        $pesan       = "Gambar harus berformat JPG atau PNG.";
        $jenis_pesan = "gagal";
    } else {
        // Pemeriksaan ke basis data: kategori, teknik, dan nomor inventaris
        $kategori_ada = ambil_satu(jalankan("SELECT id_kategori FROM kategori_koleksi WHERE id_kategori = ? LIMIT 1", "i", [$id_kategori]));
        $teknik_ada   = ambil_satu(jalankan("SELECT id_teknik FROM teknik_pembuatan WHERE id_teknik = ? LIMIT 1", "i", [$id_teknik]));
        $nomor_kembar = ambil_satu(jalankan("SELECT id_koleksi FROM koleksi_batik WHERE nomor_inventaris = ? LIMIT 1", "s", [$nomor]));

        if ($kategori_ada === false || $teknik_ada === false) {
            $pesan       = "Kategori atau teknik pembuatan tidak dikenali.";
            $jenis_pesan = "gagal";
        } elseif ($nomor_kembar !== false) {
            $pesan       = "Nomor inventaris " . $nomor . " sudah dipakai koleksi lain.";
            $jenis_pesan = "gagal";
        } else {
            // Simpan gambar ke folder uploads/koleksi/ (nama berkas dibuat dari nomor inventaris)
            $nama_gambar = null;
            if ($ada_gambar) {
                $folder = __DIR__ . "/uploads/koleksi";
                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }
                $ekstensi    = ($info_gambar["mime"] === "image/png") ? "png" : "jpg";
                $nama_gambar = "koleksi_" . strtolower($nomor) . "." . $ekstensi;
                if (!move_uploaded_file($_FILES["gambar"]["tmp_name"], $folder . "/" . $nama_gambar)) {
                    $nama_gambar = null;
                    $pesan       = "Gambar tidak dapat disimpan di server.";
                    $jenis_pesan = "gagal";
                }
            }

            if ($jenis_pesan !== "gagal") {
                // INSERT INTO: data dikirim lewat prepared statement (tanda ?)
                $tahun_db      = ($tahun === "") ? null : (int) $tahun;
                $deskripsi_db  = ($deskripsi === "") ? null : $deskripsi;
                try {
                    jalankan(
                        "INSERT INTO koleksi_batik (nomor_inventaris, judul_koleksi, deskripsi, tahun_pembuatan, gambar, id_kategori, id_teknik)
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        "sssisii",
                        [$nomor, $judul, $deskripsi_db, $tahun_db, $nama_gambar, $id_kategori, $id_teknik]
                    );
                } catch (mysqli_sql_exception $ex) {
                    // gagal menyimpan: hapus gambar yang sudah terlanjur diunggah
                    if ($nama_gambar !== null && is_file(__DIR__ . "/uploads/koleksi/" . $nama_gambar)) {
                        unlink(__DIR__ . "/uploads/koleksi/" . $nama_gambar);
                    }
                    $pesan       = "Koleksi gagal disimpan. Pastikan kolom deskripsi dan gambar sudah ada di tabel koleksi_batik (jalankan migrasi_deskripsi_gambar.sql).";
                    $jenis_pesan = "gagal";
                }

                if ($jenis_pesan !== "gagal") {
                    // Pola Post-Redirect-Get: arahkan ke katalog agar data baru langsung tampil
                    header("Location: katalog.php?baru=" . urlencode($nomor));
                    exit;
                }
            }
        }
    }
}

// ===================== SELECT: pilihan untuk dropdown =====================
$hasil_kategori = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_koleksi ORDER BY id_kategori ASC");
$hasil_teknik   = mysqli_query($koneksi, "SELECT id_teknik, nama_teknik FROM teknik_pembuatan ORDER BY id_teknik ASC");

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
    <main class="formulir-halaman">
        <a href="katalog.php" class="tombol-kembali">Kembali ke katalog</a>
        <h2 class="halaman-judul">Tambah Koleksi</h2>
        <p class="form-pengantar">Masuk sebagai <strong><?= e($_SESSION["nama"]) ?></strong>. Isi formulir berikut untuk menambah koleksi batik baru. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

        <?php if ($pesan !== ""): ?>
            <div class="hasil hasil-<?= e($jenis_pesan) ?>" role="status"><p><?= e($pesan) ?></p></div>
        <?php endif; ?>

        <form class="form-kartu" action="tambah_koleksi.php" method="POST" enctype="multipart/form-data">
            <?= input_csrf() ?>
            <fieldset>
                <legend>Data Koleksi</legend>

                <label for="nomor_inventaris">Nomor Inventaris <span class="wajib">*</span></label>
                <input type="text" id="nomor_inventaris" name="nomor_inventaris" placeholder="Contoh: BTK-PSR-011" required maxlength="30"
                    pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+)+" title="Huruf, angka, dan tanda hubung, contoh BTK-PSR-011"
                    value="<?= e($nomor) ?>">
                <small class="form-bantuan">Harus unik (tidak boleh sama dengan koleksi lain).</small>

                <label for="judul_koleksi">Judul Koleksi <span class="wajib">*</span></label>
                <input type="text" id="judul_koleksi" name="judul_koleksi" placeholder="Contoh: Singa Barong" required minlength="3" maxlength="150" value="<?= e($judul) ?>">

                <label for="tahun_pembuatan">Tahun Pembuatan</label>
                <input type="number" id="tahun_pembuatan" name="tahun_pembuatan" placeholder="Contoh: 2018" min="1000" max="<?= $tahun_ini ?>" value="<?= e($tahun) ?>">
                <small class="form-bantuan">Opsional. Kosongkan bila tahunnya belum diketahui.</small>

                <label for="id_kategori">Kategori <span class="wajib">*</span></label>
                <select id="id_kategori" name="id_kategori" required>
                    <option value="" disabled <?= $id_kategori === 0 ? "selected" : "" ?>>-- Pilih kategori --</option>
                    <?php while ($kat = mysqli_fetch_assoc($hasil_kategori)): ?>
                        <option value="<?= (int) $kat["id_kategori"] ?>" <?= $id_kategori === (int) $kat["id_kategori"] ? "selected" : "" ?>><?= e($kat["nama_kategori"]) ?></option>
                    <?php endwhile; ?>
                </select>

                <label for="id_teknik" style="margin-top:1rem;">Teknik Pembuatan <span class="wajib">*</span></label>
                <select id="id_teknik" name="id_teknik" required>
                    <option value="" disabled <?= $id_teknik === 0 ? "selected" : "" ?>>-- Pilih teknik --</option>
                    <?php while ($tek = mysqli_fetch_assoc($hasil_teknik)): ?>
                        <option value="<?= (int) $tek["id_teknik"] ?>" <?= $id_teknik === (int) $tek["id_teknik"] ? "selected" : "" ?>><?= e($tek["nama_teknik"]) ?></option>
                    <?php endwhile; ?>
                </select>
            </fieldset>

            <fieldset>
                <legend>Deskripsi dan Gambar</legend>

                <label for="deskripsi">Deskripsi Koleksi</label>
                <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="2000" placeholder="Ceritakan motif, makna, warna, atau asal-usul koleksi ini..."><?= e($deskripsi) ?></textarea>
                <small class="form-bantuan">Opsional, maksimal 2000 karakter. Tampil di halaman detail koleksi.</small>

                <label for="gambar">Gambar Koleksi</label>
                <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png">
                <small class="form-bantuan">Opsional. Format JPG atau PNG, maksimal <?= $gambar_maks ?> MB. Bila dikosongkan, katalog menampilkan gambar kosong.</small>
                <img id="pratinjau-gambar" class="gambar-pratinjau" alt="Pratinjau gambar koleksi" hidden>
            </fieldset>

            <div class="form-aksi">
                <button type="submit" class="tombol-kirim">Simpan Koleksi</button>
                <a href="katalog.php" class="tombol-reset">Batal</a>
            </div>
        </form>
    </main>
    <script>
        // Pratinjau gambar yang dipilih sebelum disimpan
        (function () {
            var kolom = document.getElementById("gambar");
            var gambar = document.getElementById("pratinjau-gambar");
            kolom.addEventListener("change", function () {
                var berkas = kolom.files[0];
                if (berkas && berkas.type.indexOf("image/") === 0) {
                    gambar.src = URL.createObjectURL(berkas);
                    gambar.hidden = false;
                } else {
                    gambar.hidden = true;
                }
            });
        })();
    </script>
<?php include "layout/footer.php"; ?>
<?php
include_once "service/database.php";
require_once "fungsi.php";

wajib_admin();

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman = "Edit Koleksi";
$nomor         = trim($_GET["no"] ?? ($_POST["nomor_inventaris"] ?? ""));
$koleksi       = false;
$pesan         = "";
$jenis_pesan   = "info";
$tahun_ini     = (int) date("Y");
$gambar_maks   = 2;                  // Integer : batas ukuran gambar (MB)

if ($nomor !== "") {
    $koleksi = ambil_satu(jalankan(
        "SELECT nomor_inventaris, judul_koleksi, deskripsi, gambar, tahun_pembuatan, id_kategori, id_teknik
         FROM koleksi_batik WHERE nomor_inventaris = ? LIMIT 1",
        "s", [$nomor]
    ));
}

// Nilai awal formulir diambil dari data koleksi yang tersimpan
$judul = $deskripsi = $tahun = $gambar_lama = "";
$id_kategori = $id_teknik = 0;
$ada_unggahan = $ada_bawaan = false;
if ($koleksi !== false) {
    $judul        = $koleksi["judul_koleksi"];
    $deskripsi    = (string) ($koleksi["deskripsi"] ?? "");
    $tahun        = ($koleksi["tahun_pembuatan"] !== null) ? (string) $koleksi["tahun_pembuatan"] : "";
    $id_kategori  = (int) $koleksi["id_kategori"];
    $id_teknik    = (int) $koleksi["id_teknik"];
    $gambar_lama  = (string) ($koleksi["gambar"] ?? "");
    $ada_unggahan = ($gambar_lama !== "" && is_file(__DIR__ . "/uploads/koleksi/" . $gambar_lama));
    // gambar bawaan di folder images/ dicari dari judul asli koleksi
    $ada_bawaan   = !$ada_unggahan && is_file(__DIR__ . "/images/BATIK " . strtoupper($koleksi["judul_koleksi"]) . ".jpg");
}

// ===================== PEMROSESAN FORMULIR (POST) =====================
if ($koleksi !== false && $_SERVER["REQUEST_METHOD"] === "POST") {
    periksa_csrf();

    $judul       = trim(preg_replace("/\s+/", " ", strip_tags($_POST["judul_koleksi"] ?? "")));
    $deskripsi   = trim(strip_tags($_POST["deskripsi"] ?? ""));
    $tahun       = trim($_POST["tahun_pembuatan"] ?? "");
    $id_kategori = (int) ($_POST["id_kategori"] ?? 0);
    $id_teknik   = (int) ($_POST["id_teknik"] ?? 0);

    $ada_unggah_baru = isset($_FILES["gambar"]) && $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE;
    $kode_gambar     = $ada_unggah_baru ? $_FILES["gambar"]["error"] : UPLOAD_ERR_NO_FILE;
    $info_gambar     = ($ada_unggah_baru && $kode_gambar === UPLOAD_ERR_OK) ? @getimagesize($_FILES["gambar"]["tmp_name"]) : false;

    // SELECTION: validasi berurutan
    if ($judul === "" || $id_kategori === 0 || $id_teknik === 0) {
        $pesan       = "Judul, kategori, dan teknik wajib diisi.";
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
    } elseif ($ada_unggah_baru && ($kode_gambar === UPLOAD_ERR_INI_SIZE || $kode_gambar === UPLOAD_ERR_FORM_SIZE || $_FILES["gambar"]["size"] > $gambar_maks * 1024 * 1024)) {
        $pesan       = "Ukuran gambar maksimal " . $gambar_maks . " MB.";
        $jenis_pesan = "gagal";
    } elseif ($ada_unggah_baru && $kode_gambar !== UPLOAD_ERR_OK) {
        $pesan       = "Gambar gagal diunggah. Silakan coba lagi.";
        $jenis_pesan = "gagal";
    } elseif ($ada_unggah_baru && ($info_gambar === false || !in_array($info_gambar["mime"], ["image/jpeg", "image/png"], true))) {
        $pesan       = "Gambar harus berformat JPG atau PNG.";
        $jenis_pesan = "gagal";
    } else {
        $kategori_ada = ambil_satu(jalankan("SELECT id_kategori FROM kategori_koleksi WHERE id_kategori = ? LIMIT 1", "i", [$id_kategori]));
        $teknik_ada   = ambil_satu(jalankan("SELECT id_teknik FROM teknik_pembuatan WHERE id_teknik = ? LIMIT 1", "i", [$id_teknik]));

        if ($kategori_ada === false || $teknik_ada === false) {
            $pesan       = "Kategori atau teknik pembuatan tidak dikenali.";
            $jenis_pesan = "gagal";
        } else {
            // Tentukan nama gambar akhir: tetap, diganti, atau dihapus
            $nama_gambar = ($gambar_lama !== "") ? $gambar_lama : null;
            $gambar_baru_disimpan = false;
            if ($ada_unggah_baru) {
                $folder = __DIR__ . "/uploads/koleksi";
                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }
                $ekstensi   = ($info_gambar["mime"] === "image/png") ? "png" : "jpg";
                $nama_baru  = "koleksi_" . strtolower($koleksi["nomor_inventaris"]) . "." . $ekstensi;
                if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $folder . "/" . $nama_baru)) {
                    $nama_gambar          = $nama_baru;
                    $gambar_baru_disimpan = true;
                } else {
                    $pesan       = "Gambar tidak dapat disimpan di server.";
                    $jenis_pesan = "gagal";
                }
            } elseif (isset($_POST["hapus_gambar"])) {
                $nama_gambar = null;
            }

            if ($jenis_pesan !== "gagal") {
                $tahun_db     = ($tahun === "") ? null : (int) $tahun;
                $deskripsi_db = ($deskripsi === "") ? null : $deskripsi;
                try {
                    // UPDATE: data dikirim lewat prepared statement (tanda ?)
                    jalankan(
                        "UPDATE koleksi_batik
                         SET judul_koleksi = ?, deskripsi = ?, tahun_pembuatan = ?, gambar = ?, id_kategori = ?, id_teknik = ?
                         WHERE nomor_inventaris = ?",
                        "ssisiis",
                        [$judul, $deskripsi_db, $tahun_db, $nama_gambar, $id_kategori, $id_teknik, $koleksi["nomor_inventaris"]]
                    );
                } catch (mysqli_sql_exception $ex) {
                    if ($gambar_baru_disimpan && $nama_gambar !== $gambar_lama && is_file(__DIR__ . "/uploads/koleksi/" . $nama_gambar)) {
                        unlink(__DIR__ . "/uploads/koleksi/" . $nama_gambar);
                    }
                    $pesan       = "Perubahan gagal disimpan. Pastikan kolom deskripsi dan gambar sudah ada di tabel koleksi_batik.";
                    $jenis_pesan = "gagal";
                }

                if ($jenis_pesan !== "gagal") {
                    // hapus berkas gambar lama bila sudah tidak dipakai lagi
                    if ($gambar_lama !== "" && $gambar_lama !== $nama_gambar && is_file(__DIR__ . "/uploads/koleksi/" . $gambar_lama)) {
                        unlink(__DIR__ . "/uploads/koleksi/" . $gambar_lama);
                    }
                    header("Location: detail_koleksi.php?no=" . urlencode($koleksi["nomor_inventaris"]) . "&diubah=1");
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
        <a href="<?= $koleksi !== false ? "detail_koleksi.php?no=" . urlencode($koleksi["nomor_inventaris"]) : "katalog.php" ?>" class="tombol-kembali">Kembali</a>
        <h2 class="halaman-judul">Edit Koleksi</h2>

        <?php if ($koleksi === false): ?>
            <div class="hasil hasil-gagal" role="status">
                <p>Koleksi tidak ditemukan. Kembali ke <a href="katalog.php">katalog</a>.</p>
            </div>
        <?php else: ?>
            <p class="form-pengantar">Mengubah koleksi <strong><?= e($koleksi["nomor_inventaris"]) ?></strong>. Kolom bertanda <span class="wajib">*</span> wajib diisi.</p>

            <?php if ($pesan !== ""): ?>
                <div class="hasil hasil-<?= e($jenis_pesan) ?>" role="status"><p><?= e($pesan) ?></p></div>
            <?php endif; ?>

            <form class="form-kartu" action="edit_koleksi.php?no=<?= urlencode($koleksi["nomor_inventaris"]) ?>" method="POST" enctype="multipart/form-data">
                <?= input_csrf() ?>
                <input type="hidden" name="nomor_inventaris" value="<?= e($koleksi["nomor_inventaris"]) ?>">

                <fieldset>
                    <legend>Data Koleksi</legend>

                    <label for="nomor_tampil">Nomor Inventaris</label>
                    <input type="text" id="nomor_tampil" value="<?= e($koleksi["nomor_inventaris"]) ?>" readonly>
                    <small class="form-bantuan">Nomor inventaris tidak dapat diubah.</small>

                    <label for="judul_koleksi">Judul Koleksi <span class="wajib">*</span></label>
                    <input type="text" id="judul_koleksi" name="judul_koleksi" required minlength="3" maxlength="150" value="<?= e($judul) ?>">
                    <?php if ($ada_bawaan): ?>
                        <small class="form-bantuan">Gambar koleksi ini diambil dari folder images/ berdasarkan judul. Bila judul diubah, unggah ulang gambarnya di bawah.</small>
                    <?php endif; ?>

                    <label for="tahun_pembuatan">Tahun Pembuatan</label>
                    <input type="number" id="tahun_pembuatan" name="tahun_pembuatan" min="1000" max="<?= $tahun_ini ?>" value="<?= e($tahun) ?>">
                    <small class="form-bantuan">Opsional. Kosongkan bila tahunnya belum diketahui.</small>

                    <label for="id_kategori">Kategori <span class="wajib">*</span></label>
                    <select id="id_kategori" name="id_kategori" required>
                        <?php while ($kat = mysqli_fetch_assoc($hasil_kategori)): ?>
                            <option value="<?= (int) $kat["id_kategori"] ?>" <?= $id_kategori === (int) $kat["id_kategori"] ? "selected" : "" ?>><?= e($kat["nama_kategori"]) ?></option>
                        <?php endwhile; ?>
                    </select>

                    <label for="id_teknik" style="margin-top:1rem;">Teknik Pembuatan <span class="wajib">*</span></label>
                    <select id="id_teknik" name="id_teknik" required>
                        <?php while ($tek = mysqli_fetch_assoc($hasil_teknik)): ?>
                            <option value="<?= (int) $tek["id_teknik"] ?>" <?= $id_teknik === (int) $tek["id_teknik"] ? "selected" : "" ?>><?= e($tek["nama_teknik"]) ?></option>
                        <?php endwhile; ?>
                    </select>
                </fieldset>

                <fieldset>
                    <legend>Deskripsi dan Gambar</legend>

                    <label for="deskripsi">Deskripsi Koleksi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="2000" placeholder="Ceritakan motif, makna, warna, atau asal-usul koleksi ini..."><?= e($deskripsi) ?></textarea>
                    <small class="form-bantuan">Opsional, maksimal 2000 karakter.</small>

                    <?php if ($ada_unggahan): ?>
                        <p class="form-bantuan" style="margin-left:0;">Gambar saat ini:</p>
                        <img class="gambar-pratinjau" src="uploads/koleksi/<?= e($gambar_lama) ?>?v=<?= filemtime(__DIR__ . "/uploads/koleksi/" . $gambar_lama) ?>" alt="Gambar koleksi saat ini">
                        <label class="form-pilihan" style="margin-top:0.8rem;"><input type="checkbox" name="hapus_gambar" value="ya"> Hapus gambar ini (bila tidak mengunggah gambar baru)</label>
                    <?php elseif ($ada_bawaan): ?>
                        <p class="form-bantuan" style="margin-left:0;">Koleksi ini memakai gambar bawaan dari folder images/. Unggah gambar baru untuk menggantinya.</p>
                    <?php endif; ?>

                    <label for="gambar">Ganti Gambar</label>
                    <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png">
                    <small class="form-bantuan">Opsional. Format JPG atau PNG, maksimal <?= $gambar_maks ?> MB.</small>
                    <img id="pratinjau-gambar" class="gambar-pratinjau" alt="Pratinjau gambar baru" hidden>
                </fieldset>

                <div class="form-aksi">
                    <button type="submit" class="tombol-kirim">Simpan Perubahan</button>
                    <a href="detail_koleksi.php?no=<?= urlencode($koleksi["nomor_inventaris"]) ?>" class="tombol-reset">Batal</a>
                </div>
            </form>
        <?php endif; ?>
    </main>
    <script>
        // Pratinjau gambar baru sebelum disimpan
        (function () {
            var kolom = document.getElementById("gambar");
            var gambar = document.getElementById("pratinjau-gambar");
            if (!kolom) { return; }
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

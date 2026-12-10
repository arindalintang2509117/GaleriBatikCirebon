<?php
require_once "fungsi.php";

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman    = "Atur Profil";
$mode_polos       = true;
$foto_maks        = 2;
$pesan            = "";
$jenis_pesan      = "info";
$ada_foto         = false;
$foto_ok          = true;
$username_dipakai = false;
$ekstensi         = "";
$nama_foto_baru   = "";
$username_baru    = "";

// SELECTION 1: halaman profil hanya untuk anggota yang sudah login
if (!isset($_SESSION["id_anggota"])) {
    header("Location: anggota.php?tab=masuk");
    exit;
}

$id_anggota        = (int) $_SESSION["id_anggota"];
$username_sekarang = $_SESSION["username"] ?? "";
$foto_sekarang     = $_SESSION["foto"] ?? "";

// ===================== PEMROSESAN FORMULIR =====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username_baru = trim($_POST["username"] ?? "");
    $ada_foto      = isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE;

    // SELECTION 2: validasi isian profil (diperiksa berurutan)
    if ($username_baru === "" && !$ada_foto) {
        $pesan       = "Isi username atau pilih foto profil terlebih dahulu.";
        $jenis_pesan = "gagal";
    } elseif ($username_baru !== "" && !preg_match('/^[A-Za-z0-9_]{3,20}$/', $username_baru)) {
        $pesan       = "Username 3-20 karakter, hanya huruf, angka, dan garis bawah (_).";
        $jenis_pesan = "gagal";
    } else {
        // Cek ke basis data: apakah username sudah dipakai anggota lain?
        if ($username_baru !== "") {
            $username_dipakai = username_dipakai_lain($username_baru, $id_anggota);
        }

        if ($username_dipakai) {
            $pesan       = "Username sudah dipakai anggota lain. Coba username yang lain.";
            $jenis_pesan = "gagal";
        } else {
            // SELECTION 3: validasi foto bila ada
            if ($ada_foto) {
                $kode   = $_FILES["foto"]["error"];
                $ukuran = $_FILES["foto"]["size"];
                $info   = ($kode === UPLOAD_ERR_OK) ? @getimagesize($_FILES["foto"]["tmp_name"]) : false;

                if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE || $ukuran > $foto_maks * 1024 * 1024) {
                    $foto_ok     = false;
                    $pesan       = "Ukuran foto maksimal " . $foto_maks . " MB.";
                    $jenis_pesan = "gagal";
                } elseif ($kode !== UPLOAD_ERR_OK) {
                    $foto_ok     = false;
                    $pesan       = "Foto gagal diunggah. Silakan coba lagi.";
                    $jenis_pesan = "gagal";
                } elseif ($info === false || !in_array($info["mime"], ["image/jpeg", "image/png"], true)) {
                    $foto_ok     = false;
                    $pesan       = "Foto harus berformat JPG atau PNG.";
                    $jenis_pesan = "gagal";
                } else {
                    $ekstensi = ($info["mime"] === "image/png") ? "png" : "jpg";
                }
            }

            // Simpan berkas foto ke folder uploads/ bila semua pemeriksaan lolos
            if ($foto_ok && $ada_foto) {
                $folder = __DIR__ . "/uploads";
                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }
                $nama_foto_baru = "profil_" . $id_anggota . "." . $ekstensi;
                if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $folder . "/" . $nama_foto_baru)) {
                    $foto_ok     = false;
                    $pesan       = "Foto tidak dapat disimpan di server.";
                    $jenis_pesan = "gagal";
                }
            }

            if ($foto_ok) {
                // UPDATE tabel anggota (nilai null = kolom tidak diubah)
                perbarui_profil(
                    $id_anggota,
                    ($username_baru !== "" ? $username_baru : null),
                    ($nama_foto_baru !== "" ? $nama_foto_baru : null)
                );

                // hapus foto lama bila ekstensinya berbeda (nama berkas berubah)
                if ($nama_foto_baru !== "" && $foto_sekarang !== "" && $foto_sekarang !== $nama_foto_baru
                    && is_file(__DIR__ . "/uploads/" . $foto_sekarang)) {
                    unlink(__DIR__ . "/uploads/" . $foto_sekarang);
                }

                atur_sesi(cari_anggota_id($id_anggota));
                header("Location: index.php");
                exit;
            }
        }
    }
}

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
    <main class="formulir-halaman halaman-akun">
        <h2 class="halaman-judul">Atur Profil</h2>
        <p class="form-pengantar">Halo, <strong><?= e($_SESSION["nama"]) ?></strong>. Tambahkan username dan foto untuk akunmu. Isi salah satunya atau keduanya.</p>

        <?php if ($pesan !== ""): ?>
            <div class="hasil hasil-<?= e($jenis_pesan) ?>" role="status"><p><?= e($pesan) ?></p></div>
        <?php endif; ?>

        <form class="form-kartu" action="profil.php" method="POST" enctype="multipart/form-data">
            <fieldset>
                <legend>Profil Pengguna</legend>

                <?php if ($foto_sekarang !== "" && is_file(__DIR__ . "/uploads/" . $foto_sekarang)): ?>
                    <img class="foto-pratinjau" src="uploads/<?= e($foto_sekarang) ?>?v=<?= filemtime(__DIR__ . "/uploads/" . $foto_sekarang) ?>" alt="Foto profil saat ini">
                <?php endif; ?>

                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Contoh: arinda_batik"
                    minlength="3" maxlength="20" pattern="[A-Za-z0-9_]{3,20}"
                    title="3-20 karakter: huruf, angka, atau garis bawah (_)."
                    value="<?= e($username_baru !== "" ? $username_baru : $username_sekarang) ?>">
                <small class="form-bantuan">3-20 karakter: huruf, angka, atau garis bawah.</small>

                <label for="foto">Foto Profil</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png">
                <small class="form-bantuan">Format JPG atau PNG, maksimal <?= $foto_maks ?> MB.</small>
            </fieldset>

            <div class="form-aksi">
                <button type="submit" class="tombol-kirim">Simpan Profil</button>
                <a href="index.php" class="tombol-reset">Lewati</a>
            </div>
        </form>

        <a href="index.php" class="tombol-kembali">Kembali</a>
    </main>
<?php include "layout/footer.php"; ?>
<?php
session_start();                                      // sesi untuk menandai pengguna yang login
require_once __DIR__ . "/service/database.php";       // menyediakan variabel $koneksi

define("TAHUN_MIN_SUMBER", 2017);   // sumber rujukan artikel minimal tahun ini


function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}

// Penjaga halaman: pengguna yang belum login diarahkan ke halaman masuk.
function wajib_login()
{
    if (!isset($_SESSION["id_anggota"])) {
        header("Location: anggota.php?tab=masuk");
        exit;
    }
}

// Apakah pengguna yang sedang login berperan admin? (peran disimpan di sesi saat login)
function adalah_admin()
{
    return isset($_SESSION["id_anggota"]) && ($_SESSION["peran"] ?? "") === "admin";
}

// Penjaga halaman khusus admin.
//  - belum login          : diarahkan ke halaman masuk
//  - login tetapi bukan admin : ditolak dengan kode 403
function wajib_admin()
{
    wajib_login();
    if (!adalah_admin()) {
        http_response_code(403);
        $judul_halaman = "Akses Ditolak";
        include __DIR__ . "/layout/header.php";
        echo '<main class="formulir-halaman"><div class="hasil hasil-gagal" role="status">'
           . '<p>Halaman ini khusus admin. <a href="katalog.php">Kembali ke koleksi</a>.</p></div></main>';
        include __DIR__ . "/layout/footer.php";
        exit;
    }
}

// Mencari berkas gambar koleksi.
//  1. gambar yang diunggah lewat formulir Tambah Koleksi (uploads/koleksi/<nama berkas>)
//  2. gambar lama di folder images/ dengan pola nama: BATIK + JUDUL HURUF BESAR
// Hasil: alamat gambar, atau string kosong bila belum ada gambar.
function gambar_koleksi($judul, $gambar = "")
{
    if ($gambar !== null && $gambar !== "" && is_file(__DIR__ . "/uploads/koleksi/" . $gambar)) {
        return "uploads/koleksi/" . $gambar . "?v=" . filemtime(__DIR__ . "/uploads/koleksi/" . $gambar);
    }
    $kandidat = "images/BATIK " . strtoupper($judul) . ".jpg";
    return is_file(__DIR__ . "/" . $kandidat) ? $kandidat : "";
}

// ===================== TOKEN CSRF (untuk formulir ubah dan hapus) =====================

// Token acak per sesi, dikirim lewat input tersembunyi dan diperiksa saat POST.
function token_csrf()
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function input_csrf()
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

function periksa_csrf()
{
    $kirim = $_POST["csrf"] ?? "";
    $sesi  = $_SESSION["csrf"] ?? "";
    if (!is_string($kirim) || $sesi === "" || !hash_equals($sesi, $kirim)) {
        http_response_code(400);
        die("Permintaan tidak valid. Muat ulang halaman lalu coba lagi.");
    }
}

// ===================== PEMBANTU MYSQLI =====================

// Menyiapkan dan menjalankan kueri berparameter. $tipe: s = teks, i = angka bulat, d = desimal.
function jalankan($sql, $tipe = "", $param = [])
{
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe !== "") {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Mengambil seluruh baris hasil SELECT sebagai array (memakai mysqli_fetch_assoc).
function ambil_semua($stmt)
{
    $hasil = mysqli_stmt_get_result($stmt);
    $baris = [];
    while ($row = mysqli_fetch_assoc($hasil)) {
        $baris[] = $row;
    }
    return $baris;
}

// Mengambil satu baris hasil SELECT, atau false bila tidak ada.
function ambil_satu($stmt)
{
    $hasil = mysqli_stmt_get_result($stmt);
    $row   = mysqli_fetch_assoc($hasil);
    return $row ? $row : false;
}

// ===================== ANGGOTA =====================

function cari_anggota_email($email)
{
    $stmt = jalankan(
        "SELECT id_anggota, nama_lengkap, email, kata_sandi, kategori_anggota, status_akun, peran, username, foto_profil
         FROM anggota WHERE email = ? LIMIT 1",
        "s", [$email]
    );
    return ambil_satu($stmt);
}

function cari_anggota_id($id)
{
    $stmt = jalankan(
        "SELECT id_anggota, nama_lengkap, email, kata_sandi, kategori_anggota, status_akun, peran, username, foto_profil
         FROM anggota WHERE id_anggota = ? LIMIT 1",
        "i", [$id]
    );
    return ambil_satu($stmt);
}

function username_dipakai_lain($username, $id_anggota)
{
    $stmt = jalankan(
        "SELECT id_anggota FROM anggota WHERE username = ? AND id_anggota <> ? LIMIT 1",
        "si", [$username, $id_anggota]
    );
    return ambil_satu($stmt) !== false;
}

// Menyimpan anggota baru beserta minat koleksinya. Hasil: id anggota baru, atau false bila gagal.
function tambah_anggota($d, $minat_labels)
{
    global $koneksi;
    mysqli_begin_transaction($koneksi);   // beberapa INSERT dianggap satu paket
    try {
        jalankan(
            "INSERT INTO anggota (nama_lengkap, email, no_wa, tanggal_lahir, kata_sandi, kategori_anggota, jenis_lembaga, alasan_bergabung)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            "ssssssss",
            [$d["nama"], $d["email"], $d["wa"], $d["tgl_lahir"], $d["sandi_hash"],
             $d["kategori"], $d["lembaga"], ($d["alasan"] !== "" ? $d["alasan"] : null)]
        );
        $id = mysqli_insert_id($koneksi);

        foreach ($minat_labels as $label) {
            jalankan(
                "INSERT INTO minat_anggota (id_anggota, id_kategori)
                 SELECT ?, id_kategori FROM kategori_koleksi WHERE nama_kategori = ?",
                "is", [$id, $label]
            );
        }
        mysqli_commit($koneksi);
        return $id;
    } catch (mysqli_sql_exception $ex) {
        mysqli_rollback($koneksi);
        return false;
    }
}

// Memperbarui username dan/atau foto profil. Nilai null berarti tidak diubah.
function perbarui_profil($id_anggota, $username, $foto)
{
    jalankan(
        "UPDATE anggota SET username = COALESCE(?, username), foto_profil = COALESCE(?, foto_profil)
         WHERE id_anggota = ?",
        "ssi", [$username, $foto, $id_anggota]
    );
}

function atur_sesi($anggota)
{
    session_regenerate_id(true);   // ganti ID sesi setelah login/daftar (mencegah session fixation)
    $_SESSION["id_anggota"] = (int) $anggota["id_anggota"];
    $_SESSION["email"]      = $anggota["email"];
    $_SESSION["nama"]       = $anggota["nama_lengkap"];
    $_SESSION["kategori"]   = $anggota["kategori_anggota"];
    $_SESSION["peran"]      = $anggota["peran"] ?? "anggota";   // anggota atau admin (hanya bisa diubah lewat basis data)
    $_SESSION["username"]   = $anggota["username"] ?? "";
    $_SESSION["foto"]       = $anggota["foto_profil"] ?? "";
}

// ===================== ARTIKEL =====================

// Daftar status artikel yang dipakai filter admin (satu sumber untuk semua halaman).
//  Menunggu -> Lolos Seleksi / Revisi / Ditolak (otomatis saat unggah)
//  Lolos Seleksi -> Diposting (tombol Posting) atau Revisi (tombol Revisi + catatan), oleh admin
function daftar_status_artikel()
{
    return ["Semua", "Menunggu", "Revisi", "Lolos Seleksi", "Diposting", "Ditolak"];
}

// Hanya artikel berstatus Diposting yang tampil untuk pengunjung.
function ambil_artikel_terbit($kata_kunci)
{
    $sql = "SELECT a.id_artikel, a.judul_artikel, a.abstrak,
                   YEAR(COALESCE(a.tanggal_posting, a.tanggal_unggah)) AS tahun_terbit,
                   g.nama_lengkap AS penulis
            FROM artikel AS a
            INNER JOIN anggota AS g ON a.id_anggota = g.id_anggota
            WHERE a.status_seleksi = 'Diposting'";
    $tipe  = "";
    $param = [];
    if ($kata_kunci !== "") {
        $sql  .= " AND (a.judul_artikel LIKE ? OR g.nama_lengkap LIKE ? OR a.abstrak LIKE ?)";
        $like  = "%" . $kata_kunci . "%";
        $tipe  = "sss";
        $param = [$like, $like, $like];
    }
    $sql .= " ORDER BY COALESCE(a.tanggal_posting, a.tanggal_unggah) DESC, a.id_artikel DESC LIMIT 20";
    return ambil_semua(jalankan($sql, $tipe, $param));
}

function ambil_antrean($batas)
{
    $batas = (int) $batas;
    return ambil_semua(jalankan(
        "SELECT a.id_artikel, a.judul_artikel, a.abstrak, a.ada_pustaka, a.orisinal,
                a.tahun_sumber_terlama, a.status_seleksi, g.nama_lengkap AS penulis
         FROM artikel AS a
         INNER JOIN anggota AS g ON a.id_anggota = g.id_anggota
         ORDER BY a.tanggal_unggah DESC, a.id_artikel DESC
         LIMIT " . $batas
    ));
}

// Satu artikel lengkap dengan nama penulis (untuk halaman detail).
function ambil_artikel_id($id)
{
    $stmt = jalankan(
        "SELECT a.*, YEAR(COALESCE(a.tanggal_posting, a.tanggal_unggah)) AS tahun_terbit, g.nama_lengkap AS penulis
         FROM artikel AS a
         INNER JOIN anggota AS g ON a.id_anggota = g.id_anggota
         WHERE a.id_artikel = ? LIMIT 1",
        "i", [(int) $id]
    );
    return ambil_satu($stmt);
}

// Semua artikel kiriman pengguna (semua status) beserta data pengunggah. KHUSUS ADMIN:
// bagi bukan admin fungsi ini mengembalikan daftar kosong.
function ambil_kiriman_admin($status = "Semua")
{
    if (!adalah_admin()) {
        return [];
    }
    $sql = "SELECT a.id_artikel, a.judul_artikel, a.abstrak, a.nama_berkas, a.jumlah_kata,
                   a.tahun_sumber_terlama, a.ada_pustaka, a.orisinal, a.status_seleksi, a.tanggal_unggah,
                   a.catatan_revisi, a.tanggal_posting,
                   g.nama_lengkap AS penulis, g.email AS email_penulis, g.kategori_anggota
            FROM artikel AS a
            INNER JOIN anggota AS g ON a.id_anggota = g.id_anggota";
    $tipe  = "";
    $param = [];
    if ($status !== "Semua") {
        $sql  .= " WHERE a.status_seleksi = ?";
        $tipe  = "s";
        $param = [$status];
    }
    $sql .= " ORDER BY a.tanggal_unggah DESC, a.id_artikel DESC";
    return ambil_semua(jalankan($sql, $tipe, $param));
}

// Jumlah kiriman artikel per status (untuk menu sidebar admin). Bagi bukan admin: hanya "Semua" = 0.
function hitung_kiriman_per_status()
{
    $hasil = ["Semua" => 0];
    if (!adalah_admin()) {
        return $hasil;
    }
    $baris = ambil_semua(jalankan("SELECT status_seleksi, COUNT(*) AS jumlah FROM artikel GROUP BY status_seleksi"));
    foreach ($baris as $b) {
        $hasil[$b["status_seleksi"]] = (int) $b["jumlah"];
        $hasil["Semua"]             += (int) $b["jumlah"];
    }
    return $hasil;
}

// Admin memposting artikel yang lolos seleksi awal (UPDATE status menjadi Diposting).
// Hanya berlaku untuk artikel berstatus Lolos Seleksi. Hasil: true bila satu baris berubah.
function posting_artikel($id)
{
    if (!adalah_admin()) {
        return false;
    }
    $stmt = jalankan(
        "UPDATE artikel SET status_seleksi = 'Diposting', tanggal_posting = NOW()
         WHERE id_artikel = ? AND status_seleksi = 'Lolos Seleksi'",
        "i", [(int) $id]
    );
    return mysqli_stmt_affected_rows($stmt) === 1;
}

// Admin meminta revisi beserta catatannya (UPDATE status menjadi Revisi + kolom catatan_revisi).
// Hanya berlaku untuk artikel berstatus Lolos Seleksi. Hasil: true bila satu baris berubah.
function revisi_artikel($id, $catatan)
{
    if (!adalah_admin()) {
        return false;
    }
    $stmt = jalankan(
        "UPDATE artikel SET status_seleksi = 'Revisi', catatan_revisi = ?
         WHERE id_artikel = ? AND status_seleksi = 'Lolos Seleksi'",
        "si", [$catatan, (int) $id]
    );
    return mysqli_stmt_affected_rows($stmt) === 1;
}

function tambah_artikel($id_anggota, $d)
{
    global $koneksi;
    jalankan(
        "INSERT INTO artikel (id_anggota, judul_artikel, abstrak, isi_artikel, nama_berkas, jumlah_kata, tahun_sumber_terlama, ada_pustaka, orisinal, status_seleksi)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        "issssiiiis",
        [$id_anggota, $d["judul"], $d["abstrak"], ($d["isi"] ?? "") !== "" ? $d["isi"] : null, ($d["nama_berkas"] ?? ""), $d["jumlah_kata"],
         $d["tahun_terlama"], ($d["ada_pustaka"] ? 1 : 0), ($d["orisinal"] ? 1 : 0), $d["status"]]
    );
    return mysqli_insert_id($koneksi);
}

function hitung_kriteria($artikel)
{
    $tema   = (stripos($artikel["judul_artikel"] . " " . $artikel["abstrak"], "batik") !== false);
    $sitasi = ((int) $artikel["ada_pustaka"] === 1 && (int) $artikel["tahun_sumber_terlama"] >= TAHUN_MIN_SUMBER);
    $skor   = (int) $tema + (int) $sitasi + (int) $artikel["orisinal"];
    return ["tema" => $tema, "sitasi" => $sitasi, "skor" => $skor];
}

function tentukan_status($kriteria)
{
    if (!$kriteria["tema"]) {
        return "Ditolak";
    }
    if ($kriteria["skor"] === 3) {
        return "Lolos Seleksi";
    }
    return "Revisi";
}

// Mengubah teks isi artikel (kolom isi_artikel) menjadi HTML yang aman.
//  - paragraf dipisah satu baris kosong
//  - baris yang diawali "## " menjadi subjudul bagian (dan masuk daftar isi)
//  - blok yang semua barisnya diawali "- " menjadi daftar berbutir
// Hasil: ["html" => string, "daftar_isi" => [id => judul bagian], "jumlah_kata" => int]
function format_isi_artikel($teks)
{
    $teks   = trim(str_replace(["\r\n", "\r"], "\n", (string) $teks));
    $hasil  = ["html" => "", "daftar_isi" => [], "jumlah_kata" => 0];
    if ($teks === "") {
        return $hasil;
    }
    $hasil["jumlah_kata"] = count(preg_split("/\s+/u", $teks, -1, PREG_SPLIT_NO_EMPTY));

    $nomor = 0;
    foreach (preg_split("/\n{2,}/", $teks) as $blok) {
        $blok = trim($blok);
        if ($blok === "") {
            continue;
        }
        if (strpos($blok, "## ") === 0 && strpos($blok, "\n") === false) {
            $nomor++;
            $judul = trim(substr($blok, 3));
            $id    = "bagian-" . $nomor;
            $hasil["daftar_isi"][$id] = $judul;
            $hasil["html"] .= '<h3 class="jurnal-subjudul" id="' . $id . '">' . e($judul) . "</h3>\n";
            continue;
        }
        $baris    = explode("\n", $blok);
        $semua_li = true;
        foreach ($baris as $b) {
            if (strpos(trim($b), "- ") !== 0) {
                $semua_li = false;
                break;
            }
        }
        if ($semua_li) {
            $hasil["html"] .= "<ul>\n";
            foreach ($baris as $b) {
                $hasil["html"] .= "<li>" . e(trim(substr(trim($b), 2))) . "</li>\n";
            }
            $hasil["html"] .= "</ul>\n";
        } else {
            $hasil["html"] .= "<p>" . nl2br(e($blok)) . "</p>\n";
        }
    }
    return $hasil;
}

function format_sitasi($penulis, $tahun, $judul)
{
    $bagian   = preg_split("/\s+/", trim($penulis), -1, PREG_SPLIT_NO_EMPTY);
    $belakang = array_pop($bagian);
    $inisial  = "";
    foreach ($bagian as $b) {
        $inisial .= strtoupper(substr($b, 0, 1)) . ". ";
    }
    $nama_sitasi = ($inisial === "") ? $belakang : $belakang . ", " . trim($inisial);
    return $nama_sitasi . " (" . $tahun . "). " . $judul . ". Galeri Seni Batik Cirebon.";
}

// ===================== KESAN DAN PESAN (untuk index.php) =====================

function simpan_kesan($id_anggota, $nama, $email, $isi)
{
    jalankan(
        "INSERT INTO kesan_pesan (id_anggota, nama_pengirim, email_pengirim, isi_pesan) VALUES (?, ?, ?, ?)",
        "isss", [$id_anggota, $nama, $email, $isi]
    );
}

function ambil_kesan_terbaru($jumlah)
{
    $jumlah = (int) $jumlah;
    return ambil_semua(jalankan(
        "SELECT nama_pengirim, isi_pesan, tanggal_kirim FROM kesan_pesan
         ORDER BY tanggal_kirim DESC, id_pesan DESC LIMIT " . $jumlah
    ));
}
<?php
include_once "service/database.php";
require_once "fungsi.php";

wajib_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katalog.php");
    exit;
}
periksa_csrf();

$nomor  = trim($_POST["nomor_inventaris"] ?? "");
$koleksi = ($nomor !== "") ? ambil_satu(jalankan("SELECT gambar FROM koleksi_batik WHERE nomor_inventaris = ? LIMIT 1", "s", [$nomor])) : false;

if ($koleksi === false) {
    header("Location: katalog.php?hapus_gagal=1");
    exit;
}

try {
    jalankan("DELETE FROM koleksi_batik WHERE nomor_inventaris = ?", "s", [$nomor]);
} catch (mysqli_sql_exception $ex) {
    header("Location: katalog.php?hapus_gagal=1");
    exit;
}

// hapus berkas gambar unggahan (gambar bawaan di folder images/ tidak disentuh)
$gambar = basename((string) ($koleksi["gambar"] ?? ""));
if ($gambar !== "" && is_file(__DIR__ . "/uploads/koleksi/" . $gambar)) {
    unlink(__DIR__ . "/uploads/koleksi/" . $gambar);
}

header("Location: katalog.php?terhapus=" . urlencode($nomor));
exit;

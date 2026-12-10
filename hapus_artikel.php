<?php
include_once "service/database.php";
require_once "fungsi.php";

wajib_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: artikel.php");
    exit;
}
periksa_csrf();

$id      = (int) ($_POST["id_artikel"] ?? 0);
$status  = $_POST["status"] ?? "Semua";
$daftar  = daftar_status_artikel();
if (!in_array($status, $daftar, true)) {
    $status = "Semua";
}
$kembali = "artikel.php?status=" . urlencode($status);

$artikel = ($id > 0) ? ambil_satu(jalankan("SELECT * FROM artikel WHERE id_artikel = ? LIMIT 1", "i", [$id])) : false;
if ($artikel === false) {
    header("Location: " . $kembali . "&hapus_gagal=1");
    exit;
}

try {
    jalankan("DELETE FROM artikel WHERE id_artikel = ?", "i", [$id]);
} catch (mysqli_sql_exception $ex) {
    header("Location: " . $kembali . "&hapus_gagal=1");
    exit;
}

// hapus berkas naskah dan PDF milik artikel ini
foreach (["nama_berkas", "berkas_pdf"] as $kolom) {
    $nama = basename((string) ($artikel[$kolom] ?? ""));
    if ($nama !== "" && is_file(__DIR__ . "/uploads/artikel/" . $nama)) {
        unlink(__DIR__ . "/uploads/artikel/" . $nama);
    }
}

header("Location: " . $kembali . "&terhapus=1");
exit;

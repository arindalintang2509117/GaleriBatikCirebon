<?php
include_once "service/database.php";
require_once "fungsi.php";

wajib_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: artikel.php");
    exit;
}
periksa_csrf();

// ===================== SEQUENCE: baca masukan =====================
$id      = (int) ($_POST["id_artikel"] ?? 0);
$aksi    = $_POST["aksi"] ?? "";
$catatan = trim((string) ($_POST["catatan"] ?? ""));
$status  = $_POST["status"] ?? "Semua";
if (!in_array($status, daftar_status_artikel(), true)) {
    $status = "Semua";
}
$kembali = "artikel.php?status=" . urlencode($status) . "&pesan=";

// ===================== SELECTION: pilih aksi =====================
try {
    if ($id <= 0) {
        $hasil = "gagal";
    } elseif ($aksi === "posting") {
        $hasil = posting_artikel($id) ? "diposting" : "gagal";
    } elseif ($aksi === "revisi") {
        $panjang = mb_strlen($catatan);
        if ($panjang < 10 || $panjang > 1000) {
            $hasil = "catatan_kurang";
        } else {
            $hasil = revisi_artikel($id, $catatan) ? "revisi" : "gagal";
        }
    } else {
        $hasil = "gagal";
    }
} catch (mysqli_sql_exception $ex) {
    $hasil = "gagal";
}

header("Location: " . $kembali . $hasil);
exit;

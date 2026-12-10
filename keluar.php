<?php
// keluar.php : mengakhiri sesi login lalu kembali ke halaman masuk.
require_once "fungsi.php";
$_SESSION = [];
session_destroy();
header("Location: anggota.php?tab=masuk");
exit;
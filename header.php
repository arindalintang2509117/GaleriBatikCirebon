<?php
// layout/header.php
// Modul tampilan berulang: <head>, branding lembaga, dan menu navigasi.
// Variabel dari file pemanggil:
//   $judul_halaman : judul pada tag <title>
//   $mode_polos    : bila true, bilah header tidak ditampilkan (halaman anggota dan profil)
require_once __DIR__ . "/../fungsi.php";

if (!isset($judul_halaman)) {
    $judul_halaman = "Galeri Seni Batik Cirebon";
}

// Status akun untuk ikon di kanan atas
$sudah_login = isset($_SESSION["email"]);                 // Boolean
$foto_header = $_SESSION["foto"] ?? "";                   // String : nama berkas foto profil
$jalur_foto  = __DIR__ . "/../uploads/" . $foto_header;
$tampil_foto = ($foto_header !== "" && is_file($jalur_foto));   // Boolean
$tautan_akun = $sudah_login ? "profil.php" : "anggota.php";     // String
$nama_tampil = ($_SESSION["username"] ?? "") !== "" ? $_SESSION["username"] : ($_SESSION["nama"] ?? "");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman) ?> - Galeri Seni Batik Cirebon</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Epilogue:ital,wght@0,100..900;1,100..900&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">
</head>
<body>
<?php if (empty($mode_polos)): ?>
    <header>
       <h1>Galeri Seni Batik Cirebon</h1>
        <nav>
            <a href="index.php#tentang">Tentang Kami</a>
            <a href="katalog.php">Koleksi</a>
            <a href="artikel.php">Artikel</a>
            <a href="kontak.php">Kontak</a>
        </nav>
        <form class="header-cari" role="search" action="katalog.php" method="get">
            <input type="search" name="q" aria-label="Cari koleksi batik" value="<?= htmlspecialchars($_GET["q"] ?? "") ?>">
            <button type="submit" aria-label="Cari">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="3"
                    stroke-linecap="round" aria-hidden="true">
                    <circle cx="10" cy="10" r="6.5"></circle>
                    <line x1="15" y1="15" x2="21" y2="21"></line>
                </svg>
            </button>
        </form>
        <?php if ($sudah_login): ?>
            <span class="header-sapa">Halo, <?= htmlspecialchars($nama_tampil) ?><?= adalah_admin() ? " (admin)" : "" ?> &middot; <a href="keluar.php">Keluar</a></span>
        <?php endif; ?>
        <a href="<?= $tautan_akun ?>" class="header-akun" aria-label="Akun saya">
            <?php if ($tampil_foto): ?>
                <img src="uploads/<?= htmlspecialchars($foto_header) ?>?v=<?= filemtime($jalur_foto) ?>" alt="Foto profil <?= htmlspecialchars($nama_tampil) ?>">
            <?php else: ?>
            <svg viewBox="0 0 24 24" width="100%" height="100%" fill="currentColor" aria-hidden="true">
                <circle cx="12" cy="8" r="4.6"></circle>
                <path d="M3.5 22c0-5 3.8-8 8.5-8s8.5 3 8.5 8z"></path>
            </svg>
            <?php endif; ?>
        </a>
    </header>
<?php endif; ?>
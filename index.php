<?php require_once "fungsi.php";

$judul_halaman   = "Beranda";
$login_berhasil  = isset($_SESSION["email"]);          
$nama_pengunjung = $_SESSION["nama"] ?? "Pengunjung";  
$pesan_min       = 10;                                 
$pesan_maks      = 500;                                
$tampil_hasil    = false;                              
$email_kesan     = $_SESSION["email"] ?? "";           
$isi_pesan       = "";                                 
$jumlah_kata     = 0;                                  
$panjang_pesan   = 0;                                  
$status_kesan    = "";                                 
$jenis_pesan     = "info";                             
$jumlah_tampil   = 3;                                  

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tampil_hasil  = true;
    $email_kesan   = trim($_POST["email"] ?? "");
    $isi_pesan     = trim($_POST["pesan"] ?? "");
    $panjang_pesan = mb_strlen($isi_pesan);
    $jumlah_kata   = count(preg_split("/\s+/u", $isi_pesan, -1, PREG_SPLIT_NO_EMPTY));

    if ($email_kesan === "" || $isi_pesan === "") {
        $status_kesan = "Email dan pesan wajib diisi.";
        $jenis_pesan  = "gagal";
    } elseif (!filter_var($email_kesan, FILTER_VALIDATE_EMAIL)) {
        $status_kesan = "Format email tidak valid.";
        $jenis_pesan  = "gagal";
    } elseif ($panjang_pesan < $pesan_min) {
        $status_kesan = "Pesan terlalu pendek. Minimal " . $pesan_min . " karakter (saat ini " . $panjang_pesan . ").";
        $jenis_pesan  = "gagal";
    } elseif ($panjang_pesan > $pesan_maks) {
        $status_kesan = "Pesan terlalu panjang. Maksimal " . $pesan_maks . " karakter (saat ini " . $panjang_pesan . ").";
        $jenis_pesan  = "gagal";
    } else {
        // simpan ke tabel kesan_pesan (INSERT); id_anggota null bila pengirim belum login
        simpan_kesan($_SESSION["id_anggota"] ?? null, $nama_pengunjung, $email_kesan, $isi_pesan);
        $status_kesan = "Terima kasih, " . $nama_pengunjung . "! Kesan dan pesanmu (" . $jumlah_kata . " kata) sudah terkirim.";
        $jenis_pesan  = "sukses";
        $isi_pesan    = "";   
    }
}

// tiga pesan terbaru dari tabel kesan_pesan (SELECT ... ORDER BY ... LIMIT)
$kesan_terbaru = ambil_kesan_terbaru($jumlah_tampil);

include "layout/header.php";
?>
    <main>
        <section id="tentang" class="tentang">
            <img class="tentang-img" src="images/BATIK TRUSMI CIREBON.jpg" alt="kunjungan galeri batik trusmi cirebon">
            <div class="tentang-selamat">
                <h3>Selamat Datang Di Galeri Digital Batik Seni Cirebon</h3>
                <p>Galeri ini hadir untuk mendigitalkan koleksi batik pesisir khas Cirebon. Melalui platform digital ini, koleksi yang sebelumnya hanya bisa diakses secara fisik di galeri kini dapat dijangkau oleh siapapun dan dimanapun</p>
            </div>
        </section>
        <section id="unggulan" class="unggulan">
            <h3 class="unggulan-judul">Koleksi Unggulan</h3>
            <div class="unggulan-grid">
                <article class="unggulan-card">
                    <img src="images/BATIK MEGA MENDUNG.jpg" alt="batik motif mega mendung dengan warna biru">
                    <div class="unggulan-card-body">
                        <h4>Mega Mendung</h4>
                        <p>Batik dengan motif awan serta warna lembut.</p>
                        <a href="detail_koleksi.php?no=BTK-PSR-001" class="unggulan-detail">Lihat Detail &gt;</a>
                    </div>
                </article>
                <article class="unggulan-card">
                    <img src="images/BATIK PATRAN KEMBANG.jpg" alt="batik motif patran kembang">
                    <div class="unggulan-card-body">
                        <h4>Patran Kembang</h4>
                        <p>Batik dengan motif tumbuhan menjalar.</p>
                        <a href="detail_koleksi.php?no=BTK-PSR-002" class="unggulan-detail">Lihat Detail &gt;</a>
                    </div>       
                </article>
                <article class="unggulan-card">
                    <img src="images/BATIK PAKSI NAGA LIMAN.jpg" alt="batik motif paksi naga liman">
                    <div class="unggulan-card-body">
                        <h4>Paksi Naga Liman</h4>
                        <p>Batik dengan motif kereta keraton Cirebon.</p>
                        <a href="detail_koleksi.php?no=BTK-KRT-001" class="unggulan-detail">Lihat Detail &gt;</a>
                    </div>
                </article>
            </div>
            <p class="lihat-semua"><a href="katalog.php">Lihat seluruh koleksi &gt;</a></p>
        </section>
        <aside id="kontak" class="kontak">
            <h3>Kesan dan Pesan</h3>
            <iframe class="kontak-peta" title="Lokasi Batik Trusmi Cirebon"
                src="https://www.google.com/maps?q=Batik+Trusmi+Cirebon&output=embed" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"></iframe>
            <form class="kontak-form" id="form-kesan" action="index.php#kontak" method="post">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" placeholder="Alamat Email" required value="<?= e($email_kesan) ?>">
                <label for="pesan">Kesan dan Pesan:</label>
                <textarea id="pesan" name="pesan" rows="5" placeholder="Bagikan cerita anda..." minlength="<?= $pesan_min ?>" maxlength="<?= $pesan_maks ?>" required><?= e($isi_pesan) ?></textarea>
                <button type="submit">Submit</button>
                <p class="kontak-status" role="status" aria-live="polite"><?= $tampil_hasil ? e($status_kesan) : "" ?></p>
            </form>
            <?php if (count($kesan_terbaru) > 0): ?>
                <h3>Pesan Terbaru</h3>
                <?php foreach ($kesan_terbaru as $k): ?>
                    <p class="kontak-status"><strong><?= e($k["nama_pengirim"]) ?></strong> (<?= e(date("d-m-Y H:i", strtotime($k["tanggal_kirim"]))) ?>): <?= e($k["isi_pesan"]) ?></p>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </main>
<?php include "layout/footer.php"; ?>
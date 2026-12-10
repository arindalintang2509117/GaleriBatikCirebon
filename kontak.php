<?php
require_once "fungsi.php";

$judul_halaman = "Kontak";

// ===== Ubah data kontak di sini =====
$kontak = [
    "kurator_nama"  => "Kurator Galeri Seni Batik Cirebon",
    "kurator_wa"    => "6281200000000",             // format 62... tanpa tanda + atau spasi
    "kurator_tampil" => "0812-0000-0000",
    "email"         => "galeri@contoh.com",
    "telepon"       => "(0231) 000-000",
    "alamat"        => "Batik Trusmi, Cirebon, Jawa Barat (lihat peta di bawah)",
    "jam_buka"      => "Setiap hari, 09.00 - 17.00 WIB",
    "reservasi"     => "Kunjungan rombongan sebaiknya dipesan 3 hari sebelumnya lewat WhatsApp kurator.",
];
$sosial = [
    ["nama" => "Instagram", "akun" => "@galeribatikcirebon",  "url" => "https://www.instagram.com/galeribatikcirebon", "warna" => "#c13584"],
    ["nama" => "Facebook",  "akun" => "Galeri Seni Batik Cirebon", "url" => "https://www.facebook.com/galeribatikcirebon", "warna" => "#1877f2"],
    ["nama" => "TikTok",    "akun" => "@galeribatikcirebon",  "url" => "https://www.tiktok.com/@galeribatikcirebon",  "warna" => "#111111"],
    ["nama" => "YouTube",   "akun" => "Galeri Seni Batik Cirebon", "url" => "https://www.youtube.com/@galeribatikcirebon", "warna" => "#e62117"],
];
$teks_kunjungan = rawurlencode("Halo, saya ingin berkunjung ke Galeri Seni Batik Cirebon. Mohon info jadwal kunjungan.");
$teks_kurator   = rawurlencode("Halo kurator, saya ingin bertanya tentang koleksi batik.");

include "layout/header.php";
?>
    <main class="formulir-halaman halaman-kontak">
        <h2 class="halaman-judul">Kontak</h2>
        <p class="form-pengantar">Hubungi kami untuk bertanya tentang koleksi, berkonsultasi dengan kurator, atau mengatur kunjungan ke galeri.</p>

        <div class="kontak-grid">
            <section class="kontak-kartu">
                <h3>Media Sosial</h3>
                <ul class="sosial-daftar">
                    <?php foreach ($sosial as $s): ?>
                        <li>
                            <a href="<?= e($s["url"]) ?>" target="_blank" rel="noopener">
                                <span class="sosial-ikon" style="background-color: <?= e($s["warna"]) ?>;"><?= e(strtoupper(substr($s["nama"], 0, 1))) ?></span>
                                <span><strong><?= e($s["nama"]) ?></strong><br><small><?= e($s["akun"]) ?></small></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="kontak-kartu">
                <h3>Kurator Galeri</h3>
                <p><strong><?= e($kontak["kurator_nama"]) ?></strong></p>
                <p>WhatsApp: <?= e($kontak["kurator_tampil"]) ?></p>
                <p class="kontak-keterangan">Tanyakan koleksi, makna motif, atau minta rekomendasi batik.</p>
                <a href="https://wa.me/<?= e($kontak["kurator_wa"]) ?>?text=<?= $teks_kurator ?>" class="tombol-tambah" target="_blank" rel="noopener">Chat Kurator</a>
            </section>

            <section class="kontak-kartu">
                <h3>Informasi Kunjungan</h3>
                <p><strong>Alamat</strong><br><?= e($kontak["alamat"]) ?></p>
                <p><strong>Jam kunjungan</strong><br><?= e($kontak["jam_buka"]) ?></p>
                <p><strong>Yang dapat dihubungi</strong><br>Email: <?= e($kontak["email"]) ?><br>Telepon: <?= e($kontak["telepon"]) ?></p>
                <p class="kontak-keterangan"><?= e($kontak["reservasi"]) ?></p>
                <a href="https://wa.me/<?= e($kontak["kurator_wa"]) ?>?text=<?= $teks_kunjungan ?>" class="tombol-tambah" target="_blank" rel="noopener">Atur Jadwal Kunjungan</a>
            </section>
        </div>

        <iframe class="kontak-peta-besar" title="Lokasi Batik Trusmi Cirebon"
            src="https://www.google.com/maps?q=Batik+Trusmi+Cirebon&output=embed" loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"></iframe>
    </main>
<?php include "layout/footer.php"; ?>
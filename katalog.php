<?php
include_once "service/database.php";
require_once "fungsi.php";

// ===================== SEQUENCE: inisialisasi variabel =====================
$judul_halaman  = "Koleksi Batik";
$admin          = adalah_admin();                      // Boolean : true bila yang login berperan admin
$kata_kunci     = trim($_GET["q"] ?? "");              // String  : kata kunci pencarian
$id_kategori    = (int) ($_GET["kategori"] ?? 0);      // Integer : tab kategori (0 = semua)
$id_teknik      = (int) ($_GET["teknik"] ?? 0);        // Integer : filter teknik (0 = semua)
$urut           = $_GET["urut"] ?? "terbaru";          // String  : cara pengurutan
$nomor_baru     = trim($_GET["baru"] ?? "");           // String  : nomor inventaris yang baru ditambahkan
$nomor_hapus    = trim($_GET["terhapus"] ?? "");       // String  : nomor inventaris yang baru dihapus
$hapus_gagal    = isset($_GET["hapus_gagal"]);         // Boolean : penghapusan gagal

// Pilihan pengurutan yang diizinkan (kunci => bagian ORDER BY dan label)
$daftar_urut = [
    "terbaru"    => ["k.tanggal_masuk DESC, k.id_koleksi DESC",              "Terbaru"],
    "judul_az"   => ["k.judul_koleksi ASC",                                  "Judul A-Z"],
    "judul_za"   => ["k.judul_koleksi DESC",                                 "Judul Z-A"],
    "tahun_baru" => ["k.tahun_pembuatan IS NULL, k.tahun_pembuatan DESC",    "Tahun terbaru"],
    "tahun_lama" => ["k.tahun_pembuatan IS NULL, k.tahun_pembuatan ASC",     "Tahun terlama"],
];
if (!isset($daftar_urut[$urut])) {
    $urut = "terbaru";
}

// Membuat alamat katalog dengan mempertahankan pilihan lain (dipakai oleh tab kategori)
function url_katalog($ubah)
{
    global $kata_kunci, $id_kategori, $id_teknik, $urut;
    $param = ["q" => $kata_kunci, "kategori" => $id_kategori, "teknik" => $id_teknik, "urut" => $urut];
    foreach ($ubah as $kunci => $nilai) {
        $param[$kunci] = $nilai;
    }
    $param = array_filter($param, function ($v) {
        return $v !== "" && $v !== 0 && $v !== "terbaru";
    });
    return "katalog.php" . (count($param) > 0 ? "?" . http_build_query($param) : "");
}

// ===================== SELECT: pilihan tab kategori dan filter teknik =====================
$hasil_kategori = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_koleksi ORDER BY id_kategori ASC");
$hasil_teknik   = mysqli_query($koneksi, "SELECT id_teknik, nama_teknik FROM teknik_pembuatan ORDER BY id_teknik ASC");

// ===================== SELECT: data koleksi (JOIN tiga tabel) =====================
$sql = "SELECT k.nomor_inventaris, k.judul_koleksi, k.gambar, k.tahun_pembuatan, c.nama_kategori, t.nama_teknik
        FROM koleksi_batik AS k
        INNER JOIN kategori_koleksi AS c ON k.id_kategori = c.id_kategori
        INNER JOIN teknik_pembuatan AS t ON k.id_teknik = t.id_teknik
        WHERE 1 = 1";
$tipe  = "";
$param = [];

if ($kata_kunci !== "") {
    $sql    .= " AND (k.judul_koleksi LIKE ? OR k.nomor_inventaris LIKE ?)";
    $like    = "%" . $kata_kunci . "%";
    $tipe   .= "ss";
    $param[] = $like;
    $param[] = $like;
}
if ($id_kategori > 0) {
    $sql    .= " AND k.id_kategori = ?";
    $tipe   .= "i";
    $param[] = $id_kategori;
}
if ($id_teknik > 0) {
    $sql    .= " AND k.id_teknik = ?";
    $tipe   .= "i";
    $param[] = $id_teknik;
}
$sql .= " ORDER BY " . $daftar_urut[$urut][0];

$stmt   = jalankan($sql, $tipe, $param);
$hasil  = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($hasil);                              // Integer : jumlah koleksi yang tampil

// ===================== TAMPILAN =====================
include "layout/header.php";
?>
    <main class="halaman-koleksi">
        <section class="koleksi-isi">
            <div class="judul-baris">
                <h2 class="halaman-judul">Koleksi Batik</h2>
                <?php if ($admin): ?>
                    <a href="tambah_koleksi.php" class="tombol-tambah">+ Tambah Koleksi</a>
                <?php endif; ?>
            </div>

            <?php if ($nomor_baru !== ""): ?>
                <div class="hasil hasil-sukses" role="status"><p>Koleksi <strong><?= e($nomor_baru) ?></strong> berhasil ditambahkan dan tampil di bagian paling atas.</p></div>
            <?php endif; ?>

            <?php if ($nomor_hapus !== ""): ?>
                <div class="hasil hasil-sukses" role="status"><p>Koleksi <strong><?= e($nomor_hapus) ?></strong> berhasil dihapus.</p></div>
            <?php endif; ?>
            <?php if ($hapus_gagal): ?>
                <div class="hasil hasil-gagal" role="status"><p>Koleksi tidak dapat dihapus. Silakan coba lagi.</p></div>
            <?php endif; ?>

            <nav class="katalog-tab" aria-label="Kategori koleksi">
                <a href="<?= e(url_katalog(["kategori" => 0])) ?>" class="<?= $id_kategori === 0 ? "aktif" : "" ?>">Semua</a>
                <?php while ($kat = mysqli_fetch_assoc($hasil_kategori)): ?>
                    <a href="<?= e(url_katalog(["kategori" => (int) $kat["id_kategori"]])) ?>" class="<?= $id_kategori === (int) $kat["id_kategori"] ? "aktif" : "" ?>"><?= e($kat["nama_kategori"]) ?></a>
                <?php endwhile; ?>
            </nav>

            <p class="katalog-info">
                Menampilkan <strong><?= $jumlah ?></strong> koleksi<?= $kata_kunci !== "" ? " untuk \"" . e($kata_kunci) . "\"" : "" ?>.
            </p>

            <div class="katalog-grid">
            <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
                <?php
                    // gambar: unggahan admin (kolom gambar) atau, bila tidak ada, berkas di folder images/
                    $berkas_gambar = gambar_koleksi($row["judul_koleksi"], $row["gambar"] ?? "");
                    $ada_gambar    = ($berkas_gambar !== "");
                    $baru          = ($row["nomor_inventaris"] === $nomor_baru);
                ?>
                <article class="katalog-kartu<?= $baru ? " kartu-baru" : "" ?>">
                    <?php if ($ada_gambar): ?>
                        <img src="<?= e($berkas_gambar) ?>" alt="Batik <?= e($row["judul_koleksi"]) ?>">
                    <?php else: ?>
                        <div class="placeholder" role="img" aria-label="Gambar belum tersedia"></div>
                    <?php endif; ?>
                    <h4><?= e($row["judul_koleksi"]) ?></h4>
                    <p class="kartu-meta"><?= e($row["nama_kategori"]) ?> &middot; <?= e($row["nama_teknik"]) ?></p>
                    <p class="kartu-nomor">No. <?= e($row["nomor_inventaris"]) ?> &middot; <?= $row["tahun_pembuatan"] !== null ? e($row["tahun_pembuatan"]) : "tahun belum diketahui" ?></p>
                    <a href="detail_koleksi.php?no=<?= urlencode($row["nomor_inventaris"]) ?>" class="tombol-pil">Lihat Detail &gt;</a>
                    <?php if ($admin): ?>
                    <div class="kartu-aksi">
                        <a href="edit_koleksi.php?no=<?= urlencode($row["nomor_inventaris"]) ?>" class="tombol-edit">Edit</a>
                        <form action="hapus_koleksi.php" method="POST"
                              onsubmit="return confirm(<?= e(json_encode("Hapus koleksi \"" . $row["judul_koleksi"] . "\"? Tindakan ini tidak dapat dibatalkan.", JSON_UNESCAPED_UNICODE)) ?>);">
                            <?= input_csrf() ?>
                            <input type="hidden" name="nomor_inventaris" value="<?= e($row["nomor_inventaris"]) ?>">
                            <button type="submit" class="tombol-hapus">Hapus</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </article>
            <?php endwhile; ?>
            </div>

            <?php if ($jumlah === 0): ?>
                <p class="hasil hasil-gagal">Tidak ada koleksi yang cocok. <a href="katalog.php">Tampilkan semua koleksi</a>.</p>
            <?php endif; ?>
        </section>

        <!-- Panel filter di kanan: pengurutan dan teknik pembuatan -->
        <aside class="katalog-samping">
            <form action="katalog.php" method="get">
                <input type="hidden" name="q" value="<?= e($kata_kunci) ?>">
                <input type="hidden" name="kategori" value="<?= $id_kategori ?>">

                <label class="judul-filter" for="urut">Pengurutan:</label>
                <select id="urut" name="urut" class="filter-urut">
                    <?php foreach ($daftar_urut as $kunci => $isi): ?>
                        <option value="<?= e($kunci) ?>" <?= $urut === $kunci ? "selected" : "" ?>><?= e($isi[1]) ?></option>
                    <?php endforeach; ?>
                </select>

                <fieldset>
                    <legend>Teknik Pembuatan:</legend>
                    <label class="filter-pilihan"><input type="radio" name="teknik" value="0" <?= $id_teknik === 0 ? "checked" : "" ?>> Semua teknik</label>
                    <?php while ($tek = mysqli_fetch_assoc($hasil_teknik)): ?>
                        <label class="filter-pilihan"><input type="radio" name="teknik" value="<?= (int) $tek["id_teknik"] ?>" <?= $id_teknik === (int) $tek["id_teknik"] ? "checked" : "" ?>> <?= e($tek["nama_teknik"]) ?></label>
                    <?php endwhile; ?>
                </fieldset>

                <button type="submit" class="tombol-terapkan">Terapkan Filter</button>
            </form>

            <h3>Konsultasi Kurator:</h3>
            <p>Butuh bantuan memilih? Konsultasikan dengan kurator galeri kami!</p>
            <!-- Ganti 62xxxxxxxxxx dengan nomor WhatsApp kurator -->
            <a href="https://wa.me/62xxxxxxxxxx" class="tombol-wa" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8.5 7.5c-.5 1 0 2.8 1.7 4.6s3.6 2.4 4.6 1.9l.8-1.2-2-1-.8.6c-.7-.3-1.7-1.3-2-2l.6-.8-1-2z" fill="currentColor"/></svg>
                WhatsApp
            </a>
        </aside>
    </main>
<?php include "layout/footer.php"; ?>
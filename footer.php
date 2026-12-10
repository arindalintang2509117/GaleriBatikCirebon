<?php
// layout/footer.php
// Modul tampilan berulang: hak cipta dan penutup tag </body></html>.
// Bila $mode_polos = true, hanya tag penutup yang dicetak (tanpa footer).
?>
<?php if (empty($mode_polos)): ?>
    <footer>
        <hr>
        <p>&copy; <?= date("Y") ?> Galeri Seni Batik Cirebon. Dibuat Oleh: Arinda Lintang Aulia - NIM: 250911718720</p>
    </footer>
<?php endif; ?>
</body>
</html>
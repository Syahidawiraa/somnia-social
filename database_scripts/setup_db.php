<?php
require_once 'config/db.php';

$sql_file = __DIR__ . '/database.sql';

if (file_exists($sql_file)) {
    $sql = file_get_contents($sql_file);
    try {
        // execute multi query
        $pdo->exec($sql);
        echo "<div style='background: #161b22; color: #c9d1d9; font-family: monospace; padding: 20px;'>";
        echo "<h2 style='color: #2ea043;'>[SUCCESS] Database berhasil di-setup!</h2>";
        echo "<p>Tabel 'users' dan 'news' sudah berhasil dibuat beserta akun admin default.</p>";
        echo "<a href='index.php' style='color: #58a6ff; text-decoration: none;'>&gt; Klik di sini untuk kembali ke Beranda</a>";
        echo "</div>";
    } catch (PDOException $e) {
        echo "<div style='background: #161b22; color: #da3633; font-family: monospace; padding: 20px;'>";
        echo "<h2>[ERROR] Gagal menjalankan script SQL.</h2>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "</div>";
    }
} else {
    echo "File database.sql tidak ditemukan.";
}
?>

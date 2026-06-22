<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

echo "Koneksi OK. Database: " . htmlspecialchars($DB_NAME, ENT_QUOTES);

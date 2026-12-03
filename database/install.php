<?php
/**
 * Installer database (dijalankan lewat command line):
 *
 *     php database/install.php
 *
 * Langkah:
 *   1. Membuat database & seluruh tabel dari schema.sql
 *   2. Mengisi data awal (seed): kategori, gedung, fasilitas, user demo, laporan contoh
 *   3. Membuat foto contoh untuk laporan (pakai ekstensi GD)
 */
if (PHP_SAPI !== 'cli') {
    exit('Jalankan file ini lewat command line: php database/install.php');
}

require __DIR__ . '/../config/config.php';

echo "== CampusCare Installer ==\n";

// 1. Koneksi ke server MySQL (tanpa memilih database dulu)
$pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// 2. Jalankan schema.sql (dipecah per perintah ;)
$sql = file_get_contents(__DIR__ . '/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);           // hapus komentar
$sql = str_replace('campus_service', DB_NAME, $sql);      // ikuti nama DB di config
foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    $pdo->exec($statement);
}
$pdo->exec('USE `' . DB_NAME . '`');
echo "[OK] Database & tabel dibuat\n";

// 3. Kategori pengaduan
$categories = [
    ['Ruang Kelas',       'Classroom',         'academic-cap', '#6366f1'],
    ['Laboratorium',      'Laboratory',        'beaker',       '#8b5cf6'],
    ['Komputer',          'Computer',          'computer',     '#0ea5e9'],
    ['Jaringan Internet', 'Internet Network',  'wifi',         '#14b8a6'],
    ['AC',                'Air Conditioner',   'sun',          '#f59e0b'],
    ['Proyektor',         'Projector',         'presentation', '#ec4899'],
    ['Lift',              'Elevator',          'arrows-updown','#ef4444'],
    ['Fasilitas Lainnya', 'Other Facilities',  'squares',      '#64748b'],
];
$stmt = $pdo->prepare('INSERT INTO categories (name_id, name_en, icon, color) VALUES (?, ?, ?, ?)');
foreach ($categories as $c) $stmt->execute($c);
echo "[OK] " . count($categories) . " kategori\n";

// 4. Gedung (silakan sesuaikan lewat menu Gedung)
$buildings = [
    ['FST-A', 'Gedung A Fakultas Sains dan Teknologi', 4, 'Ruang kuliah & ruang dosen.'],
    ['FST-B', 'Gedung B Laboratorium Terpadu',          3, 'Laboratorium komputer, fisika, kimia, dan biologi.'],
    ['FST-C', 'Gedung C Pusat Layanan Akademik',        5, 'Layanan akademik, perpustakaan fakultas, aula.'],
];
$stmt = $pdo->prepare('INSERT INTO buildings (code, name, floors, description) VALUES (?, ?, ?, ?)');
foreach ($buildings as $b) $stmt->execute($b);
echo "[OK] " . count($buildings) . " gedung\n";

// 5. Fasilitas: [nama, kategori_id, gedung_id, lantai, ruangan, kondisi]
$facilities = [
    ['Ruang Kelas A.201',            1, 1, 2, 'A.201',      'baik'],
    ['Ruang Kelas A.305',            1, 1, 3, 'A.305',      'rusak_ringan'],
    ['Lab Komputer Dasar',           2, 2, 1, 'B.101',      'baik'],
    ['Lab Jaringan Komputer',        2, 2, 2, 'B.204',      'baik'],
    ['PC Lab Komputer Dasar (40 unit)', 3, 2, 1, 'B.101',   'rusak_ringan'],
    ['Access Point Lantai 2 Gedung A', 4, 1, 2, 'Koridor A2', 'baik'],
    ['Router Utama Gedung B',        4, 2, 1, 'Ruang Server B', 'baik'],
    ['AC Ruang A.201',               5, 1, 2, 'A.201',      'baik'],
    ['AC Lab Jaringan',              5, 2, 2, 'B.204',      'rusak_berat'],
    ['Proyektor Ruang A.305',        6, 1, 3, 'A.305',      'rusak_ringan'],
    ['Proyektor Aula',               6, 3, 5, 'Aula C.501', 'baik'],
    ['Lift Gedung C',                7, 3, 1, 'Lobi C',     'baik'],
    ['Toilet Lantai 3 Gedung A',     8, 1, 3, 'Toilet A3',  'baik'],
];
$stmt = $pdo->prepare('INSERT INTO facilities (name, category_id, building_id, floor, room, `condition`) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($facilities as $f) $stmt->execute($f);
echo "[OK] " . count($facilities) . " fasilitas\n";

// 6. User demo (password di-hash dengan password_hash / bcrypt)
$users = [
    ['Administrator FST',  'admin@campus.test',    'admin123',   'admin',   'tendik',    '198001012005011001', '081200000001'],
    ['Budi Santoso',       'petugas@campus.test',  'petugas123', 'petugas', 'tendik',    '198502142010011002', '081200000002'],
    ['Rina Wulandari',     'petugas2@campus.test', 'petugas123', 'petugas', 'tendik',    '199003212015012003', '081200000003'],
    ['Andi Pratama',       'pelapor@campus.test',  'pelapor123', 'pelapor', 'mahasiswa', '12409011010099',     '081200000004'],
    ['Dr. Siti Rahmawati', 'dosen@campus.test',    'pelapor123', 'pelapor', 'dosen',     '197807082003122001', '081200000005'],
    ['Fajar Nugroho',      'fajar@campus.test',    'pelapor123', 'pelapor', 'mahasiswa', '12409011050077',     '081200000006'],
];
$stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, user_type, identity_number, phone) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ($users as $u) {
    $u[2] = password_hash($u[2], PASSWORD_DEFAULT);
    $stmt->execute($u);
}
echo "[OK] " . count($users) . " user demo\n";

// 7. Foto contoh (dibuat otomatis dengan GD)
$uploadDir = __DIR__ . '/../uploads/reports/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
foreach (glob($uploadDir . 'sample_*.jpg') as $old) unlink($old);
if (!function_exists('imagecreatetruecolor')) {
    echo "[!] Ekstensi GD tidak aktif, foto contoh memakai gambar standar (assets/img/sample-photo.jpg)\n";
}

function make_sample_photo(string $path, string $label, string $hex): void
{
    // Tanpa ekstensi GD: salin gambar contoh yang sudah disediakan
    if (!function_exists('imagecreatetruecolor')) {
        copy(__DIR__ . '/../assets/img/sample-photo.jpg', $path);
        return;
    }
    $w = 960; $h = 640;
    $img = imagecreatetruecolor($w, $h);
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    // gradasi vertikal
    for ($y = 0; $y < $h; $y++) {
        $t = $y / $h;
        $c = imagecolorallocate($img, (int) ($r * (1 - $t * 0.55)), (int) ($g * (1 - $t * 0.55)), (int) ($b * (1 - $t * 0.55)));
        imageline($img, 0, $y, $w, $y, $c);
    }
    // pola garis diagonal tipis
    $line = imagecolorallocatealpha($img, 255, 255, 255, 115);
    for ($x = -$h; $x < $w; $x += 36) imageline($img, $x, 0, $x + $h, $h, $line);
    // kotak label
    $white = imagecolorallocate($img, 255, 255, 255);
    $box   = imagecolorallocatealpha($img, 15, 23, 42, 60);
    imagefilledrectangle($img, 40, $h - 150, $w - 40, $h - 40, $box);
    $text = strtoupper($label);
    $scale = 3;
    $fw = imagefontwidth(5) * strlen($text); $fh = imagefontheight(5);
    $tmp = imagecreatetruecolor($fw, $fh);
    imagefill($tmp, 0, 0, imagecolorallocate($tmp, 0, 0, 0));
    imagecolortransparent($tmp, imagecolorallocate($tmp, 0, 0, 0));
    imagestring($tmp, 5, 0, 0, $text, imagecolorallocate($tmp, 255, 255, 255));
    imagecopyresized($img, $tmp, 70, $h - 125, 0, 0, $fw * $scale, $fh * $scale, $fw, $fh);
    imagestring($img, 4, 72, $h - 70, 'FOTO CONTOH - CAMPUSCARE', $white);
    imagejpeg($img, $path, 85);
    imagedestroy($img); imagedestroy($tmp);
}

// 8. Laporan contoh
// [pelapor, kategori, gedung, fasilitas, lantai, ruang, judul, deskripsi, prioritas, status, petugas, hari_lalu, label_foto]
$reports = [
    [4, 6, 1, 10, 3, 'A.305', 'Proyektor tidak menyala', 'Proyektor di ruang A.305 tidak mau menyala sejak pagi, lampu indikator berkedip merah. Perkuliahan jadi terganggu.', 'tinggi', 'selesai', 2, 40, 'Proyektor A.305'],
    [5, 5, 2, 9, 2, 'B.204', 'AC lab jaringan bocor dan tidak dingin', 'AC di Lab Jaringan meneteskan air ke meja praktikum dan udaranya tidak dingin sama sekali.', 'tinggi', 'diproses', 2, 6, 'AC Lab Jaringan'],
    [6, 4, 1, 6, 2, 'Koridor A2', 'Wi-Fi lantai 2 sering putus', 'Koneksi Wi-Fi di koridor lantai 2 gedung A putus-nyambung setiap beberapa menit.', 'sedang', 'menunggu', null, 1, 'Access Point A2'],
    [4, 3, 2, 5, 1, 'B.101', 'PC nomor 12 tidak bisa booting', 'Komputer nomor 12 di Lab Komputer Dasar hanya menampilkan layar hitam saat dinyalakan.', 'sedang', 'selesai', 3, 25, 'PC Lab B.101'],
    [5, 1, 1, 2, 3, 'A.305', 'Kursi kelas patah 3 buah', 'Terdapat tiga kursi di ruang A.305 yang kakinya patah dan berbahaya untuk diduduki.', 'rendah', 'selesai', 2, 33, 'Kursi A.305'],
    [6, 7, 3, 12, 1, 'Lobi C', 'Lift gedung C berhenti di antara lantai', 'Lift sempat berhenti di antara lantai 2 dan 3 selama 5 menit sebelum jalan lagi.', 'tinggi', 'diproses', 3, 3, 'Lift Gedung C'],
    [4, 8, 1, 13, 3, 'Toilet A3', 'Keran toilet lantai 3 rusak', 'Keran wastafel di toilet lantai 3 tidak bisa ditutup rapat sehingga air terus mengalir.', 'sedang', 'menunggu', null, 0, 'Toilet A3'],
    [5, 2, 2, 3, 1, 'B.101', 'Stop kontak lab tidak berfungsi', 'Beberapa stop kontak di meja praktikum baris belakang tidak mengalirkan listrik.', 'sedang', 'ditolak', 2, 18, 'Stop Kontak B.101'],
    [6, 6, 3, 11, 5, 'Aula C.501', 'Gambar proyektor aula buram', 'Proyeksi di aula terlihat buram dan warnanya kekuningan.', 'rendah', 'menunggu', null, 2, 'Proyektor Aula'],
    [4, 5, 1, 8, 2, 'A.201', 'AC ruang A.201 berisik', 'AC mengeluarkan suara keras seperti kipas membentur sesuatu.', 'rendah', 'selesai', 3, 52, 'AC A.201'],
    [5, 4, 2, 7, 1, 'Ruang Server B', 'Internet lab mati total', 'Seluruh komputer lab gedung B tidak bisa mengakses internet sejak pukul 10.00.', 'tinggi', 'selesai', 2, 14, 'Router Gedung B'],
    [6, 3, 2, 5, 1, 'B.101', 'Keyboard dan mouse hilang', 'Dua set keyboard dan mouse di meja 20 dan 21 tidak ada.', 'rendah', 'diproses', 3, 9, 'Keyboard B.101'],
    [4, 1, 1, 1, 2, 'A.201', 'Papan tulis sulit dihapus', 'Papan tulis whiteboard sudah kusam dan bekas spidol sulit dihapus.', 'rendah', 'menunggu', null, 4, 'Papan Tulis A.201'],
];

$catColor = array_column($categories, 3);
$insReport  = $pdo->prepare('INSERT INTO reports (user_id, category_id, building_id, facility_id, floor, room, title, description, photo, priority, status, assigned_to, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$updCode    = $pdo->prepare('UPDATE reports SET code = ? WHERE id = ?');
$insLog     = $pdo->prepare('INSERT INTO report_logs (report_id, status, note, changed_by, created_at) VALUES (?,?,?,?,?)');
$insComment = $pdo->prepare('INSERT INTO comments (report_id, user_id, message, created_at) VALUES (?,?,?,?)');
$insRating  = $pdo->prepare('INSERT INTO ratings (report_id, user_id, score, feedback, created_at) VALUES (?,?,?,?,?)');
$insNotif   = $pdo->prepare('INSERT INTO notifications (user_id, report_id, type, message_id, message_en, is_read, created_at) VALUES (?,?,?,?,?,?,?)');

$statusText = [
    'diproses' => ['Diproses', 'In Progress'],
    'selesai'  => ['Selesai', 'Completed'],
    'ditolak'  => ['Ditolak', 'Rejected'],
];

foreach ($reports as $i => $r) {
    [$uid, $cat, $bld, $fac, $floor, $room, $title, $desc, $prio, $status, $officer, $daysAgo, $label] = $r;
    $created = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days 08:15") + $i * 1800);
    $photo = 'sample_' . ($i + 1) . '.jpg';
    make_sample_photo($uploadDir . $photo, $label, $catColor[$cat - 1]);

    $insReport->execute([$uid, $cat, $bld, $fac, $floor, $room, $title, $desc, $photo, $prio, $status, $officer, $created, $created]);
    $id   = (int) $pdo->lastInsertId();
    $code = 'RPT-' . date('Ymd', strtotime($created)) . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    $updCode->execute([$code, $id]);
    $insLog->execute([$id, 'menunggu', 'Laporan dibuat oleh pelapor.', $uid, $created]);

    $t = strtotime($created);
    if ($status !== 'menunggu') {
        $first = $status === 'ditolak' ? 'ditolak' : 'diproses';
        $note  = $first === 'ditolak'
            ? 'Laporan ditolak: stop kontak sengaja dimatikan untuk keamanan, gunakan stop kontak di meja depan.'
            : 'Laporan diterima, teknisi sedang menuju lokasi.';
        $at = date('Y-m-d H:i:s', $t + 3 * 3600);
        $insLog->execute([$id, $first, $note, $officer, $at]);
        $insNotif->execute([$uid, $id, 'status', "Status laporan {$code} berubah menjadi {$statusText[$first][0]}.", "Report {$code} status changed to {$statusText[$first][1]}.", 1, $at]);
        $insComment->execute([$id, $officer, $first === 'ditolak' ? 'Mohon maaf, untuk sementara silakan gunakan stop kontak di meja depan ya.' : 'Terima kasih laporannya, kami cek ke lokasi hari ini.', $at]);
    }
    if ($status === 'selesai') {
        $at = date('Y-m-d H:i:s', $t + 26 * 3600);
        $insLog->execute([$id, 'selesai', 'Perbaikan selesai dilakukan dan sudah dicek ulang.', $officer, $at]);
        $insNotif->execute([$uid, $id, 'status', "Status laporan {$code} berubah menjadi Selesai.", "Report {$code} status changed to Completed.", $i % 2, $at]);
        $insComment->execute([$id, $uid, 'Sudah normal kembali, terima kasih banyak!', date('Y-m-d H:i:s', $t + 28 * 3600)]);
        if ($i !== 3) { // satu laporan selesai sengaja belum dinilai
            $insRating->execute([$id, $uid, [5, 4, 5, 4, 5][$i % 5], 'Penanganan cepat dan petugas ramah.', date('Y-m-d H:i:s', $t + 29 * 3600)]);
        }
    }
}
echo "[OK] " . count($reports) . " laporan contoh + foto, timeline, komentar, rating, notifikasi\n";

echo "\nSelesai! Jalankan aplikasi dengan:\n  php -S localhost:8000\nlalu buka http://localhost:8000\n\n";
echo "Akun demo (lihat README.md):\n";
echo "  admin@campus.test   / admin123\n";
echo "  petugas@campus.test / petugas123\n";
echo "  pelapor@campus.test / pelapor123\n";

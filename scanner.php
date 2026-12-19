<?php
// Hanya untuk dijalankan lewat terminal atau CMD.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("Tidak bisa dibuka lewat browser. Jalankan dari terminal.\n");
}

$file_config = __DIR__ . '/config.php';
if (!file_exists($file_config)) {
    exit("File config.php belum ada.\n");
}

$config = require $file_config;
if (!is_array($config)) {
    exit("Isi config.php tidak sesuai format.\n");
}

$target_raw = $config['target_dir'] ?? '';
$target = $target_raw !== '' ? realpath($target_raw) : false;
if (!$target || !is_dir($target)) {
    exit("Folder target tidak ditemukan: $target_raw\n");
}

// Batasi ke file kode/teks agar pemindaian ringan
$ekstensi_cek = ['php', 'phtml', 'php5', 'html', 'htm', 'js', 'htaccess'];

// Pola dicari urut dari yang paling berisiko
// Format: [level, keterangan, regex]
$daftar_pola = [
    ['KRITIS', 'gabungan eval dan base64_decode (ciri backdoor)', '/\beval\s*\(\s*base64_decode\s*\(/i'],
    ['KRITIS', 'fungsi eksekusi perintah server (shell/system/passthru/proc_open)', '/\b(shell_exec|passthru|system|proc_open)\s*\(/i'],
    ['KRITIS', 'fungsi eksekusi perintah server (exec/popen)', '/\b(exec|popen)\s*\(/i'],
    ['WASPADA', 'kata kunci judi online / slot', '/\b(slot\s*gacor|maxwin|togel|judol|situs\s*slot|rtp\s*live|sbobet|bandar\s*slot|daftar\s*slot)\b/i'],
    ['WASPADA', 'fungsi eval() menjalankan teks sebagai kode PHP', '/\beval\s*\(/i'],
    ['WASPADA', 'fungsi penyamaran kode (base64/gzinflate/rot13)', '/\b(base64_decode|gzinflate|gzuncompress|str_rot13)\s*\(/i'],
    ['PERLU CEK', 'menulis file atau menerima upload, periksa apakah fitur asli', '/\b(file_put_contents|move_uploaded_file)\s*\(|\$_FILES\b/i'],
];

$isi_folder = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS)
);

$jumlah_file = 0;
$temuan = [];
$jml_kritis = 0;
$jml_waspada = 0;
$jml_cek = 0;

foreach ($isi_folder as $f) {
    if (!$f->isFile()) {
        continue;
    }

    $nama = $f->getFilename();
    $ext = strtolower($f->getExtension());

    // Lewati selain ekstensi yang dicek (kecuali .htaccess)
    if ($nama !== '.htaccess' && !in_array($ext, $ekstensi_cek)) {
        continue;
    }

    // Lewati file di atas 2 MB agar tetap ringan
    if ($f->getSize() > 2 * 1024 * 1024) {
        continue;
    }

    $baris_list = @file($f->getPathname(), FILE_IGNORE_NEW_LINES);
    if ($baris_list === false) {
        continue;
    }

    $jumlah_file++;
    $path_rel = str_replace('\\', '/', substr($f->getPathname(), strlen($target) + 1));

    foreach ($baris_list as $idx => $teks_baris) {
        $no_baris = $idx + 1;

        foreach ($daftar_pola as $pola) {
            $level = $pola[0];
            $ket = $pola[1];
            $regex = $pola[2];

            if (preg_match($regex, $teks_baris, $cocok)) {
                $cuplikan = trim($teks_baris);
                if (strlen($cuplikan) > 90) {
                    $cuplikan = substr($cuplikan, 0, 90) . '...';
                }

                $temuan[] = [
                    'level' => $level,
                    'file' => $path_rel,
                    'baris' => $no_baris,
                    'kata' => $cocok[0],
                    'ket' => $ket,
                    'cuplikan' => $cuplikan,
                ];

                if ($level === 'KRITIS') {
                    $jml_kritis++;
                } elseif ($level === 'WASPADA') {
                    $jml_waspada++;
                } else {
                    $jml_cek++;
                }

                break; // Satu baris cukup dilaporkan sekali dengan level tertinggi
            }
        }
    }
}

echo "Hasil scan JagaWeb (" . date('Y-m-d H:i:s') . ")\n";
echo "File diperiksa: $jumlah_file\n";
echo "Temuan: " . count($temuan) . " baris (KRITIS: $jml_kritis, WASPADA: $jml_waspada, PERLU CEK: $jml_cek)\n\n";

if (count($temuan) === 0) {
    echo "Aman, tidak ada kata kunci judi online atau pola mencurigakan.\n";
    exit(0);
}

foreach ($temuan as $t) {
    echo "[{$t['level']}] {$t['file']} baris {$t['baris']}\n";
    echo "  pola: {$t['kata']} - {$t['ket']}\n";
    echo "  cuplikan: {$t['cuplikan']}\n\n";
}

echo "Catatan: file tidak dihapus otomatis. Periksa manual untuk memastikan bukan false positive.\n";

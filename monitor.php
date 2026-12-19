<?php
// Hanya untuk dijalankan lewat terminal atau task scheduler.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("Tidak bisa dibuka lewat browser. Jalankan dari terminal.\n");
}

$file_config = __DIR__ . '/config.php';
$file_baseline = __DIR__ . '/baseline.json';$file_alert = __DIR__ . '/last_alert.json';

// File bawaan server yang sering berubah otomatis
$skip_file = ['error_log'];

if (!file_exists($file_config)) {
    exit("File config.php belum ada.\n");
}

$config = require$file_config;
if (!is_array($config)) {
    exit("Isi config.php tidak sesuai format.\n");
}

$target_raw = $config['target_dir'] ?? '';$target = $target_raw !== '' ? realpath($target_raw) : false;

if (!$target \vert{}\vert{} !is_dir($target)) {
    exit("Folder target tidak ditemukan: $target_raw\n");
}

$nama_web =$config['nama_web'] ?? 'Web';

// Kirim pesan ke bot Telegram dengan cURL
function kirim_telegram($config,$pesan) {
    if (!function_exists('curl_init')) {
        echo "Error: cURL di PHP belum aktif.\n";
        return false;
    }

    $token = trim($config['telegram_token'] ?? '');
    $chat_id = trim((string)($config['telegram_chat_id'] ?? ''));

    if ($token === '' \vert{}\vert{}$chat_id === '' || strpos($token, 'ISI_TOKEN') !== false \vert{}\vert{} strpos($chat_id, 'ISI_CHAT_ID') !== false) {
        echo "Token atau chat_id di config.php belum diisi.\n";
        return false;
    }

    // Batas pesan Telegram 4096 karakter
    if (strlen($pesan) > 3900) {
        $pesan = substr($pesan, 0, 3900) . "\n... (pesan dipotong)";
    }

    $url = "https://api.telegram.org/bot$token/sendMessage";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'chat_id' => $chat_id,
        'text' => $pesan,
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $res = curl_exec($ch);
    $err = curl_error($ch);

    if ($res === false) {
        echo "Gagal terhubung ke Telegram: $err\n";
        return false;
    }

    $data = json_decode($res, true);
    if (!is_array($data) || empty($data['ok'])) {$info = $data['description'] ?? $res;
        echo "Pesan ditolak Telegram: $info\n";
        return false;
    }

    echo "Notifikasi Telegram terkirim.\n";
    return true;
}

// Hitung hash SHA-256 semua file di folder target
function scan_hash($folder,$skip_file) {
    $hasil = [];$isi = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($isi as$f) {
        if (!$f->isFile()) {
            continue;
        }
        if (in_array($f->getFilename(),$skip_file)) {
            continue;
        }

        $path_rel = str_replace('\\', '/', substr($f->getPathname(), strlen($folder) + 1));
        $hash = hash_file('sha256',$f->getPathname());

        if ($hash !== false) {$hasil[$path_rel] =$hash;
        }
    }

    ksort($hasil);
    return $hasil;
}

// Batasi daftar file agar pesan tidak terlalu panjang
function format_list($list,$judul) {
    if (count($list) === 0) {
        return '';
    }

    $maks = 15;
    $teks = "\n$judul (" . count($list) . "):\n";
    $potong = array_slice($list, 0,$maks);

    foreach ($potong as$nama) {
        $teks .= "- $nama\n";
    }

    if (count($list) > $maks) {$sisa = count($list) -$maks;
        $teks .= "- ...dan $sisa file lain\n";
    }

    return $teks

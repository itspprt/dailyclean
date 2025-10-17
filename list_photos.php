<?php
header('Content-Type: application/json');

$date = isset($_GET['date']) ? $_GET['date'] : '';

if (empty($date)) {
    echo json_encode(['status' => 'error', 'message' => 'Tanggal tidak valid.']);
    exit;
}

$date_prefix = str_replace('-', '', $date); // Format tanggal menjadi YYYYMMDD
$target_dir = "uploads/";
$files = [];

if (is_dir($target_dir)) {
    // Ambil semua file dalam folder
    $all_files = scandir($target_dir);

    foreach ($all_files as $file) {
        // Cek apakah itu file dan apakah nama file diawali dengan prefix tanggal yang dicari
        if (is_file($target_dir . $file) && strpos($file, $date_prefix . "_") === 0) {
            $files[] = $file;
        }
    }

    echo json_encode(['status' => 'success', 'date' => $date, 'files' => $files]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Folder uploads tidak ditemukan. Harap buat folder "uploads/".']);
}
?>
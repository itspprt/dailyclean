<?php
$target_dir = "uploads/";
$uploadOk = 1;
$errorMessage = "";

// 1. Cek apakah form di-submit dan file dipilih
if (!isset($_POST["submit"]) || empty($_FILES["fileToUpload"]["name"])) {
    $errorMessage = "Form tidak lengkap atau file tidak dipilih.";
    $uploadOk = 0;
}

// Ambil tanggal dan buat prefix nama file
$tanggal = isset($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
$date_part = str_replace('-', '', $tanggal);
$fileType = strtolower(pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_EXTENSION));

// Buat nama file baru: TANGGAL_WAKTU_NAMAASLI.ext
// time() memastikan nama file unik
$original_filename = pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_BASENAME);
// Bersihkan nama file asli agar aman, lalu gabungkan
$safe_filename = preg_replace('/[^A-Za-z0-9\-\.]/', '_', $original_filename); 
$new_filename = $date_part . "_" . time() . "_" . $safe_filename;
$target_file = $target_dir . $new_filename;


// 2. Cek apakah file adalah gambar asli
$check = @getimagesize($_FILES["fileToUpload"]["tmp_name"]);
if($check === false) {
    $errorMessage = "File yang diunggah bukan file gambar.";
    $uploadOk = 0;
}

// 3. Cek apakah folder 'uploads' ada
if (!is_dir($target_dir)) {
    // Coba buat folder jika belum ada
    if (!mkdir($target_dir, 0777, true)) {
        $errorMessage = "Folder unggahan tidak ditemukan dan gagal dibuat. Periksa izin server.";
        $uploadOk = 0;
    }
}

// 4. Cek ukuran file (Maksimal 2MB)
if ($_FILES["fileToUpload"]["size"] > 2000000000000) {
    $errorMessage = "Ukuran file terlalu besar. Maksimal 200MB.";
    $uploadOk = 0;
}

// 5. Batasi jenis file
if($fileType != "jpg" && $fileType != "png" && $fileType != "jpeg" && $fileType != "gif" ) {
    $errorMessage = "Hanya format JPG, JPEG, PNG, dan GIF yang diperbolehkan.";
    $uploadOk = 0;
}

// Proses Upload
if ($uploadOk == 0) {
    // Jika ada error, redirect ke index dengan pesan error
    header("Location: index.html?status=error&message=" . urlencode($errorMessage));
    exit();
} else {
    // Coba pindahkan file
    if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
        // Sukses, redirect ke index dengan status sukses
        header("Location: index.html?status=success");
        exit();
    } else {
        // Gagal memindahkan file (seringkali masalah izin folder)
        $errorMessage = "Gagal memindahkan file. Pastikan folder 'uploads/' memiliki izin tulis (777/775).";
        header("Location: index.html?status=error&message=" . urlencode($errorMessage));
        exit();
    }
}
?>
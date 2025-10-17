<?php
// =========================================================================
// BAGIAN PHP: LOGIKA SERVER (UPLOAD & DAFTAR FILE)
// =========================================================================

$target_dir = "uploads/";
$uploadMessage = null; // Untuk menyimpan pesan sukses/gagal upload

// --- 1. LOGIKA UPLOAD FOTO ---
if (isset($_POST['submit_upload'])) {
    
    // Fungsi bantuan untuk membuat pesan status
    function setUploadMessage($status, $msg) {
        return ['status' => $status, 'message' => $msg];
    }
    
    // Pengecekan dasar file dan form
    if (empty($_FILES["fileToUpload"]["name"])) {
        $uploadMessage = setUploadMessage('error', "File tidak dipilih.");
    } else {
        $tanggal = isset($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $date_part = str_replace('-', '', $tanggal);
        $fileType = strtolower(pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_EXTENSION));

        // Buat nama file aman dan unik
        $original_filename = pathinfo($_FILES["fileToUpload"]["name"], PATHINFO_BASENAME);
        $safe_filename = preg_replace('/[^A-Za-z0-9\-\.]/', '_', $original_filename); 
        $new_filename = $date_part . "_" . time() . "_" . $safe_filename;
        $target_file = $target_dir . $new_filename;

        // Cek Folder Eksistensi dan Izin
        if (!is_dir($target_dir)) {
            if (!@mkdir($target_dir, 0775, true)) {
                $uploadMessage = setUploadMessage('error', "Folder unggahan tidak ditemukan dan gagal dibuat. Cek izin server (harus 775/777).");
            }
        }
        
        // Pengecekan server-side sebelum move
        if ($_FILES["fileToUpload"]["error"] !== UPLOAD_ERR_OK) {
            $uploadMessage = setUploadMessage('error', "Upload Gagal (Server Error Code: " . $_FILES["fileToUpload"]["error"] . "). Mungkin file terlalu besar. Cek php.ini.");
        } elseif (!@getimagesize($_FILES["fileToUpload"]["tmp_name"])) {
            $uploadMessage = setUploadMessage('error', "File yang diunggah bukan file gambar.");
        } elseif ($_FILES["fileToUpload"]["size"] > 104857600) { // 100MB
            $uploadMessage = setUploadMessage('error', "Ukuran file terlalu besar. Maksimal 100MB.");
        } elseif ($fileType != "jpg" && $fileType != "png" && $fileType != "jpeg" && $fileType != "gif" ) {
            $uploadMessage = setUploadMessage('error', "Hanya format JPG, JPEG, PNG, dan GIF yang diperbolehkan.");
        } else {
            // Pindahkan file
            if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
                $uploadMessage = setUploadMessage('success', "✅ Foto berhasil diunggah!");
            } else {
                $uploadMessage = setUploadMessage('error', "Gagal memindahkan file. Periksa izin folder 'uploads/'.");
            }
        }
    }
}

// --- 2. LOGIKA DAFTAR FOTO (DIPANGGIL OLEH AJAX) ---
if (isset($_GET['action']) && $_GET['action'] == 'list') {
    $date = isset($_GET['date']) ? $_GET['date'] : '';
    $date_prefix = str_replace('-', '', $date); 
    $files = [];

    if (is_dir($target_dir)) {
        $all_files = @scandir($target_dir); // Gunakan @ untuk meredam error jika folder kosong/gagal baca

        if ($all_files !== false) {
            foreach ($all_files as $file) {
                if (is_file($target_dir . $file) && strpos($file, $date_prefix . "_") === 0) {
                    $files[] = $file;
                }
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'date' => $date, 'files' => $files]);
    exit; // Hentikan eksekusi setelah mengirim JSON
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Photo </title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS yang elegan dan rapi (sama seperti sebelumnya) */
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --background-light: #f8f9fa;
            --text-dark: #343a40;
            --border-light: #dee2e6;
            --success-color: #28a745;
            --error-color: #dc3545;
        }
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background-color: var(--background-light); color: var(--text-dark); }
        .container { max-width: 900px; margin: 40px auto; padding: 20px; background-color: white; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08); border-radius: 12px; }
        h1 { text-align: center; color: var(--primary-color); margin-bottom: 30px; font-weight: 700; border-bottom: 3px solid var(--primary-color); padding-bottom: 10px; }
        .section { margin-bottom: 30px; padding: 25px; border: 1px solid var(--border-light); border-radius: 8px; background: #fff; }
        h2 { font-size: 1.5rem; color: var(--secondary-color); margin-top: 0; font-weight: 600; }
        label { display: block; margin-bottom: 8px; font-weight: 500; }
        input[type="date"], input[type="file"] { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid var(--border-light); border-radius: 6px; box-sizing: border-box; }
        input[type="submit"], button { background-color: var(--primary-color); color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 1rem; font-weight: 600; transition: background-color 0.3s ease; }
        input[type="submit"]:hover, button:hover { background-color: #0056b3; transform: translateY(-1px); }
        .form-row { display: flex; gap: 20px; align-items: flex-end; }
        .form-row > div { flex-grow: 1; }
        hr { border: 0; height: 1px; background-image: linear-gradient(to right, rgba(0, 0, 0, 0), rgba(0, 123, 255, 0.5), rgba(0, 0, 0, 0)); margin: 40px 0; }
        .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; margin-top: 15px; }
        .photo-grid img { width: 100%; height: 180px; object-fit: cover; border: 3px solid white; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); border-radius: 8px; cursor: zoom-in; transition: transform 0.2s ease; }
        
        /* Notifikasi Status */
        .status-message { padding: 10px 15px; border-radius: 4px; margin-top: 15px; font-weight: 600; }
        .status-success { background-color: #d4edda; color: var(--success-color); border: 1px solid #c3e6cb; }
        .status-error { background-color: #f8d7da; color: var(--error-color); border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sistem Daily Cleaning Photo Report 📸</h1>

        <div class="section">
            <h2>Upload Dokumentasi Harian</h2>
            <form action="daily_tracker.php" method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div>
                        <label for="tanggal">Tanggal Aktivitas:</label>
                        <input type="date" id="tanggal" name="tanggal" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div>
                        <label for="fileToUpload">Pilih Foto (Maks 100MB):</label>
                        <input type="file" name="fileToUpload" id="fileToUpload" accept="image/*" required>
                    </div>
                    <input type="submit" value="Upload & Simpan" name="submit_upload" style="flex-shrink: 0; height: 44px; margin-bottom: 15px;">
                </div>
            </form>
            
            <?php if ($uploadMessage): ?>
                <div class="status-message status-<?php echo $uploadMessage['status']; ?>">
                    <?php echo $uploadMessage['message']; ?>
                </div>
                <?php $uploadMessage = null; ?>
            <?php endif; ?>
        </div>
        
        <hr>

        <div class="section">
            <h2>Lihat Foto Dokumentasi</h2>
            <div class="form-row" style="align-items: center;">
                <div>
                    <label for="viewDate">Pilih Tanggal Dokumentasi:</label>
                    <input type="date" id="viewDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button onclick="loadPhotos()" style="flex-shrink: 0; height: 44px; margin-bottom: 15px;">
                    📅 Tampilkan Foto
                </button>
            </div>
            
            <div class="photo-grid" id="photo-viewer">
                <p style="grid-column: 1 / -1;">Memuat foto hari ini...</p>
            </div>
        </div>
    </div>

    <script>
        // Variabel PHP tidak perlu lagi di sini karena semua ada di file yang sama, 
        // namun kita tetap memanggil PHP melalui URL untuk mendapatkan daftar file (AJAX)
        
        function loadPhotos() {
            const date = document.getElementById('viewDate').value;
            const viewer = document.getElementById('photo-viewer');
            viewer.innerHTML = '<p style="grid-column: 1 / -1; color: var(--secondary-color);">Memuat foto...</p>';

            // Panggil file ini sendiri, tetapi dengan parameter 'action=list'
            fetch(`daily_tracker.php?action=list&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    viewer.innerHTML = '';
                    if (data.status === 'success') {
                        if (data.files.length > 0) {
                            data.files.forEach(file => {
                                const img = document.createElement('img');
                                img.src = `uploads/${file}`;
                                img.alt = `Foto: ${file}`;
                                img.onclick = () => window.open(img.src, '_blank');
                                viewer.appendChild(img);
                            });
                        } else {
                            viewer.innerHTML = '<p style="grid-column: 1 / -1;">Tidak ada foto yang diupload pada tanggal ini.</p>';
                        }
                    } else {
                        viewer.innerHTML = `<p style="grid-column: 1 / -1; color: var(--error-color);">Error: ${data.message}</p>`;
                    }
                })
                .catch(error => {
                    viewer.innerHTML = `<p style="grid-column: 1 / -1; color: var(--error-color);">Gagal memuat data: ${error.message}</p>`;
                });
        }

        // Jalankan saat halaman dimuat
        document.addEventListener('DOMContentLoaded', loadPhotos);

        // Tambahkan event listener untuk pemilih tanggal agar memuat foto secara otomatis
        document.getElementById('viewDate').addEventListener('change', loadPhotos);
    </script>
</body>
</html>
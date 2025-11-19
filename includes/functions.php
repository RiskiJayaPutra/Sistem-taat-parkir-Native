<?php
// Helper Functions

// Sanitize input
function clean($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Format tanggal Indonesia
function formatTanggal($date) {
    if (!$date) return '-';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $timestamp = strtotime($date);
    return date('d', $timestamp) . ' ' . $bulan[date('n', $timestamp)] . ' ' . date('Y H:i', $timestamp);
}

// Check if user is banned
function isBanned($mahasiswa_id, $conn) {
    $query = "SELECT is_banned_permanently, ban_expires_at FROM status_parkir WHERE mahasiswa_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $mahasiswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        if ($row['is_banned_permanently'] == 1) {
            return ['banned' => true, 'info' => 'Permanen'];
        }
        
        if ($row['ban_expires_at'] && strtotime($row['ban_expires_at']) > time()) {
            return ['banned' => true, 'info' => formatTanggal($row['ban_expires_at'])];
        }
    }
    
    return ['banned' => false, 'info' => null];
}

// Get violation count for mahasiswa in last month
function getViolationCount($mahasiswa_id, $conn) {
    $query = "SELECT COUNT(*) as total FROM laporan_pelanggaran lp
              INNER JOIN kendaraan k ON lp.plat_nomor_terlapor = k.plat_nomor
              WHERE k.mahasiswa_id = ? 
              AND lp.status = 'Valid' 
              AND lp.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $mahasiswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total'];
}

// Apply sanction to mahasiswa
function applySanction($mahasiswa_id, $conn) {
    $violationCount = getViolationCount($mahasiswa_id, $conn);
    
    // Buat atau update status parkir
    $checkQuery = "SELECT id FROM status_parkir WHERE mahasiswa_id = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("i", $mahasiswa_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Buat status baru
        $insertQuery = "INSERT INTO status_parkir (mahasiswa_id) VALUES (?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("i", $mahasiswa_id);
        $stmt->execute();
    }
    
    // Terapkan sanksi
    if ($violationCount == 0) {
        // Pelanggaran pertama: ban 3 hari
        $banDate = date('Y-m-d H:i:s', strtotime('+3 days'));
        $updateQuery = "UPDATE status_parkir SET ban_expires_at = ?, is_banned_permanently = 0 WHERE mahasiswa_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("si", $banDate, $mahasiswa_id);
        $stmt->execute();
        return 'Pelanggaran ke-1: Akun diblokir selama 3 hari.';
    } elseif ($violationCount == 1) {
        // Pelanggaran kedua: ban 5 hari
        $banDate = date('Y-m-d H:i:s', strtotime('+5 days'));
        $updateQuery = "UPDATE status_parkir SET ban_expires_at = ?, is_banned_permanently = 0 WHERE mahasiswa_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("si", $banDate, $mahasiswa_id);
        $stmt->execute();
        return 'Pelanggaran ke-2: Akun diblokir selama 5 hari.';
    } else {
        // Pelanggaran ketiga atau lebih: ban permanen
        $updateQuery = "UPDATE status_parkir SET is_banned_permanently = 1, ban_expires_at = NULL WHERE mahasiswa_id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("i", $mahasiswa_id);
        $stmt->execute();
        return 'Pelanggaran ke-3: Akun diblokir permanen. Hubungi dekanat.';
    }
}

// Upload file
function uploadFile($file, $folder) {
    $targetDir = __DIR__ . "/../uploads/" . $folder . "/";
    $fileName = uniqid() . '_' . basename($file["name"]);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    
    // Check file type
    $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan'];
    }
    
    // Check file size (max 2MB)
    if ($file["size"] > 2097152) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 2MB)'];
    }
    
    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return ['success' => true, 'filename' => $folder . '/' . $fileName];
    } else {
        return ['success' => false, 'message' => 'Gagal upload file'];
    }
}

// Delete file
function deleteFile($filename) {
    $filePath = __DIR__ . "/../uploads/" . $filename;
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}

// JSON response
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
?>

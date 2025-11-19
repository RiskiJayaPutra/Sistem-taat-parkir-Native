<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Mahasiswa');

$conn = getDBConnection();
$error = '';
$success = '';

// Check if mahasiswa is banned
$query = "SELECT m.id FROM mahasiswa m WHERE m.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$mahasiswa = $result->fetch_assoc();

if ($mahasiswa) {
    $banStatus = isBanned($mahasiswa['id'], $conn);
    if ($banStatus['banned']) {
        redirect('mahasiswa/dashboard.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = strtoupper(clean($_POST['plat_nomor'] ?? ''));
    $deskripsi = clean($_POST['deskripsi'] ?? '');
    
    if (empty($plat_nomor)) {
        $error = 'Plat nomor harus diisi';
    } elseif (empty($deskripsi)) {
        $error = 'Deskripsi pelanggaran harus diisi';
    } elseif (!isset($_FILES['foto']) || empty($_FILES['foto']['name'][0])) {
        $error = 'Minimal 1 foto bukti harus diupload';
    } else {
        // Check if plat nomor exists
        $checkQuery = "SELECT id FROM kendaraan WHERE plat_nomor = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $plat_nomor);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $error = 'Plat nomor tidak terdaftar di sistem';
        } else {
            // Upload multiple photos
            $uploadedFiles = [];
            $uploadErrors = [];
            
            foreach ($_FILES['foto']['name'] as $key => $name) {
                if ($_FILES['foto']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileData = [
                        'name' => $_FILES['foto']['name'][$key],
                        'type' => $_FILES['foto']['type'][$key],
                        'tmp_name' => $_FILES['foto']['tmp_name'][$key],
                        'error' => $_FILES['foto']['error'][$key],
                        'size' => $_FILES['foto']['size'][$key]
                    ];
                    
                    $uploadResult = uploadFile($fileData, 'laporan');
                    
                    if ($uploadResult['success']) {
                        $uploadedFiles[] = $uploadResult['filename'];
                    } else {
                        $uploadErrors[] = $uploadResult['message'];
                    }
                }
            }
            
            if (!empty($uploadedFiles)) {
                // Save filenames as JSON
                $fotosJson = json_encode($uploadedFiles);
                
                // Insert laporan
                $insertQuery = "INSERT INTO laporan_pelanggaran (pelapor_id, plat_nomor_terlapor, deskripsi, url_foto_bukti, status) 
                               VALUES (?, ?, ?, ?, 'Pending')";
                $stmt = $conn->prepare($insertQuery);
                $stmt->bind_param("isss", $_SESSION['user_id'], $plat_nomor, $deskripsi, $fotosJson);
                $stmt->execute();
                
                redirect('mahasiswa/dashboard.php?success=reported');
            } else {
                $error = 'Gagal upload foto: ' . implode(', ', $uploadErrors);
            }
        }
    }
}

$pageTitle = 'Buat Laporan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-file-alt"></i> Buat Laporan Pelanggaran
    </h1>
    <p class="text-blue-100">Laporkan pelanggaran parkir yang Anda temukan</p>
</div>

<?php if ($error): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-8">
    <form method="POST" action="" enctype="multipart/form-data">
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="plat_nomor">
                <i class="fas fa-car"></i> Plat Nomor Pelanggar (1 Motor) *
            </label>
            <input type="text" id="plat_nomor" name="plat_nomor" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent uppercase" 
                   placeholder="Contoh: B 1234 ABC" required>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="deskripsi">
                <i class="fas fa-align-left"></i> Deskripsi Pelanggaran *
            </label>
            <textarea id="deskripsi" name="deskripsi" rows="4"
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   placeholder="Jelaskan jenis pelanggaran yang terjadi..." required></textarea>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="foto">
                <i class="fas fa-camera"></i> Foto Bukti Pelanggaran (1-5 Foto) *
            </label>
            <input type="file" id="foto" name="foto[]" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   accept="image/jpeg,image/jpg,image/png" required multiple
                   onchange="previewMultipleImages(this, 'preview')">
            <small class="text-gray-500"><i class="fas fa-info-circle"></i> Format: JPG, JPEG, PNG (Max 2MB per foto, maksimal 5 foto)</small>
        </div>
        
        <div id="preview" class="mb-6 grid grid-cols-2 md:grid-cols-3 gap-4"></div>
        
        <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded-lg mb-6">
            <strong class="flex items-center gap-2 mb-2">
                <i class="fas fa-lightbulb"></i> Petunjuk:
            </strong>
            <ul class="ml-6 space-y-1">
                <li>Pastikan plat nomor terlihat jelas di foto</li>
                <li>Foto menunjukkan jenis pelanggaran dengan jelas</li>
                <li>Laporan akan divalidasi oleh satpam</li>
                <li>Laporan palsu dapat dikenakan sanksi</li>
            </ul>
        </div>
        
        <div class="flex gap-4">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-paper-plane"></i> Kirim Laporan
            </button>
            <a href="<?php echo url('mahasiswa/dashboard.php'); ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-times"></i> Batal
            </a>
        </div>
    </form>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

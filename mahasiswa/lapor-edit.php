<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Mahasiswa');

$conn = getDBConnection();
$error = '';
$laporan = null;

// Get laporan ID
if (!isset($_GET['id'])) {
    redirect('mahasiswa/dashboard.php');
}

$laporanId = (int)$_GET['id'];

// Get laporan data - only if it belongs to current user and is Pending
$query = "SELECT * FROM laporan_pelanggaran WHERE id = ? AND pelapor_id = ? AND status = 'Pending'";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $laporanId, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('mahasiswa/dashboard.php');
}

$laporan = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = strtoupper(clean($_POST['plat_nomor'] ?? ''));
    $deskripsi = clean($_POST['deskripsi'] ?? '');
    
    if (empty($plat_nomor)) {
        $error = 'Plat nomor harus diisi';
    } elseif (empty($deskripsi)) {
        $error = 'Deskripsi pelanggaran harus diisi';
    } else {
        // Check if plat nomor exists
        $checkQuery = "SELECT id FROM kendaraan WHERE plat_nomor = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $plat_nomor);
        $stmt->execute();
        $checkResult = $stmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            $error = 'Plat nomor tidak terdaftar di sistem';
        } else {
            $fotosJson = $laporan['url_foto_bukti']; // Keep existing photos
            
            // Handle new photos if uploaded
            if (isset($_FILES['foto']) && !empty($_FILES['foto']['name'][0])) {
                // Delete old photos
                $oldPhotos = json_decode($laporan['url_foto_bukti'], true);
                if (is_array($oldPhotos)) {
                    foreach ($oldPhotos as $oldPhoto) {
                        deleteFile($oldPhoto);
                    }
                }
                
                // Upload new photos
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
                    $fotosJson = json_encode($uploadedFiles);
                }
            }
            
            // Update laporan
            $updateQuery = "UPDATE laporan_pelanggaran SET plat_nomor_terlapor = ?, deskripsi = ?, url_foto_bukti = ? WHERE id = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param("sssi", $plat_nomor, $deskripsi, $fotosJson, $laporanId);
            $stmt->execute();
            
            redirect('mahasiswa/dashboard.php?success=updated');
        }
    }
}

$pageTitle = 'Edit Laporan';
require_once __DIR__ . '/../includes/header.php';

// Decode photos
$photos = json_decode($laporan['url_foto_bukti'], true);
if (!is_array($photos)) {
    $photos = [$laporan['url_foto_bukti']]; // Legacy single photo
}
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-edit"></i> Edit Laporan Pelanggaran
    </h1>
    <p class="text-blue-100">Update data laporan yang masih dalam status Pending</p>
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
                   placeholder="Contoh: B 1234 ABC" required
                   value="<?php echo htmlspecialchars($laporan['plat_nomor_terlapor']); ?>">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="deskripsi">
                <i class="fas fa-align-left"></i> Deskripsi Pelanggaran *
            </label>
            <textarea id="deskripsi" name="deskripsi" rows="4"
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   placeholder="Jelaskan jenis pelanggaran yang terjadi..." required><?php echo htmlspecialchars($laporan['deskripsi']); ?></textarea>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2">
                <i class="fas fa-images"></i> Foto Saat Ini
            </label>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-4">
                <?php foreach ($photos as $index => $photo): ?>
                    <div class="relative">
                        <img src="<?php echo url('uploads/' . htmlspecialchars($photo)); ?>" 
                             alt="Foto <?php echo $index + 1; ?>" 
                             class="w-full h-40 object-cover rounded-lg shadow-md cursor-pointer"
                             onclick="window.open(this.src, '_blank')">
                        <span class="absolute top-2 right-2 bg-blue-600 text-white px-2 py-1 rounded text-sm"><?php echo $index + 1; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="foto">
                <i class="fas fa-camera"></i> Upload Foto Baru (Opsional, 1-5 Foto)
            </label>
            <input type="file" id="foto" name="foto[]" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   accept="image/jpeg,image/jpg,image/png" multiple
                   onchange="previewMultipleImages(this, 'preview')">
            <small class="text-gray-500"><i class="fas fa-info-circle"></i> Kosongkan jika tidak ingin mengubah foto. Format: JPG, JPEG, PNG (Max 2MB per foto)</small>
        </div>
        
        <div id="preview" class="mb-6 grid grid-cols-2 md:grid-cols-3 gap-4"></div>
        
        <div class="flex gap-4">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-save"></i> Update Laporan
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

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();
$isEdit = isset($_GET['id']);
$mahasiswa = null;
$error = '';
$success = '';

// Get prodi list
$prodiList = [];
$prodiQuery = "SELECT p.*, j.nama_jurusan FROM prodi p INNER JOIN jurusan j ON p.jurusan_id = j.id WHERE j.id = 1 ORDER BY p.nama_prodi";
$prodiResult = $conn->query($prodiQuery);
while ($row = $prodiResult->fetch_assoc()) {
    $prodiList[] = $row;
}

// If edit mode, get mahasiswa data
if ($isEdit) {
    $id = (int)$_GET['id'];
    $query = "SELECT m.*, k.plat_nomor FROM mahasiswa m
              LEFT JOIN kendaraan k ON m.id = k.mahasiswa_id
              WHERE m.id = ?
              LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $mahasiswa = $result->fetch_assoc();
    } else {
        redirect('admin/mahasiswa.php');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = clean($_POST['nama'] ?? '');
    $npm = clean($_POST['npm'] ?? '');
    $prodi_id = (int)($_POST['prodi_id'] ?? 0);
    $angkatan = clean($_POST['angkatan'] ?? '');
    $plat_nomor = clean($_POST['plat_nomor'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($nama) || empty($npm) || empty($prodi_id) || empty($angkatan) || empty($plat_nomor)) {
        $error = 'Semua field harus diisi';
    } else {
        if ($isEdit) {
            // Update mode
            $updateQuery = "UPDATE mahasiswa SET nama = ?, npm = ?, prodi_id = ?, angkatan = ? WHERE id = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param("ssisi", $nama, $npm, $prodi_id, $angkatan, $id);
            $stmt->execute();
            
            // Update password if provided
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $updateUserQuery = "UPDATE users SET username = ?, password = ? WHERE id = ?";
                $stmt = $conn->prepare($updateUserQuery);
                $stmt->bind_param("ssi", $npm, $hashedPassword, $mahasiswa['user_id']);
                $stmt->execute();
            } else {
                $updateUserQuery = "UPDATE users SET username = ? WHERE id = ?";
                $stmt = $conn->prepare($updateUserQuery);
                $stmt->bind_param("si", $npm, $mahasiswa['user_id']);
                $stmt->execute();
            }
            
            // Update plat nomor kendaraan (atau insert jika belum ada)
            $plat_nomor = strtoupper($plat_nomor);
            $checkKendaraanQuery = "SELECT id FROM kendaraan WHERE mahasiswa_id = ?";
            $stmt = $conn->prepare($checkKendaraanQuery);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $kendaraanResult = $stmt->get_result();
            
            if ($kendaraanResult->num_rows > 0) {
                // Update existing kendaraan
                $updateKendaraanQuery = "UPDATE kendaraan SET plat_nomor = ? WHERE mahasiswa_id = ?";
                $stmt = $conn->prepare($updateKendaraanQuery);
                $stmt->bind_param("si", $plat_nomor, $id);
                $stmt->execute();
            } else {
                // Insert new kendaraan
                $insertKendaraanQuery = "INSERT INTO kendaraan (mahasiswa_id, plat_nomor) VALUES (?, ?)";
                $stmt = $conn->prepare($insertKendaraanQuery);
                $stmt->bind_param("is", $id, $plat_nomor);
                $stmt->execute();
            }
            
            redirect('admin/mahasiswa.php?success=updated');
        } else {
            // Insert mode
            if (empty($password)) {
                $error = 'Password harus diisi untuk mahasiswa baru';
            } else {
                // Create user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertUserQuery = "INSERT INTO users (username, nama, password, role) VALUES (?, ?, ?, 'Mahasiswa')";
                $stmt = $conn->prepare($insertUserQuery);
                $stmt->bind_param("sss", $npm, $nama, $hashedPassword);
                $stmt->execute();
                $userId = $conn->insert_id;
                
                // Create mahasiswa
                $insertMahasiswaQuery = "INSERT INTO mahasiswa (user_id, prodi_id, npm, nama, angkatan) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insertMahasiswaQuery);
                $stmt->bind_param("iisss", $userId, $prodi_id, $npm, $nama, $angkatan);
                $stmt->execute();
                $mahasiswaId = $conn->insert_id;
                
                // Create status parkir
                $insertStatusQuery = "INSERT INTO status_parkir (mahasiswa_id) VALUES (?)";
                $stmt = $conn->prepare($insertStatusQuery);
                $stmt->bind_param("i", $mahasiswaId);
                $stmt->execute();
                
                // Create kendaraan
                $plat_nomor = strtoupper($plat_nomor);
                $insertKendaraanQuery = "INSERT INTO kendaraan (mahasiswa_id, plat_nomor) VALUES (?, ?)";
                $stmt = $conn->prepare($insertKendaraanQuery);
                $stmt->bind_param("is", $mahasiswaId, $plat_nomor);
                $stmt->execute();
                
                redirect('admin/mahasiswa.php?success=added');
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas <?php echo $isEdit ? 'fa-edit' : 'fa-plus'; ?>"></i>
        <?php echo $isEdit ? 'Edit' : 'Tambah'; ?> Mahasiswa
    </h1>
    <p class="text-blue-100"><?php echo $isEdit ? 'Update' : 'Tambahkan'; ?> data mahasiswa dan kendaraan</p>
</div>

<?php if ($error): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-8">
    <form method="POST" action="">
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="nama">
                <i class="fas fa-user"></i> Nama Lengkap *
            </label>
            <input type="text" id="nama" name="nama" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($mahasiswa['nama'] ?? ''); ?>">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="npm">
                <i class="fas fa-id-card"></i> NPM *
            </label>
            <input type="text" id="npm" name="npm" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($mahasiswa['npm'] ?? ''); ?>">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="prodi_id">
                <i class="fas fa-graduation-cap"></i> Program Studi *
            </label>
            <select id="prodi_id" name="prodi_id" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                    required>
                <option value="">Pilih Prodi</option>
                <?php 
                $currentJurusan = '';
                foreach ($prodiList as $prodi): 
                    if ($currentJurusan !== $prodi['nama_jurusan']) {
                        if ($currentJurusan !== '') echo '</optgroup>';
                        echo '<optgroup label="' . htmlspecialchars($prodi['nama_jurusan']) . '">';
                        $currentJurusan = $prodi['nama_jurusan'];
                    }
                    $selected = ($mahasiswa && $mahasiswa['prodi_id'] == $prodi['id']) ? 'selected' : '';
                ?>
                    <option value="<?php echo $prodi['id']; ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($prodi['nama_prodi']); ?>
                    </option>
                <?php endforeach; ?>
                </optgroup>
            </select>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="angkatan">
                <i class="fas fa-calendar"></i> Angkatan *
            </label>
            <input type="text" id="angkatan" name="angkatan" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($mahasiswa['angkatan'] ?? ''); ?>"
                   placeholder="Contoh: 2021" maxlength="4">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="plat_nomor">
                <i class="fas fa-car"></i> Plat Nomor Kendaraan *
            </label>
            <input type="text" id="plat_nomor" name="plat_nomor" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($mahasiswa['plat_nomor'] ?? ''); ?>"
                   placeholder="Contoh: B 1234 ABC">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="password">
                <i class="fas fa-lock"></i> Password <?php echo $isEdit ? '(Kosongkan jika tidak ingin ubah)' : '*'; ?>
            </label>
            <input type="password" id="password" name="password" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   <?php echo !$isEdit ? 'required' : ''; ?>>
        </div>
        
        <div class="flex gap-4">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update' : 'Simpan'; ?> Mahasiswa
            </button>
            <a href="<?php echo url('admin/mahasiswa.php'); ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-times"></i> Batal
            </a>
        </div>
    </form>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

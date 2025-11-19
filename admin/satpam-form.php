<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();
$isEdit = isset($_GET['id']);
$satpam = null;
$error = '';

// If edit mode, get satpam data
if ($isEdit) {
    $id = (int)$_GET['id'];
    $query = "SELECT * FROM users WHERE id = ? AND role = 'Satpam'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $satpam = $result->fetch_assoc();
    } else {
        redirect('admin/satpam.php');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $nama = clean($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($nama)) {
        $error = 'Username dan nama harus diisi';
    } elseif (!$isEdit && empty($password)) {
        $error = 'Password harus diisi untuk satpam baru';
    } else {
        // Check username exists (exclude current user if editing)
        $checkQuery = $isEdit 
            ? "SELECT id FROM users WHERE username = ? AND id != ?"
            : "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($checkQuery);
        if ($isEdit) {
            $stmt->bind_param("si", $username, $id);
        } else {
            $stmt->bind_param("s", $username);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username sudah digunakan';
        } else {
            if ($isEdit) {
                // Update mode
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $updateQuery = "UPDATE users SET username = ?, nama = ?, password = ? WHERE id = ?";
                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("sssi", $username, $nama, $hashedPassword, $id);
                } else {
                    $updateQuery = "UPDATE users SET username = ?, nama = ? WHERE id = ?";
                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("ssi", $username, $nama, $id);
                }
                $stmt->execute();
                redirect('admin/satpam.php?success=updated');
            } else {
                // Insert mode
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertQuery = "INSERT INTO users (username, nama, password, role) VALUES (?, ?, ?, 'Satpam')";
                $stmt = $conn->prepare($insertQuery);
                $stmt->bind_param("sss", $username, $nama, $hashedPassword);
                $stmt->execute();
                redirect('admin/satpam.php?success=added');
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Satpam' : 'Tambah Satpam';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas <?php echo $isEdit ? 'fa-edit' : 'fa-plus'; ?>"></i>
        <?php echo $isEdit ? 'Edit' : 'Tambah'; ?> Satpam
    </h1>
    <p class="text-blue-100"><?php echo $isEdit ? 'Update' : 'Tambahkan'; ?> data petugas keamanan parkir</p>
</div>

<?php if ($error): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-8">
    <form method="POST" action="">
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="username">
                <i class="fas fa-user"></i> Username *
            </label>
            <input type="text" id="username" name="username" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($satpam['username'] ?? ''); ?>">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2" for="nama">
                <i class="fas fa-id-badge"></i> Nama Lengkap *
            </label>
            <input type="text" id="nama" name="nama" 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                   required value="<?php echo htmlspecialchars($satpam['nama'] ?? ''); ?>">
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
                <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update' : 'Simpan'; ?> Satpam
            </button>
            <a href="<?php echo url('admin/satpam.php'); ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
                <i class="fas fa-times"></i> Batal
            </a>
        </div>
    </form>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

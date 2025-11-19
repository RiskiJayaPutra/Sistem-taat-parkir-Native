<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();
$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $deleteQuery = "DELETE FROM users WHERE id = ? AND role = 'Satpam'";
    $stmt = $conn->prepare($deleteQuery);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    redirect('admin/satpam.php?success=deleted');
}

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $nama = clean($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($nama) || empty($password)) {
        $error = 'Semua field harus diisi';
    } else {
        // Check if username exists
        $checkQuery = "SELECT id FROM users WHERE username = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username sudah digunakan';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertQuery = "INSERT INTO users (username, nama, password, role) VALUES (?, ?, ?, 'Satpam')";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("sss", $username, $nama, $hashedPassword);
            $stmt->execute();
            
            $success = 'Satpam berhasil ditambahkan';
        }
    }
}

// Get all satpam
$query = "SELECT * FROM users WHERE role = 'Satpam' ORDER BY created_at DESC";
$result = $conn->query($query);

$pageTitle = 'Kelola Satpam';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-shield-alt"></i> Kelola Satpam
    </h1>
    <p class="text-blue-100">Manajemen akun petugas keamanan parkir</p>
</div>

<?php if ($error): ?>
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <i class="fas fa-check-circle"></i> Satpam berhasil dihapus
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-8 mb-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Satpam Baru
    </h2>
    
    <form method="POST" action="">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2" for="username">
                    <i class="fas fa-user"></i> Username *
                </label>
                <input type="text" id="username" name="username" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                       required>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2" for="nama">
                    <i class="fas fa-id-badge"></i> Nama Lengkap *
                </label>
                <input type="text" id="nama" name="nama" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                       required>
            </div>
            
            <div class="mb-6">
                <label class="block text-gray-700 font-semibold mb-2" for="password">
                    <i class="fas fa-lock"></i> Password *
                </label>
                <input type="password" id="password" name="password" 
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                       required>
            </div>
        </div>
        
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-8 py-3 rounded-lg shadow-lg transition">
            <i class="fas fa-save"></i> Tambah Satpam
        </button>
    </form>
</div>

<div class="bg-white rounded-xl shadow-lg p-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-list"></i> Daftar Satpam
    </h2>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-6 py-3 text-left">Username</th>
                    <th class="px-6 py-3 text-left">Nama</th>
                    <th class="px-6 py-3 text-left">Tanggal Dibuat</th>
                    <th class="px-6 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['username']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td class="px-6 py-4"><?php echo formatTanggal($row['created_at']); ?></td>
                        <td class="px-6 py-4 text-center space-x-2">
                            <a href="<?php echo url('admin/satpam-form.php?id=' . $row['id']); ?>" 
                               class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="?delete=<?php echo $row['id']; ?>" 
                               class="inline-block bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded transition" 
                               onclick="return confirm('Yakin ingin menghapus satpam <?php echo htmlspecialchars($row['nama']); ?>?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-2"></i>
                            <p>Belum ada data satpam</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

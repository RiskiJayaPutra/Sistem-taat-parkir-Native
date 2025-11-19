<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get mahasiswa data
    $query = "SELECT * FROM mahasiswa WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $mahasiswa = $result->fetch_assoc();
        
        // Delete files
        if ($mahasiswa['foto_ktm']) deleteFile($mahasiswa['foto_ktm']);
        
        // Delete kendaraan files
        $kendaraanQuery = "SELECT foto_stnk FROM kendaraan WHERE mahasiswa_id = ?";
        $stmt = $conn->prepare($kendaraanQuery);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $kendaraanResult = $stmt->get_result();
        while ($k = $kendaraanResult->fetch_assoc()) {
            if ($k['foto_stnk']) deleteFile($k['foto_stnk']);
        }
        
        // Delete mahasiswa (cascade will delete related records)
        $deleteQuery = "DELETE FROM mahasiswa WHERE id = ?";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        // Delete user
        $deleteUserQuery = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($deleteUserQuery);
        $stmt->bind_param("i", $mahasiswa['user_id']);
        $stmt->execute();
        
        redirect('admin/mahasiswa.php?success=deleted');
    }
}

// Get all mahasiswa
$query = "SELECT m.*, p.nama_prodi, u.username 
          FROM mahasiswa m
          INNER JOIN prodi p ON m.prodi_id = p.id
          INNER JOIN users u ON m.user_id = u.id
          ORDER BY m.created_at DESC";
$result = $conn->query($query);

$pageTitle = 'Kelola Mahasiswa';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-user-graduate"></i> Kelola Mahasiswa
    </h1>
    <a href="<?php echo url('admin/mahasiswa-form.php'); ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-lg shadow-lg transition">
        <i class="fas fa-plus"></i> Tambah Mahasiswa
    </a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <?php
        if ($_GET['success'] === 'added') echo 'Mahasiswa berhasil ditambahkan';
        elseif ($_GET['success'] === 'updated') echo 'Mahasiswa berhasil diupdate';
        elseif ($_GET['success'] === 'deleted') echo 'Mahasiswa berhasil dihapus';
        ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-6">
    <div class="mb-4">
        <input type="text" id="searchInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Cari mahasiswa (NPM, nama)...">
    </div>
    
    <div class="overflow-x-auto">
        <table id="mahasiswaTable" class="w-full">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-6 py-3 text-left">NPM</th>
                    <th class="px-6 py-3 text-left">Nama</th>
                    <th class="px-6 py-3 text-left">Prodi</th>
                    <th class="px-6 py-3 text-left">Angkatan</th>
                    <th class="px-6 py-3 text-left">Username</th>
                    <th class="px-6 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['npm']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama_prodi']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['angkatan']); ?></td>
                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['username']); ?></td>
                    <td class="px-6 py-4 text-center space-x-2">
                        <a href="<?php echo url('admin/mahasiswa-form.php?id=' . $row['id']); ?>" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="?delete=<?php echo $row['id']; ?>" class="inline-block bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded transition" 
                           onclick="return confirm('Yakin ingin menghapus mahasiswa ini?')">
                            <i class="fas fa-trash"></i> Hapus
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    searchTable('searchInput', 'mahasiswaTable');
</script>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

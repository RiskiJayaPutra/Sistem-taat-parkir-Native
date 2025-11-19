<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();

// Handle Unban
if (isset($_GET['unban'])) {
    $mahasiswaId = (int)$_GET['unban'];
    $updateQuery = "UPDATE status_parkir SET is_banned_permanently = 0, ban_expires_at = NULL WHERE mahasiswa_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $mahasiswaId);
    $stmt->execute();
    
    redirect('admin/banned.php?success=unbanned');
}

// Get banned users
$query = "SELECT m.*, p.nama_prodi, sp.is_banned_permanently, sp.ban_expires_at
          FROM mahasiswa m
          INNER JOIN status_parkir sp ON m.id = sp.mahasiswa_id
          INNER JOIN prodi p ON m.prodi_id = p.id
          WHERE sp.is_banned_permanently = 1 OR sp.ban_expires_at > NOW()
          ORDER BY sp.ban_expires_at DESC";
$result = $conn->query($query);

$pageTitle = 'User Terblokir';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-ban"></i> User Terblokir
    </h1>
    <p class="text-blue-100">Daftar mahasiswa yang di-ban dari sistem parkir</p>
</div>

<?php if (isset($_GET['success']) && $_GET['success'] === 'unbanned'): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <i class="fas fa-check-circle"></i> User berhasil di-unban
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg p-6">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="px-6 py-3 text-left">NPM</th>
                    <th class="px-6 py-3 text-left">Nama</th>
                    <th class="px-6 py-3 text-left">Prodi</th>
                    <th class="px-6 py-3 text-center">Status Ban</th>
                    <th class="px-6 py-3 text-left">Keterangan</th>
                    <th class="px-6 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['npm']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama_prodi']); ?></td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($row['is_banned_permanently']): ?>
                                <span class="inline-block bg-red-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                    <i class="fas fa-times-circle"></i> Permanen
                                </span>
                            <?php else: ?>
                                <span class="inline-block bg-yellow-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                    <i class="fas fa-clock"></i> Sementara
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php 
                            if ($row['is_banned_permanently']) {
                                echo '<i class="fas fa-infinity"></i> Ban Permanen';
                            } else {
                                echo '<i class="fas fa-calendar-alt"></i> Hingga: ' . formatTanggal($row['ban_expires_at']);
                            }
                            ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <a href="?unban=<?php echo $row['id']; ?>" 
                               class="inline-block bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded transition"
                               onclick="return confirm('Yakin ingin meng-unban <?php echo htmlspecialchars($row['nama']); ?>?')">
                                <i class="fas fa-check"></i> Unban
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-2"></i>
                            <p>Tidak ada user yang terblokir</p>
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

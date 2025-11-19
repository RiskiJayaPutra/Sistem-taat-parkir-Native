<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Mahasiswa');

$conn = getDBConnection();

// Get mahasiswa data
$query = "SELECT m.*, p.nama_prodi FROM mahasiswa m
          INNER JOIN prodi p ON m.prodi_id = p.id
          WHERE m.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$mahasiswa = $result->fetch_assoc();

if (!$mahasiswa) {
    die('Data mahasiswa tidak ditemukan');
}

// Get ban status
$banStatus = isBanned($mahasiswa['id'], $conn);

// Get violation count this month
$violationCount = getViolationCount($mahasiswa['id'], $conn);

// Get my reports
$myReportsQuery = "SELECT * FROM laporan_pelanggaran WHERE pelapor_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($myReportsQuery);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$myReports = $stmt->get_result();

// Get my violations
$myViolationsQuery = "SELECT lp.*, u.nama as validator_nama 
                      FROM laporan_pelanggaran lp
                      INNER JOIN kendaraan k ON lp.plat_nomor_terlapor = k.plat_nomor
                      LEFT JOIN users u ON lp.validator_id = u.id
                      WHERE k.mahasiswa_id = ? AND lp.status = 'Valid'
                      ORDER BY lp.created_at DESC";
$stmt = $conn->prepare($myViolationsQuery);
$stmt->bind_param("i", $mahasiswa['id']);
$stmt->execute();
$myViolations = $stmt->get_result();

// Get top violators
$topViolatorsQuery = "SELECT m.nama, COUNT(lp.id) as total
                      FROM laporan_pelanggaran lp
                      INNER JOIN kendaraan k ON lp.plat_nomor_terlapor = k.plat_nomor
                      INNER JOIN mahasiswa m ON k.mahasiswa_id = m.id
                      WHERE lp.status = 'Valid'
                      AND lp.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
                      GROUP BY m.id
                      ORDER BY total DESC
                      LIMIT 10";
$topViolators = $conn->query($topViolatorsQuery);

// Handle cancel report
if (isset($_GET['cancel'])) {
    $reportId = (int)$_GET['cancel'];
    
    // Check if report belongs to user and is pending
    $checkQuery = "SELECT * FROM laporan_pelanggaran WHERE id = ? AND pelapor_id = ? AND status = 'Pending'";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("ii", $reportId, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $report = $result->fetch_assoc();
        
        // Delete photo
        deleteFile($report['url_foto_bukti']);
        
        // Delete report
        $deleteQuery = "DELETE FROM laporan_pelanggaran WHERE id = ?";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bind_param("i", $reportId);
        $stmt->execute();
        

        redirect('mahasiswa/dashboard.php?success=cancelled');
    }
}

$pageTitle = 'Dashboard Mahasiswa';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r <?php echo $banStatus['banned'] ? 'from-red-600 to-red-800' : 'from-blue-600 to-blue-800'; ?> text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-user-graduate"></i> Selamat Datang, <?php echo htmlspecialchars($mahasiswa['nama']); ?>!
    </h1>
    <p class="text-blue-100"><?php echo htmlspecialchars($mahasiswa['npm']); ?> - <?php echo htmlspecialchars($mahasiswa['nama_prodi']); ?></p>
    <?php if (!$banStatus['banned']): ?>
        <a href="<?php echo url('mahasiswa/lapor.php'); ?>" class="inline-block bg-white text-blue-600 font-semibold px-6 py-3 rounded-lg shadow-lg hover:bg-gray-100 transition mt-4">
            <i class="fas fa-file-alt"></i> Buat Laporan Baru
        </a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <i class="fas fa-check-circle"></i>
        <?php if ($_GET['success'] === 'reported') echo ' Laporan berhasil dikirim dan menunggu validasi satpam';
        elseif ($_GET['success'] === 'cancelled') echo ' Laporan berhasil dibatalkan'; ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 <?php echo $banStatus['banned'] ? 'border-red-500' : 'border-green-500'; ?> hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Status Parkir</p>
                <p class="text-2xl font-bold mt-2" style="color: <?php echo $banStatus['banned'] ? '#ef4444' : '#10b981'; ?>;">
                    <?php echo $banStatus['banned'] ? 'TERBLOKIR' : 'AKTIF'; ?>
                </p>
                <?php if ($banStatus['banned']): ?>
                    <small class="text-red-500">
                        <?php echo $banStatus['info'] === 'Permanen' ? 'Ban Permanen' : 'Hingga: ' . $banStatus['info']; ?>
                    </small>
                <?php endif; ?>
            </div>
            <div class="text-5xl <?php echo $banStatus['banned'] ? 'text-red-500' : 'text-green-500'; ?>">
                <i class="fas fa-<?php echo $banStatus['banned'] ? 'ban' : 'check-circle'; ?>"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Pelanggaran Bulan Ini</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $violationCount; ?></p>
            </div>
            <div class="text-5xl text-yellow-500"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Laporan Saya</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $myReports->num_rows; ?></p>
            </div>
            <div class="text-5xl text-blue-500"><i class="fas fa-file-alt"></i></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-lg p-8 mb-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-trophy text-yellow-500"></i> Wall of Shame - Top 10 Pelanggar Bulan Ini
    </h2>
    
    <?php if ($topViolators->num_rows > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-blue-600 text-white">
                    <tr>
                        <th class="px-6 py-3 text-center" style="width: 80px;">Rank</th>
                        <th class="px-6 py-3 text-left">Nama</th>
                        <th class="px-6 py-3 text-center" style="width: 120px;">Pelanggaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php 
                    $rank = 1;
                    while ($row = $topViolators->fetch_assoc()): 
                    ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-center text-2xl font-bold">
                            <?php
                            if ($rank === 1) echo '<i class="fas fa-medal text-yellow-400"></i>';
                            elseif ($rank === 2) echo '<i class="fas fa-medal text-gray-400"></i>';
                            elseif ($rank === 3) echo '<i class="fas fa-medal text-orange-600"></i>';
                            else echo $rank;
                            ?>
                        </td>
                        <td class="px-6 py-4"><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td class="px-6 py-4 text-center font-bold text-red-600">
                            <?php echo $row['total']; ?>x
                        </td>
                    </tr>
                    <?php 
                    $rank++;
                    endwhile; 
                    ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-center text-gray-500 py-8">
            <i class="fas fa-inbox text-4xl mb-2"></i><br>
            Belum ada data pelanggaran bulan ini
        </p>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-lg p-8 mb-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-clipboard-list"></i> Laporan Saya
    </h2>
    
    <?php if ($myReports->num_rows > 0): ?>
        <div class="space-y-4">
            <?php while ($row = $myReports->fetch_assoc()): ?>
                <div class="border-2 border-gray-200 rounded-lg p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="mb-2">
                                <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold
                                    <?php echo $row['status'] === 'Valid' ? 'bg-green-500 text-white' : 
                                        ($row['status'] === 'Ditolak' ? 'bg-red-500 text-white' : 'bg-yellow-500 text-white'); ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                                <span class="text-gray-500 ml-3">
                                    <i class="fas fa-calendar"></i> <?php echo formatTanggal($row['created_at']); ?>
                                </span>
                            </div>
                            <div><strong><i class="fas fa-car"></i> Plat:</strong> <?php echo htmlspecialchars($row['plat_nomor_terlapor']); ?></div>
                            <?php if (!empty($row['deskripsi'])): ?>
                                <div class="mt-2 text-sm text-gray-600">
                                    <strong><i class="fas fa-align-left"></i> Deskripsi:</strong> 
                                    <?php echo htmlspecialchars(substr($row['deskripsi'], 0, 100)) . (strlen($row['deskripsi']) > 100 ? '...' : ''); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($row['status'] === 'Pending'): ?>
                            <div class="flex gap-2">
                                <a href="<?php echo url('mahasiswa/lapor-edit.php?id=' . $row['id']); ?>" 
                                   class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded transition">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?cancel=<?php echo $row['id']; ?>" 
                                   class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded transition"
                                   onclick="return confirm('Yakin ingin membatalkan laporan ini?')">
                                    <i class="fas fa-times"></i> Batalkan
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-center text-gray-500 py-8">
            <i class="fas fa-inbox text-4xl mb-2"></i><br>
            Belum ada laporan
        </p>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-lg p-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-exclamation-triangle text-yellow-500"></i> Riwayat Pelanggaran Saya
    </h2>
    
    <?php if ($myViolations->num_rows > 0): ?>
        <div class="space-y-4">
            <?php while ($row = $myViolations->fetch_assoc()): ?>
                <div class="border-2 border-red-200 bg-red-50 rounded-lg p-4">
                    <div><strong><i class="fas fa-car"></i> Plat:</strong> <?php echo htmlspecialchars($row['plat_nomor_terlapor']); ?></div>
                    <div><strong><i class="fas fa-calendar"></i> Tanggal:</strong> <?php echo formatTanggal($row['created_at']); ?></div>
                    <div><strong><i class="fas fa-user-shield"></i> Validator:</strong> <?php echo htmlspecialchars($row['validator_nama']); ?></div>
                    <div class="mt-3">
                        <img src="<?php echo url('uploads/' . htmlspecialchars($row['url_foto_bukti'])); ?>" 
                             alt="Bukti" 
                             class="max-w-xs rounded-lg shadow-md cursor-pointer hover:shadow-xl transition"
                             onclick="window.open(this.src, '_blank')">
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p class="text-center text-gray-500 py-8">
            <i class="fas fa-smile text-4xl mb-2 text-green-500"></i><br>
            Tidak ada pelanggaran
        </p>
    <?php endif; ?>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

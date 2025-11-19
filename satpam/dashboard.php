<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Satpam');

$conn = getDBConnection();

// Get stats
$totalPending = $conn->query("SELECT COUNT(*) as total FROM laporan_pelanggaran WHERE status = 'Pending'")->fetch_assoc()['total'];
$totalValid = $conn->query("SELECT COUNT(*) as total FROM laporan_pelanggaran WHERE status = 'Valid'")->fetch_assoc()['total'];
$totalDitolak = $conn->query("SELECT COUNT(*) as total FROM laporan_pelanggaran WHERE status = 'Ditolak'")->fetch_assoc()['total'];

// Handle Validasi
if (isset($_POST['validasi'])) {
    $laporanId = (int)$_POST['laporan_id'];
    
    // Get laporan
    $query = "SELECT lp.*, k.mahasiswa_id FROM laporan_pelanggaran lp
              INNER JOIN kendaraan k ON lp.plat_nomor_terlapor = k.plat_nomor
              WHERE lp.id = ? AND lp.status = 'Pending'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $laporanId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $laporan = $result->fetch_assoc();
        
        // Apply sanction
        $sanksi = applySanction($laporan['mahasiswa_id'], $conn);
        
        // Update laporan status
        $updateQuery = "UPDATE laporan_pelanggaran SET status = 'Valid', validator_id = ?, waktu_validasi = NOW() WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ii", $_SESSION['user_id'], $laporanId);
        $stmt->execute();
        
        redirect('satpam/dashboard.php?success=validated');
    }
}

// Handle Tolak
if (isset($_POST['tolak'])) {
    $laporanId = (int)$_POST['laporan_id'];
    
    $updateQuery = "UPDATE laporan_pelanggaran SET status = 'Ditolak', validator_id = ?, waktu_validasi = NOW() WHERE id = ? AND status = 'Pending'";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("ii", $_SESSION['user_id'], $laporanId);
    $stmt->execute();
    
    redirect('satpam/dashboard.php?success=rejected');
}

// Get pending reports
$query = "SELECT lp.*, u.username as pelapor_username, u.nama as pelapor_nama
          FROM laporan_pelanggaran lp
          INNER JOIN users u ON lp.pelapor_id = u.id
          WHERE lp.status = 'Pending'
          ORDER BY lp.created_at DESC";
$result = $conn->query($query);

$pageTitle = 'Dashboard Satpam';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-shield-alt"></i> Dashboard Satpam
    </h1>
    <p class="text-blue-100">Kelola laporan pelanggaran parkir yang masuk</p>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
        <i class="fas fa-check-circle"></i>
        <?php
        if ($_GET['success'] === 'validated') echo ' Laporan berhasil divalidasi dan sanksi telah diterapkan';
        elseif ($_GET['success'] === 'rejected') echo ' Laporan berhasil ditolak';
        ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Pending</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalPending; ?></p>
            </div>
            <div class="text-5xl text-yellow-500"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Divalidasi</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalValid; ?></p>
            </div>
            <div class="text-5xl text-green-500"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Ditolak</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalDitolak; ?></p>
            </div>
            <div class="text-5xl text-red-500"><i class="fas fa-times-circle"></i></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-lg p-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-clipboard-list"></i> Laporan Menunggu Validasi
    </h2>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="space-y-6">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="border-2 border-gray-200 rounded-xl p-6 hover:border-blue-300 transition">
                    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                        <div class="lg:col-span-3">
                            <div class="mb-4">
                                <span class="inline-block bg-yellow-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                                <span class="text-gray-500 ml-3">
                                    <i class="fas fa-calendar"></i> <?php echo formatTanggal($row['created_at']); ?>
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <strong class="text-gray-700"><i class="fas fa-car"></i> Plat Nomor Terlapor:</strong>
                                <span class="text-2xl text-red-600 font-bold ml-2">
                                    <?php echo htmlspecialchars($row['plat_nomor_terlapor']); ?>
                                </span>
                            </div>
                            
                            <div class="mb-4">
                                <strong class="text-gray-700"><i class="fas fa-user"></i> Pelapor:</strong>
                                <span class="ml-2"><?php echo htmlspecialchars($row['pelapor_nama'] ?? $row['pelapor_username']); ?></span>
                            </div>
                            
                            <?php if (!empty($row['deskripsi'])): ?>
                                <div class="mb-4 bg-gray-50 p-4 rounded-lg">
                                    <strong class="text-gray-700 block mb-2"><i class="fas fa-align-left"></i> Deskripsi Pelanggaran:</strong>
                                    <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($row['deskripsi'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div>
                                <strong class="text-gray-700 block mb-2"><i class="fas fa-camera"></i> Foto Bukti:</strong>
                                <?php
                                // Handle JSON array of photos
                                $fotos = json_decode($row['url_foto_bukti'], true);
                                if (is_array($fotos)):
                                ?>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <?php foreach ($fotos as $index => $foto): ?>
                                            <div class="relative">
                                                <img src="<?php echo url('uploads/' . htmlspecialchars($foto)); ?>" 
                                                     alt="Bukti <?php echo $index + 1; ?>" 
                                                     class="w-full h-48 object-cover rounded-lg shadow-md cursor-pointer hover:shadow-xl transition"
                                                     onclick="window.open(this.src, '_blank')">
                                                <span class="absolute top-2 right-2 bg-blue-600 text-white px-2 py-1 rounded text-sm">
                                                    <?php echo $index + 1; ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Fallback for single photo (old format) -->
                                    <img src="<?php echo url('uploads/' . htmlspecialchars($row['url_foto_bukti'])); ?>" 
                                         alt="Bukti" 
                                         class="max-w-xs rounded-lg shadow-md cursor-pointer hover:shadow-xl transition"
                                         onclick="window.open(this.src, '_blank')">
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="flex flex-col gap-3 justify-start">
                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin memvalidasi laporan ini?')">
                                <input type="hidden" name="laporan_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="validasi" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold px-6 py-3 rounded-lg shadow-lg transition">
                                    <i class="fas fa-check"></i> Validasi
                                </button>
                            </form>
                            
                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin menolak laporan ini?')">
                                <input type="hidden" name="laporan_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="tolak" class="w-full bg-red-500 hover:bg-red-600 text-white font-semibold px-6 py-3 rounded-lg shadow-lg transition">
                                    <i class="fas fa-times"></i> Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center text-gray-500 py-12">
            <i class="fas fa-inbox text-6xl mb-4"></i>
            <p class="text-lg">Tidak ada laporan yang menunggu validasi</p>
        </div>
    <?php endif; ?>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>

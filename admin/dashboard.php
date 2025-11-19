<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('Admin');

$conn = getDBConnection();

// Get stats
$totalMahasiswa = $conn->query("SELECT COUNT(*) as total FROM mahasiswa")->fetch_assoc()['total'];
$totalSatpam = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'Satpam'")->fetch_assoc()['total'];
$totalBanned = $conn->query("SELECT COUNT(*) as total FROM status_parkir WHERE is_banned_permanently = 1 OR ban_expires_at > NOW()")->fetch_assoc()['total'];

// Get pelanggaran per prodi
$pelanggaranProdi = [];
$query = "SELECT p.nama_prodi, COUNT(lp.id) as total
          FROM laporan_pelanggaran lp
          INNER JOIN kendaraan k ON lp.plat_nomor_terlapor = k.plat_nomor
          INNER JOIN mahasiswa m ON k.mahasiswa_id = m.id
          INNER JOIN prodi p ON m.prodi_id = p.id
          WHERE lp.status = 'Valid'
          GROUP BY p.id
          ORDER BY total DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $pelanggaranProdi[] = $row;
}

closeDBConnection($conn);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-xl shadow-lg p-8 mb-8">
    <h1 class="text-4xl font-bold mb-2 flex items-center gap-3">
        <i class="fas fa-user-tie"></i> Admin Dashboard
    </h1>
    <p class="text-blue-100">Kelola sistem parkir dan data mahasiswa</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">User Terblokir</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalBanned; ?></p>
            </div>
            <div class="text-5xl text-red-500"><i class="fas fa-ban"></i></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Mahasiswa</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalMahasiswa; ?></p>
            </div>
            <div class="text-5xl text-blue-500"><i class="fas fa-user-graduate"></i></div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500 hover:shadow-xl transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Satpam</p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalSatpam; ?></p>
            </div>
            <div class="text-5xl text-green-500"><i class="fas fa-shield-alt"></i></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-lg p-6 mb-8">
    <div class="border-b pb-4 mb-6">
        <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fas fa-chart-pie text-blue-600"></i> Pelanggaran per Program Studi
        </h2>
    </div>
    
    <?php if (count($pelanggaranProdi) > 0): ?>
        <canvas id="chartProdi" class="max-h-96"></canvas>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>
            const ctx = document.getElementById('chartProdi');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($pelanggaranProdi, 'nama_prodi')); ?>,
                    datasets: [{
                        label: 'Total Pelanggaran',
                        data: <?php echo json_encode(array_column($pelanggaranProdi, 'total')); ?>,
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(239, 68, 68, 0.8)',
                            'rgba(139, 92, 246, 0.8)',
                            'rgba(236, 72, 153, 0.8)'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        </script>
    <?php else: ?>
        <p class="text-center text-gray-500 py-8">
            Belum ada data pelanggaran
        </p>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <a href="<?php echo url('admin/mahasiswa.php'); ?>" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-2xl hover:-translate-y-1 transition transform duration-300 no-underline">
        <div class="text-center">
            <div class="text-6xl mb-4 text-blue-600"><i class="fas fa-user-graduate"></i></div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Kelola Mahasiswa</h3>
            <p class="text-gray-600">Tambah, edit, hapus data mahasiswa</p>
        </div>
    </a>
    
    <a href="<?php echo url('admin/satpam.php'); ?>" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-2xl hover:-translate-y-1 transition transform duration-300 no-underline">
        <div class="text-center">
            <div class="text-6xl mb-4 text-green-600"><i class="fas fa-shield-alt"></i></div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Kelola Satpam</h3>
            <p class="text-gray-600">Tambah, edit, hapus akun satpam</p>
        </div>
    </a>
    
    <a href="<?php echo url('admin/banned.php'); ?>" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-2xl hover:-translate-y-1 transition transform duration-300 no-underline">
        <div class="text-center">
            <div class="text-6xl mb-4 text-red-600"><i class="fas fa-ban"></i></div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">User Terblokir</h3>
            <p class="text-gray-600">Lihat dan unban user yang diblokir</p>
        </div>
    </a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

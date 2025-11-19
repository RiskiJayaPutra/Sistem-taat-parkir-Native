<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $npm = clean($_POST['npm'] ?? '');
    
    if (empty($npm)) {
        $error = 'NPM harus diisi';
    } else {
        $conn = getDBConnection();
        
        // Cari mahasiswa berdasarkan NPM
        $query = "SELECT m.*, sp.is_banned_permanently, sp.ban_expires_at 
                  FROM mahasiswa m
                  LEFT JOIN status_parkir sp ON m.id = sp.mahasiswa_id
                  WHERE m.npm = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $npm);
        $stmt->execute();
        $queryResult = $stmt->get_result();
        
        if ($queryResult->num_rows > 0) {
            $mahasiswa = $queryResult->fetch_assoc();
            $banStatus = isBanned($mahasiswa['id'], $conn);
            
            $result = [
                'found' => true,
                'nama' => $mahasiswa['nama'],
                'npm' => $mahasiswa['npm'],
                'is_banned' => $banStatus['banned'],
                'ban_info' => $banStatus['info'],
                'status' => $banStatus['banned'] ? 'DIBLOKIR' : 'BOLEH MASUK'
            ];
        } else {
            $result = [
                'found' => false
            ];
        }
        
        closeDBConnection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerbang Parkir - Cek Status</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="min-h-screen bg-gradient-to-br from-purple-600 to-blue-600 flex items-center justify-center p-8">
        <div class="bg-white p-12 rounded-2xl shadow-2xl w-full max-w-2xl">
            <h1 class="text-4xl font-bold text-center mb-4 text-gray-800 flex items-center justify-center gap-3">
                <i class="fas fa-road-barrier"></i> Gerbang Parkir
            </h1>
            <p class="text-center text-gray-600 mb-8 text-lg">
                Masukkan NPM untuk cek status parkir
            </p>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-3 text-lg" for="npm">
                        <i class="fas fa-id-card"></i> NPM Mahasiswa
                    </label>
                    <input type="text" id="npm" name="npm" 
                           class="w-full px-6 py-4 text-2xl text-center border-2 border-gray-300 rounded-lg focus:ring-4 focus:ring-blue-500 focus:border-transparent" 
                           placeholder="Contoh: 2021010001" required autofocus>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xl px-8 py-4 rounded-lg shadow-lg transition">
                    <i class="fas fa-search"></i> Cek Status
                </button>
            </form>
            
            <?php if ($result): ?>
                <?php if ($result['found']): ?>
                    <div class="mt-8 p-8 rounded-xl text-center shadow-lg <?php echo $result['is_banned'] ? 'bg-red-100 border-4 border-red-500' : 'bg-green-100 border-4 border-green-500'; ?>">
                        <div class="text-7xl mb-4">
                            <?php echo $result['is_banned'] ? '<i class="fas fa-ban text-red-600"></i>' : '<i class="fas fa-check-circle text-green-600"></i>'; ?>
                        </div>
                        <div class="text-4xl font-bold mb-3 <?php echo $result['is_banned'] ? 'text-red-800' : 'text-green-800'; ?>">
                            <?php echo $result['status']; ?>
                        </div>
                        <div class="text-2xl font-semibold mb-2 text-gray-800">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($result['nama']); ?>
                        </div>
                        <div class="text-lg text-gray-600">
                            <i class="fas fa-id-badge"></i> NPM: <?php echo htmlspecialchars($result['npm']); ?>
                        </div>
                        <?php if ($result['is_banned']): ?>
                            <div class="mt-4 text-lg font-semibold text-red-700">
                                <i class="fas fa-info-circle"></i>
                                <?php echo $result['ban_info'] === 'Permanen' ? ' Ban Permanen - Hubungi Dekanat' : ' Ban hingga: ' . $result['ban_info']; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="mt-8 p-8 rounded-xl text-center bg-yellow-100 border-4 border-yellow-500 shadow-lg">
                        <div class="text-7xl mb-4">
                            <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                        </div>
                        <div class="text-3xl font-bold text-yellow-800">NPM TIDAK TERDAFTAR</div>
                        <div class="text-lg mt-4 text-yellow-700">
                            <i class="fas fa-phone"></i> Silakan hubungi admin untuk registrasi
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div class="mt-8 text-center">
                <a href="<?php echo url(''); ?>" class="text-blue-600 hover:text-blue-800 font-semibold text-lg">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</body>
</html>

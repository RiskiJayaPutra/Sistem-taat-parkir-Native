<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'Admin') {
        redirect('admin/dashboard.php');
    } elseif ($role === 'Satpam') {
        redirect('satpam/dashboard.php');
    } else {
        redirect('mahasiswa/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        $conn = getDBConnection();
        $query = "SELECT * FROM users WHERE username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] === 'Admin') {
                    redirect('admin/dashboard.php');
                } elseif ($user['role'] === 'Satpam') {
                    redirect('satpam/dashboard.php');
                } else {
                    redirect('mahasiswa/dashboard.php');
                }
            } else {
                $error = 'Username atau password salah';
            }
        } else {
            $error = 'Username atau password salah';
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
    <title>Login - Sistem Parkir</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl p-8 w-full max-w-md border-t-4 border-blue-600">
        <div class="text-center mb-8">
            <div class="inline-block bg-blue-600 text-white p-4 rounded-xl mb-4">
                <i class="fas fa-parking text-5xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Selamat Datang</h1>
            <p class="text-gray-600">Sistem Taat Parkir Kampus</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-xl"></i>
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-5">
            <div>
                <label for="username" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-user text-blue-600 mr-1"></i> Username
                </label>
                <input type="text" id="username" name="username" required autofocus
                       placeholder="Masukkan username Anda"
                       class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-blue-600 focus:ring-2 focus:ring-blue-200 transition outline-none">
            </div>
            
            <div>
                <label for="password" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-lock text-blue-600 mr-1"></i> Password
                </label>
                <input type="password" id="password" name="password" required
                       placeholder="Masukkan password Anda"
                       class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-blue-600 focus:ring-2 focus:ring-blue-200 transition outline-none">
            </div>
            
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition shadow-lg hover:shadow-xl">
                <i class="fas fa-sign-in-alt mr-2"></i> Login Sekarang
            </button>
        </form>
        
        <div class="mt-8 pt-6 border-t border-gray-200">
            <div class="text-center space-y-3">
                <a href="<?php echo url(''); ?>" class="block text-blue-600 hover:text-blue-700 font-semibold transition">
                    <i class="fas fa-arrow-left mr-2"></i>Kembali ke Beranda
                </a>
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-100">
                    <p class="text-sm text-blue-800 font-semibold mb-2">
                        <i class="fas fa-info-circle mr-1"></i> Akun Demo:
                    </p>
                    <div class="space-y-1 text-sm text-gray-700">
                        <p><strong>Admin:</strong> admin / admin123 atau sititi / 123456</p>
                        <p><strong>Satpam:</strong> satpam1 / satpam123</p>
                        <p><strong>Mahasiswa:</strong> 2315061065 / (NIM)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

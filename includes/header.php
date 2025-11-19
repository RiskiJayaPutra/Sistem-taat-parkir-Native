<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Sistem Parkir'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#1e40af',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">
    <?php if (isLoggedIn()): 
        $user = getCurrentUser();
    ?>
    <nav class="bg-blue-600 shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between py-4">
                <a href="<?php echo url(''); ?>" class="text-white text-2xl font-bold hover:text-blue-200 transition flex items-center gap-2">
                    <i class="fas fa-car"></i> Sistem Parkir
                </a>
                <ul class="flex items-center space-x-6">
                    <li><span class="text-white font-medium"><?php echo htmlspecialchars($user['nama']); ?> (<?php echo $user['role']; ?>)</span></li>
                    
                    <?php if ($user['role'] === 'Admin'): ?>
                        <li><a href="<?php echo url('admin/dashboard.php'); ?>" class="text-white hover:text-blue-200 transition">Dashboard</a></li>
                        <li><a href="<?php echo url('admin/mahasiswa.php'); ?>" class="text-white hover:text-blue-200 transition">Mahasiswa</a></li>
                        <li><a href="<?php echo url('admin/satpam.php'); ?>" class="text-white hover:text-blue-200 transition">Satpam</a></li>
                        <li><a href="<?php echo url('admin/banned.php'); ?>" class="text-white hover:text-blue-200 transition">User Banned</a></li>
                    <?php elseif ($user['role'] === 'Satpam'): ?>
                        <li><a href="<?php echo url('satpam/dashboard.php'); ?>" class="text-white hover:text-blue-200 transition">Dashboard</a></li>
                    <?php elseif ($user['role'] === 'Mahasiswa'): ?>
                        <li><a href="<?php echo url('mahasiswa/dashboard.php'); ?>" class="text-white hover:text-blue-200 transition">Dashboard</a></li>
                        <li><a href="<?php echo url('mahasiswa/lapor.php'); ?>" class="text-white hover:text-blue-200 transition">Buat Laporan</a></li>
                    <?php endif; ?>
                    
                    <li><a href="<?php echo url('logout.php'); ?>" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded transition">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>
    
    <main class="py-8 min-h-screen">
        <div class="container mx-auto px-4">

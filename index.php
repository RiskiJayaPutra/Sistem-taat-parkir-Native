<?php require_once __DIR__ . '/config/path.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Taat Parkir Kampus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="bg-white">
    <!-- Hero Section -->
    <div class="bg-blue-600 text-white py-20">
        <div class="container mx-auto px-4">
            <div class="text-center">
                <div class="inline-block mb-6 float-animation">
                    <div class="bg-white text-blue-600 rounded-full p-8 shadow-xl">
                        <i class="fas fa-parking text-6xl"></i>
                    </div>
                </div>
                <h1 class="text-6xl md:text-7xl font-bold mb-6">
                    Sistem Taat Parkir Kampus
                </h1>
                <p class="text-xl md:text-2xl mb-10 max-w-3xl mx-auto">
                    Solusi modern untuk mengelola parkir kampus dengan sistem sanksi terintegrasi dan laporan real-time
                </p>
                <div class="flex gap-4 justify-center flex-wrap">
                    <a href="<?php echo url('login.php'); ?>" class="bg-white text-blue-600 font-bold px-10 py-4 rounded-lg shadow-lg hover:shadow-xl hover:bg-gray-50 transition text-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i> Login Sekarang
                    </a>
                    <a href="<?php echo url('gerbang.php'); ?>" class="bg-blue-700 text-white font-bold px-10 py-4 rounded-lg shadow-lg hover:bg-blue-800 transition text-lg border-2 border-blue-500">
                        <i class="fas fa-road-barrier mr-2"></i> Simulasi Gerbang
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Features Section -->
    <div class="py-20 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <span class="inline-block bg-blue-100 text-blue-600 px-4 py-2 rounded-lg text-sm font-semibold mb-4">FITUR UNGGULAN</span>
                <h2 class="text-5xl font-bold text-gray-900 mb-4">Fitur Lengkap & Terintegrasi</h2>
                <p class="text-center text-gray-600 text-xl max-w-2xl mx-auto">
                    Sistem yang dirancang khusus untuk mengelola parkir kampus dengan efisien dan user-friendly
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-blue-600">
                    <div class="bg-blue-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-user-tie text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Admin Dashboard</h3>
                    <p class="text-gray-600 leading-relaxed">Kelola data mahasiswa, satpam, dan sistem sanksi dengan interface yang intuitif</p>
                </div>
                
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-green-600">
                    <div class="bg-green-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-shield-alt text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Validasi Satpam</h3>
                    <p class="text-gray-600 leading-relaxed">Satpam dapat memvalidasi atau menolak laporan dengan mudah dan cepat</p>
                </div>
                
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-purple-600">
                    <div class="bg-purple-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-user-graduate text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Laporan Mahasiswa</h3>
                    <p class="text-gray-600 leading-relaxed">Upload foto pelanggaran, tambah deskripsi, dan pantau status laporan</p>
                </div>
                
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-yellow-600">
                    <div class="bg-yellow-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-exclamation-triangle text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Sistem Sanksi</h3>
                    <p class="text-gray-600 leading-relaxed">Sanksi bertingkat: <strong>3 hari → 5 hari → ban permanen</strong></p>
                </div>
                
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-indigo-600">
                    <div class="bg-indigo-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-chart-line text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Dashboard Real-time</h3>
                    <p class="text-gray-600 leading-relaxed">Statistik lengkap dan grafik pelanggaran yang update otomatis</p>
                </div>
                
                <div class="card-hover bg-white p-8 rounded-xl shadow-lg text-center border-t-4 border-red-600">
                    <div class="bg-red-600 text-white w-20 h-20 rounded-lg flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-trophy text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-3 text-gray-800">Wall of Shame</h3>
                    <p class="text-gray-600 leading-relaxed">Top 10 pelanggar bulan ini untuk memberikan efek jera</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                <div>
                    <h3 class="text-2xl font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-parking"></i> Sistem Parkir
                    </h3>
                    <p class="text-gray-300 leading-relaxed">
                        Solusi modern untuk mengelola parkir kampus dengan sistem terintegrasi dan user-friendly.
                    </p>
                </div>
                <div>
                    <h4 class="text-lg font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-gray-300">
                        <li><a href="<?php echo url('login.php'); ?>" class="hover:text-blue-400 transition"><i class="fas fa-angle-right mr-2"></i>Login</a></li>
                        <li><a href="<?php echo url('gerbang.php'); ?>" class="hover:text-blue-400 transition"><i class="fas fa-angle-right mr-2"></i>Simulasi Gerbang</a></li>
                        <li><a href="<?php echo url('wall-of-shame.php'); ?>" class="hover:text-blue-400 transition"><i class="fas fa-angle-right mr-2"></i>Wall of Shame</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-bold mb-4">Hubungi Kami</h4>
                    <ul class="space-y-2 text-gray-300">
                        <li><i class="fas fa-envelope mr-2"></i> parkir@kampus.ac.id</li>
                        <li><i class="fas fa-phone mr-2"></i> (021) 1234-5678</li>
                        <li><i class="fas fa-map-marker-alt mr-2"></i> Kampus, Indonesia</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-8 text-center">
                <p class="text-gray-300">&copy; <?php echo date('Y'); ?> Sistem Taat Parkir Kampus. All rights reserved.</p>
                <p class="mt-2 text-gray-400">
                    <i class="fas fa-heart text-red-500"></i> Developed with care for better campus parking management
                </p>
            </div>
        </div>
    </footer>
</body>
</html>

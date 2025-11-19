<?php
// Path Configuration
// Get the base path dynamically

// Check if running from web server or CLI
if (php_sapi_name() !== 'cli') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dapatkan path dari DOCUMENT_ROOT ke folder aplikasi
    $documentRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $currentDir = str_replace('\\', '/', __DIR__);
    
    // Hilangkan '/config' dari __DIR__ untuk mendapatkan app root
    $appRoot = dirname($currentDir);
    
    // Hitung relative path dari document root ke app root
    $basePath = str_replace($documentRoot, '', $appRoot);
    
    // Remove trailing slash
    $basePath = rtrim($basePath, '/');
    
    // Define base URL
    define('BASE_URL', $protocol . $host . $basePath);
    define('BASE_PATH', $basePath);
} else {
    // CLI mode
    define('BASE_URL', '');
    define('BASE_PATH', '');
}

// Helper function to generate URL
function url($path = '') {
    $path = ltrim($path, '/');
    if (BASE_PATH === '' || BASE_PATH === '/') {
        return '/' . $path;
    }
    return BASE_PATH . '/' . $path;
}

// Helper function to redirect
function redirect($path = '') {
    header('Location: ' . url($path));
    exit;
}
?>

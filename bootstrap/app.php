<?php
/**
 * Bootstrap the application.
 *
 * This file is responsible for initializing the environment, loading constants,
 * setting up error handling, and booting the core application instance.
 *
 * @package App\Core
 */

// ১. কম্পোজারের অটোলোড ফাইলটি সবার আগে লোড করা
require_once __DIR__ . '/../vendor/autoload.php';

use MiniMVC\Core\Support\Logger;
use Dotenv\Dotenv;

/*
|--------------------------------------------------------------------------
| 2. Path Constants
|--------------------------------------------------------------------------
| Define essential directory paths used throughout the application.
*/
defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));
defined('APP_PATH')  || define('APP_PATH', BASE_PATH . '/app');
defined('CORE_PATH') || define('CORE_PATH', BASE_PATH . '/core');
defined('VIEW_PATH') || define('VIEW_PATH', BASE_PATH . '/resources/views');
defined('STORAGE_PATH') || define('STORAGE_PATH', BASE_PATH . '/storage');

/*
|--------------------------------------------------------------------------
| 3. Environment Variables (.env Setup)
|--------------------------------------------------------------------------
| Load environment variables from the .env file.
*/
try {
    $dotenv = Dotenv::createImmutable(BASE_PATH);
    $dotenv->load();
    $dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER']); 
} catch (\Exception $e) {
    // এখানে সরাসরি এরর মেসেজ দেখাব কারণ লগার এখনো রেডি নয়
    die("Critical Error: .env file is missing or corrupted. " . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| 4. Global Configurations & Logger Initialization
|--------------------------------------------------------------------------
| Initialize the logger first to capture any errors occurring during 
| the bootstrapping process (e.g., .env or routing errors).
*/
define('LOG_LEVEL', $_ENV['LOG_LEVEL'] ?? 'info');
Logger::init();


/*
|--------------------------------------------------------------------------
| 5. Error & Exception Handling (The Bridge)
|--------------------------------------------------------------------------
*/
// আনহ্যান্ডেলড এক্সেপশন লগার এ পাঠানো
set_exception_handler(function ($e) {
    Logger::error([
        'type'    => 'Uncaught Exception',
        'message' => $e->getMessage(),
        'file'    => $e->getFile(),
        'line'    => $e->getLine()
    ]);
    
    if (($_ENV['APP_ENV'] ?? 'production') === 'local') {
        echo "<h1>Fatal Error</h1><p>" . $e->getMessage() . "</p>";
    } else {
        include VIEW_PATH . '/errors/500.php'; // একটি সুন্দর এরর পেজ দেখানো
    }
    exit;
});

// পিএইচপি নোটিশ/ওয়ার্নিং লগার এ পাঠানো
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return;
    
    $data = "[$severity] $message in $file on line $line";
    
    // গুরুত্ব অনুযায়ী লগ লেভেল ঠিক করা
    if ($severity === E_USER_ERROR || $severity === E_ERROR) {
        Logger::error($data);
    } else {
        Logger::warning($data);
    }
});


/*
|--------------------------------------------------------------------------
| 6. Error Reporting
|--------------------------------------------------------------------------
| Error Reporting based on Environment
*/
$env = $_ENV['APP_ENV'] ?? 'production';
if ($env === 'local') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}



/*
|--------------------------------------------------------------------------
| 5. Application Instance
|--------------------------------------------------------------------------
| Boot the application and return the instance.
*/
$app = new \MiniMVC\Core\Application();

return $app;
<?php 
/**
 * View Helper
 * @param string $path (যেমন: 'portfolios/index')
 * @param array $data (ডাটাবেস থেকে পাওয়া অ্যারে)
 */
function view($path, $data = []) {
    // অ্যারের কি-গুলোকে ভেরিয়েবলে রূপান্তর করা (যেমন ['name' => 'Toha'] হয়ে যাবে $name)
    extract($data);

    // পাথের ডট (.) গুলোকে স্ল্যাশে (/) রূপান্তর করা (যদি আপনি portfolios.index ফরম্যাট চান)
    $path = str_replace('.', '/', $path);
    
    $file = VIEW_PATH . "/{$path}.php";

    if (file_exists($file)) {
        require_once $file;
    } else {
        die("View file not found: {$file}");
    }
}



if (!function_exists('asset_url')) {
    /**
     * ফ্লেক্সিবল স্ট্যাটিক ফাইল URL জেনারেটর
     * * @param string $path (অপশনাল)
     * @return string
     */
    function asset_url($path = '') {
        // ১. .env থেকে বেস ইউআরএল নেওয়া
        $baseUrl = $_ENV['APP_URL'] ?? 'http://127.0.0.1:8000'; 
        
        // ২. ম্যাজিক ট্রিক: ডানপাশের সব স্ল্যাশ রিমুভ করে নতুন করে ঠিক ১টি স্ল্যাশ বসানো
        // এতে ইউজার .env তে ভুল করে স্ল্যাশ দিলেও বা না দিলেও আউটপুট সবসময় '.../public/' হবে
        $baseUrl = rtrim($baseUrl, '/') . '/';

        // ৩. যদি ফাংশনের ভেতরে কোনো পাথ না দেওয়া হয় (যেমন: asset_url() . 'css/...')
        if ($path === '') {
            return $baseUrl;
        }

        // ৪. যদি পাথ দেওয়া হয় (যেমন: asset_url('css/...'))
        $cleanPath = ltrim($path, '/');
        
        return $baseUrl . $cleanPath;
    }
}

// if( !function_exists('redirect') ){
//     function redirect( $url ){
//         header("Location : {$url}");
//         exit;
//     }
// }


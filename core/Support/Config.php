<?php
namespace MiniMVC\Core\Support;

use MiniMVC\Core\Support\Loggger;

class Config
{
    private static array $settings = [];

    public static function get($key, $default = null)
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);

      

        if (!isset(self::$settings[$file])) {
            $path = BASE_PATH . "/config/{$file}.php";
            if (file_exists($path)) {
                self::$settings[$file] = require $path;
            } else {
                // ফাইলটিই যদি না পাওয়া যায়, তবে লগ করো
                Logger::error("Config file not found: {$file}.php");
                return $default;
            }
        }

        $config = self::$settings[$file];

        foreach ($parts as $part) {
            if (isset($config[$part])) {
                $config = $config[$part];
            } else {
                // !!! মূল পরিবর্তন এখানে !!!
                // যদি কোনো কি (key) না পাওয়া যায়, তবে লগ করো যাতে ডেভেলপার বুঝতে পারে
                Logger::error("Config key not found: '{$key}'");
                return $default;
            }
        }


        return $config;
    }

    /**
     * ডিবাগ করার জন্য মেমরির সব ডাটা দেখার মেথড
     */
    public static function debug()
    {
        echo "<div style='background: #222; color: #0f0; padding: 20px; border-radius: 5px; font-family: monospace; font-size: 16px;'>";
        echo "<h3>🗄️ Config Memory Storage:</h3>";
        echo "<pre>";
        print_r(self::$settings);
        echo "</pre>";
        echo "</div>";
        die(); // এখানেই প্রজেক্ট থামিয়ে দেবে, যাতে নিচে আর কিছু লোড না হয়
    }
}
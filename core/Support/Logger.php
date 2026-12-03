<?php
namespace MiniMVC\Core\Support;

class Logger
{
    protected static $logDir;
    
    // লগের গুরুত্ব অনুযায়ী প্রায়োরিটি লেভেল
    protected static $levels = [
        'debug'     => 0,
        'info'      => 1,
        'notice'    => 2,
        'warning'   => 3,
        'error'     => 4,
        'critical'  => 5,
        'alert'     => 6,
        'emergency' => 7,
    ];

    public static function init()
    {
        self::$logDir = defined('BASE_PATH') ? BASE_PATH . '/storage/logs' : __DIR__ . '/../../storage/logs';
        
        if (!is_dir(self::$logDir)) {
            if (!@mkdir(self::$logDir, 0775, true) && !is_dir(self::$logDir)) {
                error_log("Logger Error: Could not create log directory.");
            }
        }
    }

    /**
     * লগ লেভেল ফিল্টারিং লজিক
     */
    protected static function shouldLog($level)
    {
        // কনফিগ ফাইল থেকে অ্যাপ্লিকেশনের লগ লেভেল নেওয়া (ডিফল্ট 'info')
        // ধরুন কনফিগে LOG_LEVEL = 'error' দেওয়া আছে
        $configLevel = defined('LOG_LEVEL') ? strtolower(LOG_LEVEL) : 'info';
        
        $appPriority = self::$levels[$configLevel] ?? 1;
        $currentPriority = self::$levels[strtolower($level)] ?? 1;

        // বর্তমান লগের প্রায়োরিটি যদি কনফিগের চেয়ে কম হয়, তবে লগ হবে না
        return $currentPriority >= $appPriority;
    }

    protected static function formatMessage($message)
    {
        if (is_array($message) || is_object($message)) {
            return json_encode($message, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        }
        return $message;
    }

    protected static function log($level, $message)
    {
        // ফিল্টারিং চেক
        if (!self::shouldLog($level)) {
            return;
        }

        if (!self::$logDir) self::init();

        $logFile = self::$logDir . '/app-' . date('Y-m-d') . '.log';
        $formattedMessage = sprintf(
            "[%s] [%s] %s%s", 
            date('Y-m-d H:i:s'), 
            strtoupper($level), 
            self::formatMessage($message), 
            PHP_EOL
        );

        @file_put_contents($logFile, $formattedMessage, FILE_APPEND | LOCK_EX);
    }

    // PSR-3 মেথডগুলোর অনুকরণে
    public static function debug($msg) { self::log('debug', $msg); }
    public static function info($msg)  { self::log('info', $msg); }
    public static function warning($msg) { self::log('warning', $msg); }
    public static function error($msg) { self::log('error', $msg); }
}
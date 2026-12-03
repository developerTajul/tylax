<?php
namespace MiniMVC\Core;

use MiniMVC\Core\Support\Container;
use MiniMVC\Core\Http\Request;
use MiniMVC\Core\Database\Database;
use MiniMVC\Core\Database\Model;
use MiniMVC\Core\Http\RouterClassLoader;
use Pecee\SimpleRouter\SimpleRouter as Route;
use Throwable;
use ErrorException;
use Exception;

/**
 * Class Application
 *
 * The core engine of the framework. It handles bootstrapping,
 * service registration, error handling, and routing.
 *
 * @package MiniMVC\Core
 */
class Application
{
    /**
     * Framework's global service container.
     * @var Container
     */
    public Container $container;

    /**
     * Application Constructor.
     * Boots all core components.
     */
    public function __construct()
    {
        // ১. কন্টেইনার তৈরি করা
        $this->container = new Container();

        // ২. এরর হ্যান্ডলিং সেটআপ করা
        $this->registerErrorHandling();

        // ৩. কোর সার্ভিসগুলো (যেমন: Request) রেজিস্টার করা
        $this->registerCoreServices();

        // ৪. রাউটার এবং রাউট ফাইল লোড করা
        $this->setupRouter();

        // ৫. ডাটাবেস কানেকশন চেক করা
        $this->checkDatabase();
    }

    /**
     * Register global and fatal error handling.
     */
    protected function registerErrorHandling(): void
    {
        set_error_handler(function ($severity, $message, $file, $line) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(function (Throwable $e) {
            $this->handleException($e);
        });

        register_shutdown_function(function () {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
                $this->handleException(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
            }
        });
    }


    /**
     * The Main Exception Switchboard (ট্রাফিক পুলিশ)
     */
    protected function handleException(Throwable $e): void
    {
        $request = null;
        try {
            $request = $this->container->resolve(\MiniMVC\Core\Request::class);
        } catch (Exception $ex) {
            // যদি কোনো কারণে Container Request রিজলভ করতে ব্যর্থ হয়
        }

        // 🌟 আপনার সাজেস্ট করা সেই ম্যাজিক লাইন! একদম ক্লিন!
        $wantsJson = $request ? $request->wantsJson() : false;

        if ($e instanceof \App\Exceptions\ValidationException) {
            $this->handleValidationException($e, $request, $wantsJson);
            
        } elseif ($wantsJson) {
            $this->handleApiException($e);
            
        } else {
            $this->handleWebException($e);
        }
    }

    /**
     * Handle Validation Exceptions specifically.
     */
    protected function handleValidationException(\App\Exceptions\ValidationException $e, ?Request $request, bool $wantsJson): void
    {
        if ($wantsJson) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode([
                'message' => $e->getMessage(),
                'errors'  => $e->errors() // Getter/Helper Method থেকে আসছে
            ]);
            exit;
        }

        // Web Request হলে Session এ ডেটা রেখে রিডাইরেক্ট করা
        if ($request) {
            $session = $this->container->resolve(\MiniMVC\Core\Session::class);
            $session->setFlash('errors', json_encode($e->errors()));
            $session->setOldInput($request->all());

            header("Location: " . $request->header('referer', '/'));
            exit;
        }

        // ফলব্যাক (যদি referer না পাওয়া যায়)
        $this->handleWebException($e);
    }

    /**
     * Handle generic API/JSON Exceptions.
     */
    protected function handleApiException(Throwable $e): void
    {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'message' => 'Server Error: ' . $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine()
        ]);
        exit;
    }

    /**
     * Handle generic Web/HTML Exceptions.
     */
    protected function handleWebException(Throwable $e): void
    {
        if (!headers_sent()) {
            http_response_code(500);
        }

        echo "<div style='font-family: system-ui, sans-serif; padding: 20px; background: #fee2e2; color: #991b1c; border-radius: 8px; max-width: 800px; margin: 20px auto; border: 1px solid #f87171;'>";
        echo "<h2 style='margin-top: 0;'>🚨 Application Error</h2>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p><strong>File:</strong> " . $e->getFile() . " on line <strong>" . $e->getLine() . "</strong></p>";
        echo "</div>";
        exit;
    }

    /**
     * Register core singleton services.
     */
    protected function registerCoreServices(): void
    {
        $this->container->singleton(Request::class, function () {
            $request = new Request();
            $request->inject($_GET, $_POST, $_SERVER, $_FILES, $_COOKIE);
            $request->setRawBody(file_get_contents('php://input') ?: '');
            return $request;
        });
    }

    /**
     * Setup router and custom class loader.
     */
    protected function setupRouter(): void
    {
        Route::setCustomClassLoader(new RouterClassLoader($this->container));
        
        $routesPath = BASE_PATH . '/routes/web.php';
        if (file_exists($routesPath)) {
            require_once $routesPath;
        }
    }

    /**
     * Verify database connection.
     */
    protected function checkDatabase(): void
    {
        try {
            Database::getInstance();
        } catch (Exception $e) {
            Logger::error("Database Connection Failed: " . $e->getMessage());
        }
    }

    /**
     * Run the application.
     */
    public function run(): void
    {
        Route::start();
    }
}
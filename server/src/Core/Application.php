<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use App\Helpers\Env;
use App\Middleware\CorsMiddleware;
use App\Middleware\LoggingMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use Throwable;

class Application
{
    private static ?self $instance = null;
    private Router $router;
    private string $basePath;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/\\');
        $this->router = new Router();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new \RuntimeException('Application not initialized');
        }
        return self::$instance;
    }

    public static function bootstrap(string $basePath): self
    {
        $app = new self($basePath);
        self::$instance = $app;

        $app->loadEnvironment();
        $app->configureErrorHandling();
        $app->registerGlobalMiddleware();
        $app->loadRoutes();

        return $app;
    }

    private function loadEnvironment(): void
    {
        date_default_timezone_set('UTC');

        $envFile = $this->basePath . '/.env';
        if (file_exists($envFile)) {
            Env::load($envFile);
        } else {
            $exampleEnv = $this->basePath . '/.env.example';
            if (file_exists($exampleEnv)) {
                Env::load($exampleEnv);
            }
        }
    }

    private function configureErrorHandling(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');

        // Global Exception Handler
        set_exception_handler(function (Throwable $e) {
            $this->handleException($e);
        });

        // Convert standard PHP errors to ErrorExceptions
        set_error_handler(function (int $severity, string $message, string $file, int $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public function handleException(Throwable $e): void
    {
        $isDev = Env::get('APP_ENV', 'development') === 'development' || (bool) Env::get('APP_DEBUG', false);

        // Log exception
        Logger::error($e->getMessage(), [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $isDev ? $e->getTraceAsString() : 'Hidden in production'
        ]);

        if ($e instanceof AppException) {
            $meta = [];
            if ($isDev && $e->getPrevious() !== null) {
                $meta['debug'] = [
                    'previous' => $e->getPrevious()->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ];
            }

            Response::json(
                false,
                $e->getMessage(),
                null,
                $e->getErrors(),
                $e->getStatusCode(),
                $meta
            );
            return;
        }

        // Generic unhandled exception
        $statusCode = 500;
        $message = $isDev ? $e->getMessage() : 'An unexpected internal server error occurred';
        $debugDetails = $isDev ? [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString())
        ] : null;

        Response::json(false, $message, null, $debugDetails, $statusCode);
    }

    private function registerGlobalMiddleware(): void
    {
        // Pipeline: CORS -> Security Headers -> Logging
        $this->router->use(new CorsMiddleware());
        $this->router->use(new SecurityHeadersMiddleware());
        $this->router->use(new LoggingMiddleware());
    }

    private function loadRoutes(): void
    {
        $routesFile = $this->basePath . '/routes/api.php';
        if (file_exists($routesFile)) {
            $router = $this->router;
            require $routesFile;
        }
    }

    public function run(): void
    {
        try {
            $request = Request::capture();
            $this->router->dispatch($request);
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    public function getRouter(): Router
    {
        return $this->router;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }
}

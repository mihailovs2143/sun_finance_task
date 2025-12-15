<?php

declare(strict_types=1);

namespace App\Services;

use Monolog\Logger as MonologLogger;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Psr\Log\LoggerInterface;

class Logger
{
    /**
     * @param string $logPath
     * @param string $level
     * @return LoggerInterface
     */
    public static function create(string $logPath, string $level = 'info'): LoggerInterface
    {
        // Ensure log directory exists
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $logger = new MonologLogger('app');

        $logLevel = match (strtolower($level)) {
            'debug' => Level::Debug,
            'info' => Level::Info,
            'warning' => Level::Warning,
            'error' => Level::Error,
            default => Level::Info,
        };

        $handler = new StreamHandler($logPath, $logLevel);
        $logger->pushHandler($handler);

        return $logger;
    }
}

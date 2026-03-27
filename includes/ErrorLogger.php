<?php
/**
 * Логирование ошибок в JSON файл
 */

class ErrorLogger {
    private static $logFile;
    private static $maxLogSize = 5 * 1024 * 1024;
    private static $maxLogs = 100;
    private static $initialized = false;
    
    /**
     * Инициализация обработчиков ошибок
     */
    public static function init() {
        if (self::$initialized) {
            return;
        }
        
        self::$logFile = dirname(__DIR__) . '/logs/errors.json';
        self::$initialized = true;
        
        // Создаём директорию для логов
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        // Устанавливаем обработчики
        set_error_handler([__CLASS__, 'handleError']);
        set_exception_handler([__CLASS__, 'handleException']);
        register_shutdown_function([__CLASS__, 'handleShutdown']);
    }
    
    /**
     * Обработчик ошибок
     */
    public static function handleError($errno, $errstr, $errfile, $errline) {
        $errorTypes = [
            E_ERROR => 'Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated'
        ];
        
        $type = $errorTypes[$errno] ?? 'Unknown Error';
        
        $log = [
            'type' => 'error',
            'error_type' => $type,
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline,
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        self::writeLog($log);
        
        return ($errno === E_ERROR || $errno === E_PARSE || $errno === E_CORE_ERROR || $errno === E_COMPILE_ERROR) ? false : true;
    }
    
    /**
     * Обработчик исключений
     */
    public static function handleException($exception) {
        $log = [
            'type' => 'exception',
            'error_type' => 'Exception',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        self::writeLog($log);
    }
    
    /**
     * Обработчик завершения скрипта
     */
    public static function handleShutdown() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $log = [
                'type' => 'fatal',
                'error_type' => 'Fatal Error',
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            self::writeLog($log);
        }
    }
    
    /**
     * Логирование вручную
     */
    public static function log($message, $type = 'info') {
        $log = [
            'type' => $type,
            'error_type' => ucfirst($type),
            'message' => $message,
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        self::writeLog($log);
    }
    
    /**
     * Запись лога в файл
     */
    private static function writeLog($log) {
        if (!self::$initialized) {
            self::init();
        }
        
        try {
            if (file_exists(self::$logFile) && filesize(self::$logFile) > self::$maxLogSize) {
                self::rotateLog();
            }
            
            $logs = self::readLogsInternal();
            $logs[] = $log;
            
            if (count($logs) > self::$maxLogs) {
                $logs = array_slice($logs, -self::$maxLogs);
            }
            
            $json = json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            @file_put_contents(self::$logFile, $json, LOCK_EX);
            
        } catch (Exception $e) {
            // Игнорируем ошибки записи в лог
        }
    }
    
    /**
     * Чтение логов (внутренний метод)
     */
    private static function readLogsInternal() {
        if (!self::$initialized) {
            self::init();
        }
        
        if (!file_exists(self::$logFile)) {
            return [];
        }
        
        $content = file_get_contents(self::$logFile);
        $logs = json_decode($content, true);
        
        return is_array($logs) ? $logs : [];
    }
    
    /**
     * Ротация логов
     */
    private static function rotateLog() {
        $backupFile = self::$logFile . '.' . date('Y-m-d-H-i-s') . '.bak';
        
        if (file_exists(self::$logFile)) {
            @rename(self::$logFile, $backupFile);
            
            $dir = dirname(self::$logFile);
            $files = glob($dir . '/errors.*.bak');
            if (count($files) > 5) {
                usort($files, function($a, $b) {
                    return filemtime($b) - filemtime($a);
                });
                for ($i = 5; $i < count($files); $i++) {
                    @unlink($files[$i]);
                }
            }
        }
    }
    
    /**
     * Очистка логов
     */
    public static function clearLogs() {
        if (!self::$initialized) {
            self::init();
        }
        
        if (file_exists(self::$logFile)) {
            @unlink(self::$logFile);
        }
    }
    
    /**
     * Получение логов с фильтрацией
     */
    public static function getLogs($type = null, $limit = 50) {
        if (!self::$initialized) {
            self::init();
        }
        
        $logs = self::readLogsInternal();
        
        if ($type) {
            $logs = array_filter($logs, function($log) use ($type) {
                return $log['type'] === $type;
            });
        }
        
        usort($logs, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
        
        return array_slice($logs, 0, $limit);
    }
    
    /**
     * Получение статистики по ошибкам
     */
    public static function getStats() {
        if (!self::$initialized) {
            self::init();
        }
        
        $logs = self::readLogsInternal();
        
        $stats = [
            'total' => count($logs),
            'errors' => 0,
            'exceptions' => 0,
            'fatal' => 0,
            'warnings' => 0,
            'info' => 0,
            'by_type' => []
        ];
        
        foreach ($logs as $log) {
            $type = $log['type'];
            
            if ($type === 'error' || $type === 'fatal') {
                $stats['errors']++;
            } elseif ($type === 'exception') {
                $stats['exceptions']++;
            } elseif ($type === 'warning') {
                $stats['warnings']++;
            } else {
                $stats['info']++;
            }
            
            $errorType = $log['error_type'] ?? 'Unknown';
            if (!isset($stats['by_type'][$errorType])) {
                $stats['by_type'][$errorType] = 0;
            }
            $stats['by_type'][$errorType]++;
        }
        
        return $stats;
    }
}

// Инициализируем логирование
ErrorLogger::init();

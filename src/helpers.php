<?php

/**
 * Helper Functions
 * 
 * Global utility functions used throughout the application
 */

if (!function_exists('env')) {
    /**
     * Get environment variable with fallback
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function env(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        
        if ($value === false) {
            return $default;
        }
        
        // Convert string booleans
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }
        
        return $value;
    }
}

if (!function_exists('base_path')) {
    /**
     * Get base path of application
     * 
     * @param string $path
     * @return string
     */
    function base_path(string $path = ''): string
    {
        return dirname(__DIR__) . ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

if (!function_exists('storage_path')) {
    /**
     * Get storage path
     * 
     * @param string $path
     * @return string
     */
    function storage_path(string $path = ''): string
    {
        return base_path('storage') . ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

if (!function_exists('config_path')) {
    /**
     * Get config path
     * 
     * @param string $path
     * @return string
     */
    function config_path(string $path = ''): string
    {
        return base_path('config') . ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die (useful for debugging)
     * 
     * @param mixed ...$vars
     * @return void
     */
    function dd(...$vars): void
    {
        foreach ($vars as $var) {
            var_dump($var);
        }
        die(1);
    }
}

if (!function_exists('logger')) {
    /**
     * Get logger instance
     * 
     * @param string $channel
     * @return \Monolog\Logger
     */
    function logger(string $channel = 'app'): \Monolog\Logger
    {
        static $loggers = [];
        
        if (!isset($loggers[$channel])) {
            $logger = new \Monolog\Logger($channel);
            $logger->pushHandler(
                new \Monolog\Handler\StreamHandler(
                    storage_path("logs/{$channel}.log"),
                    \Monolog\Logger::DEBUG
                )
            );
            $loggers[$channel] = $logger;
        }
        
        return $loggers[$channel];
    }
}

if (!function_exists('format_date')) {
    /**
     * Format date for Ukrainian locale
     * 
     * @param \DateTime|string $date
     * @param string $format
     * @return string
     */
    function format_date($date, string $format = 'd.m.Y'): string
    {
        if (is_string($date)) {
            $date = new \DateTime($date);
        }
        
        return $date->format($format);
    }
}

if (!function_exists('is_weekday')) {
    /**
     * Check if date is weekday
     * 
     * @param \DateTime|string|null $date
     * @return bool
     */
    function is_weekday($date = null): bool
    {
        if ($date === null) {
            $date = new \DateTime();
        } elseif (is_string($date)) {
            $date = new \DateTime($date);
        }
        
        $dayOfWeek = (int)$date->format('N'); // 1-7 (Mon-Sun)
        return $dayOfWeek >= 1 && $dayOfWeek <= 5;
    }
}

if (!function_exists('sanitize_input')) {
    /**
     * Sanitize user input
     * 
     * @param string $input
     * @return string
     */
    function sanitize_input(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('validate_telegram_id')) {
    /**
     * Validate Telegram ID format
     * 
     * @param mixed $id
     * @return bool
     */
    function validate_telegram_id($id): bool
    {
        return is_numeric($id) && $id > 0;
    }
}

if (!function_exists('array_get')) {
    /**
     * Get value from array using dot notation
     * 
     * @param array $array
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function array_get(array $array, string $key, $default = null)
    {
        if (isset($array[$key])) {
            return $array[$key];
        }
        
        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }
        
        return $array;
    }
}

if (!function_exists('retry')) {
    /**
     * Retry a callback with exponential backoff
     * 
     * @param callable $callback
     * @param int $times
     * @param int $sleep
     * @return mixed
     * @throws Exception
     */
    function retry(callable $callback, int $times = 3, int $sleep = 1000)
    {
        $attempts = 0;
        
        beginning:
        $attempts++;
        
        try {
            return $callback($attempts);
        } catch (\Exception $e) {
            if ($attempts >= $times) {
                throw $e;
            }
            
            usleep($sleep * $attempts);
            goto beginning;
        }
    }
}

if (!function_exists('telegram_escape_markdown')) {
    /**
     * Escape special characters for Telegram MarkdownV2
     * 
     * @param string $text
     * @return string
     */
    function telegram_escape_markdown(string $text): string
    {
        $characters = ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'];
        
        foreach ($characters as $char) {
            $text = str_replace($char, '\\' . $char, $text);
        }
        
        return $text;
    }
}

if (!function_exists('format_number_ua')) {
    /**
     * Format number for Ukrainian locale
     * 
     * @param float $number
     * @param int $decimals
     * @return string
     */
    function format_number_ua(float $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, ',', ' ');
    }
}

if (!function_exists('cache_remember')) {
    /**
     * Simple file-based cache with TTL
     * 
     * @param string $key
     * @param int $ttl Seconds
     * @param callable $callback
     * @return mixed
     */
    function cache_remember(string $key, int $ttl, callable $callback)
    {
        $cacheDir = storage_path('cache');
        
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $cacheFile = $cacheDir . '/' . md5($key) . '.cache';
        
        // Check if cache exists and is valid
        if (file_exists($cacheFile)) {
            $cached = unserialize(file_get_contents($cacheFile));
            
            if ($cached['expires_at'] > time()) {
                return $cached['value'];
            }
        }
        
        // Generate new value
        $value = $callback();
        
        // Save to cache
        file_put_contents($cacheFile, serialize([
            'value' => $value,
            'expires_at' => time() + $ttl
        ]));
        
        return $value;
    }
}

if (!function_exists('now')) {
    /**
     * Get current DateTime
     * 
     * @param string|null $timezone
     * @return \DateTime
     */
    function now(?string $timezone = null): \DateTime
    {
        if ($timezone) {
            return new \DateTime('now', new \DateTimeZone($timezone));
        }
        return new \DateTime();
    }
}

if (!function_exists('today')) {
    /**
     * Get today's date at midnight
     * 
     * @param string|null $timezone
     * @return \DateTime
     */
    function today(?string $timezone = null): \DateTime
    {
        $date = now($timezone);
        $date->setTime(0, 0, 0);
        return $date;
    }
}

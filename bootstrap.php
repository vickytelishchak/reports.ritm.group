<?php

/**
 * Bootstrap file for loading all project dependencies
 * 
 * This file handles both Composer autoload and manual class loading
 * for backward compatibility with existing project structure
 */

// Try to load Composer autoload
$autoloadPaths = [
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
];

$autoloadFound = false;
foreach ($autoloadPaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $autoloadFound = true;
        break;
    }
}

if (!$autoloadFound) {
    // No Composer autoload found - try manual loading
    $projectRoot = __DIR__;
    
    // List of files to load manually (in correct order)
    $files = [
        'Config.php',
        'Models/Report.php',
        'Services/CalendarService.php',
        'Repositories/SheetsRepository.php',
        'Services/ReportService.php',
        'Services/ReminderService.php',
        'SimpleBot.php',
    ];
    
    foreach ($files as $file) {
        $possiblePaths = [
            $projectRoot . '/' . $file,
            $projectRoot . '/src/' . $file,
            dirname($projectRoot) . '/' . $file,
            dirname($projectRoot) . '/src/' . $file,
        ];
        
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                require_once $path;
                break;
            }
        }
    }
}

// Load environment variables
if (!function_exists('env') && file_exists(__DIR__ . '/src/helpers.php')) {
    require_once __DIR__ . '/src/helpers.php';
}

// Try to load .env file
$envPaths = [
    __DIR__ . '/.env',
    __DIR__ . '/../.env',
    dirname(__DIR__) . '/.env',
];

foreach ($envPaths as $envPath) {
    if (file_exists($envPath) && class_exists('Dotenv\Dotenv')) {
        $dotenv = Dotenv\Dotenv::createImmutable(dirname($envPath));
        $dotenv->load();
        break;
    }
}

// Create necessary directories if they don't exist
$dirs = [
    __DIR__ . '/storage/logs',
    __DIR__ . '/storage/cache',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

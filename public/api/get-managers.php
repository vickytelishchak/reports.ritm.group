<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Repositories\SheetsRepository;
use Dotenv\Dotenv;

try {
    // Load environment
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
    $dotenv->load();

    // Initialize repository
    $sheetsRepo = new SheetsRepository(
        $_ENV['GOOGLE_SPREADSHEET_ID'],
        __DIR__ . '/../../config/credentials.json'
    );

    // Get managers
    $managers = $sheetsRepo->getManagers();

    echo json_encode($managers);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load managers',
        'message' => $e->getMessage()
    ]);
}

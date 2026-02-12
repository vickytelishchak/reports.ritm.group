<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Services\ReportService;
use App\Repositories\SheetsRepository;
use App\Services\CalendarService;
use Dotenv\Dotenv;

try {
    // Load environment
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
    $dotenv->load();

    // Get city from query
    $city = $_GET['city'] ?? null;
    
    if (!$city) {
        http_response_code(400);
        echo json_encode(['error' => 'City parameter is required']);
        exit;
    }

    // Initialize services
    $sheetsRepo = new SheetsRepository(
        $_ENV['GOOGLE_SPREADSHEET_ID'],
        __DIR__ . '/../../config/credentials.json'
    );
    
    $calendarService = new CalendarService();
    $reportService = new ReportService($sheetsRepo, $calendarService);

    // Get categories
    $categories = $reportService->getCategoriesByCity($city);

    echo json_encode($categories);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load categories',
        'message' => $e->getMessage()
    ]);
}

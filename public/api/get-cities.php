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

    // Initialize services
    $sheetsRepo = new SheetsRepository(
        $_ENV['GOOGLE_SPREADSHEET_ID'],
        __DIR__ . '/../../config/credentials.json'
    );
    
    $calendarService = new CalendarService();
    $reportService = new ReportService($sheetsRepo, $calendarService);

    // Get cities
    $cities = $reportService->getCities();

    echo json_encode($cities);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load cities',
        'message' => $e->getMessage()
    ]);
}

<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Repositories\SheetsRepository;
use Dotenv\Dotenv;

try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../../..');
    $dotenv->load();

    $telegramId = $_GET['telegram_id'] ?? '';
    if (empty($telegramId)) {
        http_response_code(400);
        echo json_encode(['error' => 'telegram_id is required']);
        exit;
    }

    $sheetsRepo = new SheetsRepository(
        $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'],
        __DIR__ . '/../../../config/credentials.json'
    );

    $manager = $sheetsRepo->getManagerByTelegramId($telegramId);

    if (!$manager) {
        http_response_code(404);
        echo json_encode(['error' => 'Менеджера не знайдено']);
        exit;
    }

    echo json_encode($manager);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error',
        'message' => $e->getMessage()
    ]);
}

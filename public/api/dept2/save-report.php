<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Repositories\SheetsRepository;
use App\Services\CalendarService;
use Dotenv\Dotenv;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('mini-app-dept2');
$logger->pushHandler(new StreamHandler(__DIR__ . '/../../../storage/logs/bot.log', Logger::DEBUG));

try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../../..');
    $dotenv->load();

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
        exit;
    }

    $logger->info('Mini App Dept2: Report submission received', $data);

    // Validate base fields
    $required = ['telegram_id', 'manager', 'date', 'city', 'team', 'category'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Missing required field: $field"]);
            exit;
        }
    }

    $sheetsRepo = new SheetsRepository(
        $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'],
        __DIR__ . '/../../../config/credentials.json'
    );

    $calendarService = new CalendarService();
    $dayType = $calendarService->getDayType(new \DateTime($data['date']));

    // Base columns (A-H): Timestamp, Date, DayType, Manager, TG_ID, City, Team, Category
    $skipKeys = ['telegram_id', 'manager', 'date', 'city', 'team', 'category'];

    $row = [
        (new \DateTime())->format('Y-m-d H:i:s'),  // A: Timestamp
        $data['date'],                               // B: Date
        $dayType,                                    // C: DayType
        $data['manager'],                            // D: Manager
        $data['telegram_id'],                        // E: TG_ID
        $data['city'],                               // F: City
        $data['team'],                               // G: Team
        $data['category'],                           // H: Category
    ];

    // Dynamic metric columns (I+) — all remaining fields from the form
    foreach ($data as $key => $value) {
        if (!in_array($key, $skipKeys)) {
            $row[] = $value;
        }
    }

    $logger->info('Mini App Dept2: Saving to spreadsheet', [
        'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'] ?? 'NOT SET',
        'row_count' => count($row),
    ]);

    $result = $sheetsRepo->saveRawRow($row);

    if ($result) {
        $logger->info('Mini App Dept2: Report saved successfully', [
            'manager' => $data['manager'],
            'date' => $data['date']
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Звіт успішно збережено!'
        ]);
    } else {
        $logger->error('Mini App Dept2: Failed to save report (saveRawRow returned false)', [
            'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'] ?? 'NOT SET',
            'data' => $data,
        ]);

        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Помилка збереження звіту. Перевірте дані та спробуйте ще раз.'
        ]);
    }

} catch (\Exception $e) {
    $logger->error('Mini App Dept2: Exception', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Помилка сервера: ' . $e->getMessage()
    ]);
}

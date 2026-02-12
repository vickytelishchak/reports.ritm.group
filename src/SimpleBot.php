<?php

namespace App;

use App\Repositories\SheetsRepository;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class SimpleBot
{
    private string $token;
    private string $apiUrl;
    private Logger $logger;
    private Config $config;

    public function __construct()
    {
        $this->config = Config::getInstance();
        $this->token = $this->config->getTelegramToken();
        $this->apiUrl = "https://api.telegram.org/bot{$this->token}";

        $this->logger = new Logger('telegram-bot');
        $this->logger->pushHandler(
            new StreamHandler(__DIR__ . '/../storage/logs/bot.log', Logger::DEBUG)
        );
    }

    public function processUpdate(array $update): void
    {
        try {
            $this->logger->info('Incoming update', [
                'update_id' => $update['update_id'] ?? null,
                'chat_type' => $update['message']['chat']['type'] ?? 'unknown',
                'chat_id' => $update['message']['chat']['id'] ?? null,
                'text' => $update['message']['text'] ?? '',
            ]);

            if (isset($update['message'])) {
                $this->handleMessage($update['message']);
            }
        } catch (\Exception $e) {
            $this->logger->error('Update processing error: ' . $e->getMessage());
        }
    }

    private function handleMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $userId = $message['from']['id'] ?? null;
        $text = $message['text'] ?? '';
        $chatType = $message['chat']['type'] ?? 'private';
        $isGroup = in_array($chatType, ['group', 'supergroup']);

        // Нормалізуємо команду — прибираємо @bot_username
        $command = strtolower(explode('@', $text)[0]);

        if (!in_array($command, ['/start', '/report'])) {
            return;
        }

        if ($isGroup) {
            $this->handleGroupCommand($chatId);
        } else {
            $this->handlePrivateCommand($chatId, $userId);
        }
    }

    /**
     * Група → визначаємо відділ за chat ID групи
     */
    private function handleGroupCommand(int $chatId): void
    {
        $deptKey = $this->config->getDepartmentByGroupId((string)$chatId);

        if (!$deptKey) {
            $this->logger->warning("Unknown group", ['chat_id' => $chatId]);
            $this->sendMessage(
                $chatId,
                "⚠️ Цю групу не прив'язано до жодного відділу.\nGroup ID: `{$chatId}`",
                null,
                'Markdown'
            );
            return;
        }

        $miniAppUrl = $this->config->getMiniAppUrl($deptKey);

        $keyboard = [
            'inline_keyboard' => [
                [[
                    'text' => '📱 Подати звіт',
                    'web_app' => ['url' => $miniAppUrl]
                ]]
            ]
        ];

        $this->sendMessage(
            $chatId,
            "📊 Натисніть кнопку щоб відкрити форму звіту:",
            $keyboard
        );
    }

    /**
     * Особистий чат → шукаємо менеджера за Telegram ID в таблицях MANAGERS
     */
    private function handlePrivateCommand(int $chatId, ?int $userId): void
    {
        if (!$userId) {
            $this->sendMessage($chatId, "❌ Не вдалося визначити користувача.");
            return;
        }

        $deptKey = $this->findDepartmentByUserId($userId);

        if (!$deptKey) {
            $this->logger->warning("User not found in MANAGERS", ['user_id' => $userId]);
            $this->sendMessage(
                $chatId,
                "⚠️ Вас не знайдено в жодній таблиці менеджерів.\nЗверніться до адміністратора."
            );
            return;
        }

        $miniAppUrl = $this->config->getMiniAppUrl($deptKey);

        $keyboard = [
            'inline_keyboard' => [
                [[
                    'text' => '📱 Подати звіт',
                    'web_app' => ['url' => $miniAppUrl]
                ]]
            ]
        ];

        $this->sendMessage(
            $chatId,
            "👋 Вітаю!\n\n📱 Натисніть кнопку нижче щоб подати звіт:",
            $keyboard,
            'Markdown'
        );
    }

    /**
     * Пошук відділу за Telegram ID менеджера в таблицях MANAGERS обох відділів
     */
    private function findDepartmentByUserId(int $userId): ?string
    {
        $userIdStr = (string)$userId;

        foreach ($this->config->getDepartments() as $deptKey => $dept) {
            $spreadsheetId = $dept['spreadsheet_id'] ?? '';
            if (empty($spreadsheetId)) {
                continue;
            }

            try {
                $repo = new SheetsRepository($spreadsheetId);
                $managers = $repo->getManagers();

                foreach ($managers as $manager) {
                    if ((string)($manager['telegram_id'] ?? '') === $userIdStr) {
                        $this->logger->info("User found", [
                            'user_id' => $userId,
                            'department' => $deptKey,
                            'name' => $manager['name'] ?? '',
                        ]);
                        return $deptKey;
                    }
                }
            } catch (\Exception $e) {
                $this->logger->error("Error checking managers for $deptKey: " . $e->getMessage());
            }
        }

        return null;
    }

    public function sendMessage(int $chatId, string $text, $keyboard = null, string $parseMode = null): array
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if ($keyboard) {
            $params['reply_markup'] = json_encode($keyboard);
        }

        if ($parseMode) {
            $params['parse_mode'] = $parseMode;
        }

        return $this->apiRequest('sendMessage', $params);
    }

    private function apiRequest(string $method, array $params = []): array
    {
        $url = $this->apiUrl . '/' . $method;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($this->config->shouldDisableSSLVerify()) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            $this->logger->error("API request failed", [
                'method' => $method,
                'http_code' => $httpCode,
                'response' => $response
            ]);
        }

        return json_decode($response, true) ?: [];
    }
}

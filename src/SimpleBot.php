<?php

namespace App;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class SimpleBot
{
    private string $deptKey;
    private string $token;
    private string $apiUrl;
    private string $miniAppUrl;
    private Logger $logger;
    private Config $config;

    public function __construct(string $deptKey = 'dept1')
    {
        $this->deptKey = $deptKey;
        $this->config = Config::getInstance();

        // Токен: спочатку з departments, fallback на загальний
        $this->token = $this->config->getDeptBotToken($deptKey);
        if (empty($this->token) && $deptKey === 'dept1') {
            $this->token = $this->config->getTelegramToken();
        }

        $this->apiUrl = "https://api.telegram.org/bot{$this->token}";
        $this->miniAppUrl = $this->config->getMiniAppUrl($deptKey);

        $logFile = $deptKey === 'dept1' ? 'bot.log' : "bot-{$deptKey}.log";
        $this->logger = new Logger("telegram-bot-{$deptKey}");
        $this->logger->pushHandler(
            new StreamHandler(__DIR__ . "/../storage/logs/{$logFile}", Logger::DEBUG)
        );
    }

    public function processUpdate(array $update): void
    {
        try {
            $this->logger->info('Incoming update', [
                'department' => $this->deptKey,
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
        $text = $message['text'] ?? '';

        // Нормалізуємо команду — прибираємо @bot_username
        $command = strtolower(explode('@', $text)[0]);

        if (!in_array($command, ['/start', '/report'])) {
            return;
        }

        $this->openMiniApp($chatId);
    }

    /**
     * Відкриваємо Mini App для свого відділу
     */
    private function openMiniApp(int $chatId): void
    {
        if (empty($this->miniAppUrl)) {
            $this->logger->error("Mini App URL not configured", [
                'department' => $this->deptKey,
            ]);
            $this->sendMessage(
                $chatId,
                "⚠️ Mini App URL не налаштовано для цього бота.\nЗверніться до адміністратора."
            );
            return;
        }

        $keyboard = [
            'inline_keyboard' => [
                [[
                    'text' => '📱 Подати звіт',
                    'web_app' => ['url' => $this->miniAppUrl]
                ]]
            ]
        ];

        $this->sendMessage(
            $chatId,
            "👋 Вітаю!\n\n📱 Натисніть кнопку нижче щоб подати звіт:",
            $keyboard
        );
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

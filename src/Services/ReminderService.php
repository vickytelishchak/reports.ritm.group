<?php

namespace App\Services;

use App\Repositories\SheetsRepository;
use DateTime;
use DateTimeZone;
use Monolog\Logger;

class ReminderService
{
    private SheetsRepository $sheetsRepo;
    private string $botToken;
    private string $apiUrl;
    private Logger $logger;

    private const REMINDER_DAYS = [1, 2, 3, 4, 5]; // Mon–Fri
    private const TIMEZONE = 'Europe/Kiev';

    public function __construct(
        SheetsRepository $sheetsRepo,
        string $botToken,
        Logger $logger
    ) {
        $this->sheetsRepo = $sheetsRepo;
        $this->botToken = $botToken;
        $this->apiUrl = "https://api.telegram.org/bot{$botToken}";
        $this->logger = $logger;
    }

    /* =========================
       REMINDERS
       ========================= */

    public function sendDailyReminders(): array
    {
        if (!$this->shouldSendRemindersToday()) {
            return ['sent' => 0, 'skipped' => 'Not a reminder day'];
        }

        $sent = 0;
        $errors = [];

        $today = new DateTime('today', new DateTimeZone(self::TIMEZONE));
        $date = $today->format('Y-m-d');

        try {
            $managers = $this->sheetsRepo->getManagers();

            foreach ($managers as $manager) {
                $name = $manager['name'];
                $tgId = $manager['telegram_id'] ?? null;

                if (!$tgId) {
                    continue;
                }

                if ($this->hasReportToday($name, $date)) {
                    continue;
                }

                if ($this->sendReminder($tgId, $name)) {
                    $sent++;
                } else {
                    $errors[] = "Failed to send to $name";
                }

                usleep(100000);
            }
        } catch (\Throwable $e) {
            $errors[] = $e->getMessage();
            $this->logger->error($e->getMessage());
        }

        return [
            'sent' => $sent,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    private function shouldSendRemindersToday(): bool
    {
        $now = new DateTime('now', new DateTimeZone(self::TIMEZONE));
        return in_array((int)$now->format('N'), self::REMINDER_DAYS, true);
    }

    /* =========================
       REPORT CHECK
       ========================= */

    private function hasReportToday(string $managerName, string $date): bool
    {
        return $this->sheetsRepo->reportExists(
            $managerName,
            $date,
            null
        );
    }

    /* =========================
       TELEGRAM MESSAGES
       ========================= */

    private function sendReminder(string $telegramId, string $managerName): bool
    {
        $text =
            "🔔 *Нагадування про звіт*\n\n" .
            "Привіт, $managerName!\n\n" .
            "Я ще не бачу твого звіту за сьогодні.\n" .
            "Будь ласка, надішли його 👇";

        $keyboard = [
            'inline_keyboard' => [
                [[
                    'text' => '📱 Подати звіт',
                    'web_app' => [
                        'url' => $_ENV['MINI_APP_URL']
                    ]
                ]]
            ]
        ];

        return $this->sendTelegramMessage($telegramId, $text, $keyboard);
    }

    public function sendThankYouMessage(string $telegramId, string $managerName): bool
    {
        return $this->sendTelegramMessage(
            $telegramId,
            "✅ *Дякую!*\n\n$managerName, твій звіт прийнято."
        );
    }

    /* =========================
       STATISTICS
       ========================= */

    public function getStatistics(string $date): array
    {
        try {
            $managers = $this->sheetsRepo->getManagers();
            $submitted = 0;
            $notSubmitted = [];

            foreach ($managers as $manager) {
                if ($this->hasReportToday($manager['name'], $date)) {
                    $submitted++;
                } else {
                    $notSubmitted[] = $manager;
                }
            }

            $total = count($managers);

            return [
                'date' => $date,
                'total_managers' => $total,
                'submitted' => $submitted,
                'not_submitted' => $total - $submitted,
                'submission_rate' => $total > 0
                    ? round(($submitted / $total) * 100, 2)
                    : 0,
                'managers_not_submitted' => $notSubmitted
            ];
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /* =========================
       TELEGRAM CORE
       ========================= */

    private function sendTelegramMessage(
        string $chatId,
        string $text,
        ?array $keyboard = null
    ): bool {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown'
        ];

        if ($keyboard) {
            $payload['reply_markup'] = json_encode($keyboard);
        }

        $ch = curl_init($this->apiUrl . '/sendMessage');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            $this->logger->error("Telegram HTTP $code: $response");
            return false;
        }

        $json = json_decode($response, true);
        return $json['ok'] ?? false;
    }
}

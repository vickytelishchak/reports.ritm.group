<?php

namespace App;

use Dotenv\Dotenv;

class Config
{
    private static ?Config $instance = null;
    private array $config = [];

    private function __construct()
    {
        // Load environment variables
        $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();

        $this->config = [
            'telegram' => [
                'token' => $_ENV['TELEGRAM_BOT_TOKEN'] ?? '',
                'username' => $_ENV['TELEGRAM_BOT_USERNAME'] ?? '',
                'webhook_url' => $_ENV['WEBHOOK_URL'] ?? null,
            ],
            'google' => [
                'credentials_path' => $_ENV['GOOGLE_APPLICATION_CREDENTIALS'] ?? '',
                'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID'] ?? '',
                'spreadsheet_id_dept2' => $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'] ?? '',
            ],
            'app' => [
                'env' => $_ENV['APP_ENV'] ?? 'production',
                'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'log_level' => $_ENV['LOG_LEVEL'] ?? 'info',
                'disable_ssl_verify' => filter_var($_ENV['DISABLE_SSL_VERIFY'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ],
            'admin_ids' => array_map('intval', explode(',', $_ENV['ADMIN_IDS'] ?? '')),
            'departments' => [
                'dept1' => [
                    'bot_token' => $_ENV['TELEGRAM_BOT_TOKEN'] ?? '',
                    'bot_username' => $_ENV['TELEGRAM_BOT_USERNAME'] ?? '',
                    'mini_app_url' => $_ENV['MINI_APP_URL'] ?? '',
                    'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID'] ?? '',
                    'group_id' => $_ENV['TELEGRAM_GROUP_ID_DEPT1'] ?? '',
                ],
                'dept2' => [
                    'bot_token' => $_ENV['TELEGRAM_BOT_TOKEN_DEPT2'] ?? '',
                    'bot_username' => $_ENV['TELEGRAM_BOT_USERNAME_DEPT2'] ?? '',
                    'mini_app_url' => $_ENV['MINI_APP_URL_DEPT2'] ?? '',
                    'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID_DEPT2'] ?? '',
                    'group_id' => $_ENV['TELEGRAM_GROUP_ID_DEPT2'] ?? '',
                ],
            ],
        ];
    }

    public static function getInstance(): Config
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    public function getTelegramToken(): string
    {
        return $this->get('telegram.token');
    }

    public function getTelegramUsername(): string
    {
        return $this->get('telegram.username');
    }

    public function getSpreadsheetId(): string
    {
        return $this->get('google.spreadsheet_id');
    }

    public function getSpreadsheetIdDept2(): string
    {
        return $this->get('google.spreadsheet_id_dept2');
    }

    public function getGoogleCredentialsPath(): string
    {
        return $this->get('google.credentials_path');
    }

    public function isDebug(): bool
    {
        return $this->get('app.debug', false);
    }

    public function isAdmin(int $userId): bool
    {
        return in_array($userId, $this->get('admin_ids', []));
    }

    public function shouldDisableSSLVerify(): bool
    {
        return $this->get('app.disable_ssl_verify', false);
    }

    /**
     * Get all departments config
     */
    public function getDepartments(): array
    {
        return $this->get('departments', []);
    }

    /**
     * Find department key by Telegram group chat ID
     */
    public function getDepartmentByGroupId(string $groupId): ?string
    {
        foreach ($this->getDepartments() as $key => $dept) {
            if (!empty($dept['group_id']) && (string)$dept['group_id'] === (string)$groupId) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Get Mini App URL for a department
     */
    public function getMiniAppUrl(string $deptKey): string
    {
        return $this->get("departments.{$deptKey}.mini_app_url", '');
    }

    /**
     * Get spreadsheet ID for a department
     */
    public function getDeptSpreadsheetId(string $deptKey): string
    {
        return $this->get("departments.{$deptKey}.spreadsheet_id", '');
    }

    /**
     * Get bot token for a department
     */
    public function getDeptBotToken(string $deptKey): string
    {
        return $this->get("departments.{$deptKey}.bot_token", '');
    }

    /**
     * Get bot username for a department
     */
    public function getDeptBotUsername(string $deptKey): string
    {
        return $this->get("departments.{$deptKey}.bot_username", '');
    }
}

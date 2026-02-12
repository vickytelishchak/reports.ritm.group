<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\SimpleBot;
use Dotenv\Dotenv;

try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    $input = file_get_contents('php://input');

    if (empty($input)) {
        http_response_code(200);
        echo "OK";
        exit;
    }

    $update = json_decode($input, true);

    if (!$update) {
        http_response_code(400);
        echo "Bad Request";
        exit;
    }

    $bot = new SimpleBot('dept2');
    $bot->processUpdate($update);

    http_response_code(200);
    echo "OK";

} catch (\Exception $e) {
    error_log("Webhook dept2 error: " . $e->getMessage());
    http_response_code(500);
    echo "Error";
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramNotifier
{
    /**
     * Send a message to the configured Telegram chat.
     *
     * @throws RuntimeException
     */
    public function send(string $message): void
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (blank($token) || blank($chatId)) {
            throw new RuntimeException('Telegram bot token or chat id is not configured.');
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Telegram API responded with HTTP status {$response->status()}.");
        }
    }
}

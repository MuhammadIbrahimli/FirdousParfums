<?php

namespace App\Services\Notifications;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrderNotificationService
{
    public function notify(Order $order): void
    {
        $order->loadMissing('items');

        $message = $this->formatMessage($order);

        $this->sendTelegram($message);
        $this->sendWhatsApp($message);
    }

    private function formatMessage(Order $order): string
    {
        $lines = [
            "Yeni sifariş: {$order->order_number}",
            '',
            "Müştəri: {$order->customer_name}",
            "Telefon: {$order->customer_phone}",
        ];

        if ($order->customer_email) {
            $lines[] = "E-poçt: {$order->customer_email}";
        }

        $lines[] = "Çatdırılma: {$order->delivery_method->value}";

        if ($order->metro_station) {
            $lines[] = "Metro: {$order->metro_station}";
        }

        if ($order->delivery_address_notes) {
            $lines[] = "Ünvan qeydi: {$order->delivery_address_notes}";
        }

        $lines[] = "Tarix: {$order->delivery_date->format('Y-m-d')}, slot {$order->delivery_slot}";
        $lines[] = "Ödəniş: {$order->payment_method->value}";
        $lines[] = "Məbləğ: {$order->total_price} AZN";
        $lines[] = '';
        $lines[] = 'Məhsullar:';

        foreach ($order->items as $item) {
            $snapshot = $item->configuration_snapshot ?? [];
            $type = $snapshot['type'] ?? 'perfume';

            if ($type === 'discovery_set') {
                $lines[] = "- Discovery set x{$item->quantity} — {$item->price_at_purchase} AZN";

                continue;
            }

            $title = $snapshot['product_title']['az']
                ?? $snapshot['product_title']['en']
                ?? $snapshot['product_title']['ru']
                ?? 'Perfume';

            $volume = $snapshot['volume_ml'] ?? null;
            $label = $volume ? "{$title} ({$volume} ml)" : $title;

            $lines[] = "- {$label} x{$item->quantity} — {$item->price_at_purchase} AZN";
        }

        return implode("\n", $lines);
    }

    private function sendTelegram(string $message): void
    {
        $token = config('contact.telegram_bot_token');
        $chatId = config('contact.telegram_admin_chat_id');

        if (! is_string($token) || $token === '' || ! is_string($chatId) || $chatId === '') {
            return;
        }

        try {
            Http::timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                ])
                ->throw();
        } catch (\Throwable $exception) {
            Log::warning('Failed to send Telegram order notification.', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function sendWhatsApp(string $message): void
    {
        $apiKey = config('contact.whatsapp_callmebot_api_key');
        $phone = config('contact.whatsapp_number');

        if (! is_string($apiKey) || $apiKey === '' || ! is_string($phone) || $phone === '') {
            return;
        }

        try {
            Http::timeout(10)
                ->get('https://api.callmebot.com/whatsapp.php', [
                    'phone' => $phone,
                    'text' => $message,
                    'apikey' => $apiKey,
                ])
                ->throw();
        } catch (\Throwable $exception) {
            Log::warning('Failed to send WhatsApp order notification.', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}

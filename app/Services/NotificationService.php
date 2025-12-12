<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function notify(): void
    {
        if (!config('services.notifier.enabled')) {
            return; // modo teste/offline
        }

        try {
            Http::timeout(5)->post('https://util.devi.tools/api/v1/notify');
        } catch (\Throwable $e) {
            Log::warning('Falha ao enviar notificação', ['error' => $e->getMessage()]);
        }
    }
}

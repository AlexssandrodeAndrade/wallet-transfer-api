<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AuthorizationService
{
    public function authorize(): void
    {
        if (!config('services.authorizer.enabled')) {
            return; // modo teste/offline
        }

        try {
            $response = Http::timeout(5)->get('https://util.devi.tools/api/v2/authorize');
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'authorization' => ['Serviço autorizador indisponível. Transferência não autorizada.'],
            ]);
        }

        $authorized = $response->ok() && $response->json('data.authorization') === true;

        if (!$authorized) {
            throw ValidationException::withMessages([
                'authorization' => ['Transferência não autorizada.'],
            ]);
        }
    }
}

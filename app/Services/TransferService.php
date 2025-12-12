<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transfer;
use App\Services\AuthorizationService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function execute(int $payerId, int $payeeId, string $amount): Transfer
    {
        if ($payerId === $payeeId) {
            throw ValidationException::withMessages([
                'payer' => ['O pagador não pode ser o mesmo que o recebedor.'],
            ]);
        }

        /** @var User $payer */
        $payer = User::query()->findOrFail($payerId);

        /** @var User $payee */
        $payee = User::query()->findOrFail($payeeId);

        if ($payer->type === 'merchant') {
            throw ValidationException::withMessages([
                'payer' => ['Lojistas não podem realizar transferências.'],
            ]);
        }

        app(AuthorizationService::class)->authorize();

        $transfer = DB::transaction(function () use ($payer, $payee, $amount): Transfer {
            // Lock nas carteiras para evitar corrida de concorrência
            $payerWallet = $payer->wallet()->lockForUpdate()->first();
            $payeeWallet = $payee->wallet()->lockForUpdate()->first();

            if (!$payerWallet) {
                throw ValidationException::withMessages([
                    'payer' => ['Pagador não possui carteira.'],
                ]);
            }

            if (!$payeeWallet) {
                throw ValidationException::withMessages([
                    'payee' => ['Recebedor não possui carteira.'],
                ]);
            }


            if (bccomp((string) $payerWallet->balance, (string) $amount, 2) < 0) {
                throw ValidationException::withMessages([
                    'value' => ['Saldo insuficiente.'],
                ]);
            }

            // Debita e credita
            $payerWallet->balance = bcsub((string) $payerWallet->balance, (string) $amount, 2);
            $payerWallet->save();

            $payeeWallet->balance = bcadd((string) $payeeWallet->balance, (string) $amount, 2);
            $payeeWallet->save();

            // Registra a transferência
            return Transfer::query()->create([
                'payer_id' => $payer->id,
                'payee_id' => $payee->id,
                'amount' => $amount,
                'status' => 'success',
            ]);
        });

        // Notificação fora da transação
        app(NotificationService::class)->notify();

        return $transfer;
    }
}

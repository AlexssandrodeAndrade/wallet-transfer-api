<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuário comum (payer)
        $user = User::create([
            'name' => 'Usuário Comum',
            'email' => 'user@test.com',
            'document' => '12345678900',
            'type' => 'common',
            'password' => Hash::make('password'),
        ]);

        Wallet::create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        // Usuário lojista (payee)
        $merchant = User::create([
            'name' => 'Lojista',
            'email' => 'merchant@test.com',
            'document' => '98765432100',
            'type' => 'merchant',
            'password' => Hash::make('password'),
        ]);

        Wallet::create([
            'user_id' => $merchant->id,
            'balance' => 0.00,
        ]);
    }
}

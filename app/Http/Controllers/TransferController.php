<?php

namespace App\Http\Controllers;

use App\Services\TransferService;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function store(Request $request, TransferService $service)
    {
        $data = $request->validate([
            'value' => ['required', 'numeric', 'gt:0'],
            'payer' => ['required', 'integer', 'exists:users,id'],
            'payee' => ['required', 'integer', 'exists:users,id', 'different:payer'],
        ]);

        $transfer = $service->execute(
            $data['payer'],
            $data['payee'],
            (float) $data['value']
        );

        return response()->json($transfer, 201);
    }
}

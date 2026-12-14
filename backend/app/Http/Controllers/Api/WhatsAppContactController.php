<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppContactController
{
    public function __invoke(Request $request): JsonResponse
    {
        $contact = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'problem' => ['required', 'string', 'max:1000'],
            'website' => ['prohibited'],
        ]);

        $number = (string) config('services.whatsapp.contact_number');

        if (! preg_match('/\A[1-9][0-9]{7,14}\z/', $number)) {
            return response()->json(['message' => 'Contato temporariamente indisponível.'], 503);
        }

        $message = [
            'Olá, Ateliê Tech! Vim pelo site e gostaria de conversar sobre um projeto.',
            '',
            'Nome: '.$contact['name'],
        ];

        if (isset($contact['company'])) {
            $message[] = 'Empresa: '.$contact['company'];
        }

        $message[] = 'Problema principal: '.$contact['problem'];

        return response()->json([
            'url' => 'https://wa.me/'.$number.'?text='.rawurlencode(implode("\n", $message)),
        ])->header('Cache-Control', 'no-store');
    }
}

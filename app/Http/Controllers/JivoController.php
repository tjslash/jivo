<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class JivoController extends Controller
{
    public function handleWebhook(Request $request)
    {
        Log::channel('jivo')->info('Jivo Webhook', [
            'payload' => $request->all(),
            'headers' => $request->headers->all(),
            'ip' => $request->ip(),
        ]);
        
        return response()->json(['status' => 'ok']);
    }
}

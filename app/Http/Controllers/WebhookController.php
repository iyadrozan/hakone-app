<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(private readonly MidtransService $midtransService) {}

    public function midtrans(Request $request): JsonResponse
    {
        $this->midtransService->handleWebhook($request->all());

        return response()->json([
            'success' => true,
        ]);
    }
}

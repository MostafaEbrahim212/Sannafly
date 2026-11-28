<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Services\Saas\Billing\SaasBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SaasWebhookController extends Controller
{
    public function __construct(private readonly SaasBillingService $billing) {}

    public function handle(Request $request, string $driver): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Saas-Signature')
            ?? $request->header('X-Signature')
            ?? $request->header('Stripe-Signature');

        try {
            $payment = $this->billing->handleVerifiedWebhook(
                $driver,
                $request->all(),
                $rawBody,
                $signature
            );

            return response()->json([
                'ok' => true,
                'payment_id' => $payment->id,
                'status' => $payment->status,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 403);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\YooKassaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class YooKassaWebhookController extends Controller
{
    /**
     * Принять уведомление от ЮKassa о статусе платежа и обновить его в базе.
     * Маршрут исключён из CSRF-проверки (bootstrap/app.php).
     */
    public function handle(Request $request, YooKassaService $yooKassa): JsonResponse
    {
        try {
            $notification = $yooKassa->parseNotification($request->all());
        } catch (Throwable $exception) {
            Log::warning('YooKassa: некорректное уведомление', ['exception' => $exception]);

            return response()->json(['message' => 'Некорректное уведомление.'], 400);
        }

        $payment = $notification->getObject();
        $lead = Lead::where('payment_id', $payment->getId())->first();

        if ($lead === null) {
            Log::warning('YooKassa: уведомление по неизвестному платежу', [
                'payment_id' => $payment->getId(),
            ]);

            return response()->json(['message' => 'OK']);
        }

        $lead->update([
            'payment_status' => $payment->getStatus(),
        ]);

        return response()->json(['message' => 'OK']);
    }
}

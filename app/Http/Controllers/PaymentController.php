<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\YooKassaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    /**
     * Страница возврата с ЮKassa: показываем актуальный статус платежа,
     * если заявка найдена и ключи настроены.
     */
    public function success(Request $request, YooKassaService $yooKassa): View
    {
        $lead = Lead::find($request->integer('lead'));
        $status = $lead?->payment_status;

        if ($lead && $lead->payment_id && config('yookassa.shop_id')) {
            try {
                $fresh = $yooKassa->paymentStatus($lead->payment_id);
                $status = $fresh ?? $status;

                if ($fresh !== null) {
                    $lead->update(['payment_status' => $fresh]);
                }
            } catch (Throwable $exception) {
                Log::warning('YooKassa: не удалось получить статус платежа', [
                    'lead_id' => $lead->id,
                    'exception' => $exception,
                ]);
            }
        }

        return view('payment.success', ['status' => $status]);
    }

    /**
     * Страница отмены/ошибки оплаты.
     */
    public function fail(): View
    {
        return view('payment.fail');
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\LeadReceivedMail;
use App\Models\Lead;
use App\Services\YooKassaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LeadController extends Controller
{
    /**
     * Принять заявку с лендинга: сохранить в базу, отправить письмо,
     * а при выбранной сумме поддержки создать платёж в ЮKassa.
     */
    public function store(Request $request, YooKassaService $yooKassa): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'city' => ['nullable', 'string', 'max:255'],
            'support_amount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [
            'name.required' => 'Заполните имя.',
            'email.required' => 'Заполните e-mail.',
            'email.email' => 'Проверьте e-mail: похоже, в адресе опечатка.',
            'phone.required' => 'Заполните телефон.',
            'support_amount.integer' => 'Сумма поддержки должна быть целым числом.',
            'support_amount.min' => 'Сумма поддержки не может быть отрицательной.',
        ]);

        $lead = Lead::create([
            ...$validated,
            'support_amount' => $validated['support_amount'] ?? 0,
        ]);

        Mail::to(config('notifications.lead_emails'))->send(new LeadReceivedMail($lead));

        $amount = (int) $lead->support_amount;

        if ($amount > 0 && config('yookassa.shop_id')) {
            try {
                $confirmationUrl = $yooKassa->createPayment($lead, $amount);

                return response()->json([
                    'message' => 'Заявка принята! Перенаправляем на страницу оплаты…',
                    'confirmation_url' => $confirmationUrl,
                ]);
            } catch (Throwable $exception) {
                Log::error('YooKassa: не удалось создать платёж', [
                    'lead_id' => $lead->id,
                    'exception' => $exception,
                ]);

                return response()->json([
                    'message' => 'Не удалось создать платёж. Заявка сохранена — свяжемся с вами по почте.',
                ], 502);
            }
        }

        if ($amount > 0) {
            Log::warning('YooKassa: заявка с поддержкой без настроенных ключей', ['lead_id' => $lead->id]);
        }

        return response()->json([
            'message' => 'Заявка отправлена! Персональный файл придёт на почту в течение 24 часов.',
        ]);
    }
}

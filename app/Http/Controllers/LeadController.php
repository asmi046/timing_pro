<?php

namespace App\Http\Controllers;

use App\Mail\LeadReceivedMail;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class LeadController extends Controller
{
    /**
     * Принять заявку с лендинга: сохранить в базу и отправить уведомление на почту.
     */
    public function store(Request $request): JsonResponse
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

        return response()->json([
            'message' => 'Заявка отправлена! Персональный файл придёт на почту в течение 24 часов.',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Lead;
use RuntimeException;
use YooKassa\Client;
use YooKassa\Model\Notification\AbstractNotification;
use YooKassa\Model\Notification\NotificationFactory;
use YooKassa\Model\Payment\Confirmation\ConfirmationRedirect;

class YooKassaService
{
    protected ?Client $client = null;

    /**
     * Создать платёж в ЮKassa и вернуть ссылку для редиректа пользователя на оплату.
     */
    public function createPayment(Lead $lead, int $amount): string
    {
        $response = $this->client()->createPayment(
            [
                'amount' => [
                    'value' => number_format($amount, 2, '.', ''),
                    'currency' => 'RUB',
                ],
                'confirmation' => [
                    'type' => 'redirect',
                    'return_url' => url(config('yookassa.return_url')).'?lead='.$lead->id,
                ],
                'capture' => true,
                'description' => "Поддержка автора — заявка #{$lead->id} ({$lead->name})",
                'metadata' => ['lead_id' => $lead->id],
                'receipt' => [
                    'customer' => [
                        'email' => $lead->email,
                    ],
                    'tax_system_code' => config('yookassa.receipt_tax_system'),
                    'items' => [
                        [
                            'description' => 'Поддержка автора — Тайминг PRO',
                            'quantity' => '1.00',
                            'amount' => [
                                'value' => number_format($amount, 2, '.', ''),
                                'currency' => 'RUB',
                            ],
                            'vat_code' => config('yookassa.receipt_vat_code'),
                            'payment_subject' => 'another',
                            'payment_mode' => 'full_payment',
                        ],
                    ],
                ],
            ],
            (string) $lead->id,
        );

        $lead->update([
            'payment_id' => $response->getId(),
            'payment_status' => $response->getStatus(),
        ]);

        $confirmation = $response->getConfirmation();

        if (! $confirmation instanceof ConfirmationRedirect || ! $confirmation->getConfirmationUrl()) {
            throw new RuntimeException('ЮKassa не вернула ссылку на страницу оплаты.');
        }

        return $confirmation->getConfirmationUrl();
    }

    /**
     * Разобрать тело уведомления от ЮKassa в объект уведомления.
     *
     * @param  array<string, mixed>  $data
     */
    public function parseNotification(array $data): AbstractNotification
    {
        return (new NotificationFactory)->factory($data);
    }

    /**
     * Текущий статус платежа по его id (например, при возврате пользователя с оплаты).
     */
    public function paymentStatus(string $paymentId): ?string
    {
        return $this->client()->getPaymentInfo($paymentId)?->getStatus();
    }

    protected function client(): Client
    {
        if ($this->client === null) {
            $client = new Client;
            $client->setAuth(
                (string) config('yookassa.shop_id'),
                (string) config('yookassa.secret_key'),
            );
            $this->client = $client;
        }

        return $this->client;
    }
}

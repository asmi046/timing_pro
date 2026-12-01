<?php

use App\Models\Lead;
use App\Services\YooKassaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;

uses(RefreshDatabase::class);

test('при выбранной сумме создаётся платёж и возвращается ссылка на оплату', function () {
    Mail::fake();
    config(['yookassa.shop_id' => '123456', 'yookassa.secret_key' => 'secret']);

    $this->mock(YooKassaService::class, function (MockInterface $mock) {
        $mock->shouldReceive('createPayment')
            ->once()
            ->withArgs(fn (Lead $lead, int $amount) => $amount === 300)
            ->andReturnUsing(function (Lead $lead) {
                $lead->update(['payment_id' => '2b9d6f3a-0000-4222-8333-944455556666', 'payment_status' => 'pending']);

                return 'https://yoomoney.ru/checkout/2b9d6f3a-0000-4222-8333-944455556666';
            });
    });

    $response = $this->postJson(route('leads.store'), [
        'name' => 'Иван Петров',
        'email' => 'ivan@example.com',
        'phone' => '+7 900 000-00-00',
        'support_amount' => 300,
    ]);

    $response->assertOk()->assertJsonPath('confirmation_url', 'https://yoomoney.ru/checkout/2b9d6f3a-0000-4222-8333-944455556666');

    $this->assertDatabaseHas('leads', ['payment_id' => '2b9d6f3a-0000-4222-8333-944455556666', 'payment_status' => 'pending']);
});

test('при нулевой сумме платёж не создаётся', function () {
    Mail::fake();
    config(['yookassa.shop_id' => '123456']);

    $this->mock(YooKassaService::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('createPayment');
    });

    $response = $this->postJson(route('leads.store'), [
        'name' => 'Иван Петров',
        'email' => 'ivan@example.com',
        'phone' => '+7 900 000-00-00',
        'support_amount' => 0,
    ]);

    $response->assertOk()->assertJsonMissing(['confirmation_url']);
});

test('webhook ЮKassa обновляет статус платежа в базе', function () {
    $lead = Lead::factory()->create([
        'payment_id' => '2b9d6f3a-0000-4222-8333-944455556666',
        'payment_status' => 'pending',
        'support_amount' => 300,
    ]);

    $response = $this->postJson(route('yookassa.webhook'), [
        'type' => 'notification',
        'event' => 'payment.succeeded',
        'object' => [
            'id' => '2b9d6f3a-0000-4222-8333-944455556666',
            'status' => 'succeeded',
            'paid' => true,
            'amount' => ['value' => '300.00', 'currency' => 'RUB'],
            'recipient' => ['type' => 'bank_card', 'account_id' => '123456'],
            'created_at' => '2026-12-01T00:00:00.000Z',
        ],
    ]);

    $response->assertOk();

    expect($lead->refresh()->payment_status)->toBe('succeeded');
});

test('webhook по неизвестному платежу отвечает 200 и ничего не меняет', function () {
    $lead = Lead::factory()->create([
        'payment_id' => '2b9d6f3a-0000-4222-8333-944455556666',
        'payment_status' => 'pending',
    ]);

    $this->postJson(route('yookassa.webhook'), [
        'type' => 'notification',
        'event' => 'payment.canceled',
        'object' => [
            'id' => '2b9d6f3a-1111-4222-8333-944455556666',
            'status' => 'canceled',
            'paid' => false,
            'amount' => ['value' => '300.00', 'currency' => 'RUB'],
            'recipient' => ['type' => 'bank_card', 'account_id' => '123456'],
            'created_at' => '2026-12-01T00:00:00.000Z',
        ],
    ])->assertOk();

    expect($lead->refresh()->payment_status)->toBe('pending');
});

test('страницы возврата с оплаты отдаются', function () {
    $lead = Lead::factory()->create(['payment_status' => 'pending']);

    $this->get(route('payment.success', ['lead' => $lead->id]))->assertOk();
    $this->get(route('payment.fail'))->assertOk();
});

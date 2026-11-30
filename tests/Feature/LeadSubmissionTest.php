<?php

use App\Mail\LeadReceivedMail;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('заявка сохраняется в базу и уходит письмо', function () {
    Mail::fake();

    $response = $this->postJson(route('leads.store'), [
        'name' => 'Иван Петров',
        'email' => 'ivan@example.com',
        'phone' => '+7 900 000-00-00',
        'city' => 'Воронеж',
        'support_amount' => 300,
    ]);

    $response->assertOk()->assertJsonStructure(['message']);

    $this->assertDatabaseHas('leads', [
        'email' => 'ivan@example.com',
        'phone' => '+7 900 000-00-00',
        'support_amount' => 300,
        'payment_id' => null,
        'payment_status' => null,
    ]);

    Mail::assertSent(LeadReceivedMail::class, function (LeadReceivedMail $mail) {
        return $mail->lead->email === 'ivan@example.com'
            && collect(config('notifications.lead_emails'))->every(fn (string $email) => $mail->hasTo($email));
    });
});

test('сумма поддержки по умолчанию равна нулю', function () {
    Mail::fake();

    $this->postJson(route('leads.store'), [
        'name' => 'Иван Петров',
        'email' => 'ivan@example.com',
        'phone' => '+7 900 000-00-00',
    ])->assertOk();

    expect(Lead::sole()->support_amount)->toBe(0);
});

test('имя, e-mail и телефон обязательны', function (array $payload, string $field) {
    Mail::fake();

    $this->postJson(route('leads.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(Lead::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'без имени' => [['email' => 'ivan@example.com', 'phone' => '+79000000000'], 'name'],
    'без e-mail' => [['name' => 'Иван', 'phone' => '+79000000000'], 'email'],
    'некорректный e-mail' => [['name' => 'Иван', 'email' => 'not-an-email', 'phone' => '+79000000000'], 'email'],
    'без телефона' => [['name' => 'Иван', 'email' => 'ivan@example.com'], 'phone'],
    'отрицательная сумма' => [['name' => 'Иван', 'email' => 'ivan@example.com', 'phone' => '+79000000000', 'support_amount' => -100], 'support_amount'],
]);

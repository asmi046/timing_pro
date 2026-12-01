<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Настройки ЮKassa
    |--------------------------------------------------------------------------
    |
    | shopId и секретный ключ берутся из кабинета ЮKassa
    | (Разработчикам → Ключи API). Значения задаются в .env.
    |
    */
    'shop_id' => env('YOOKASSA_SHOP_ID'),

    'secret_key' => env('YOOKASSA_SECRET_KEY'),

    /*
    | Куда ЮKassa вернёт пользователя после оплаты (единый URL для всех исходов;
    | фактический статус платежа проверяется по API и/или приходит webhook'ом).
    */
    'return_url' => env('YOOKASSA_RETURN_URL', '/payment/success'),

    /*
    | Параметры фискального чека (54-ФЗ) — обязательны, если в кабинете ЮKassa
    | включена онлайн-касса. vat_code 1 — «без НДС»; tax_system 2 — УСН (доходы).
    | Коды: https://yookassa.ru/developers/payments/54fz/parameters-values
    */
    'receipt_vat_code' => env('YOOKASSA_RECEIPT_VAT_CODE', 1),

    'receipt_tax_system' => env('YOOKASSA_RECEIPT_TAX_SYSTEM', 2),
];

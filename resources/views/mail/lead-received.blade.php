<x-mail::message>
# Новая заявка с сайта Тайминг PRO

- **ФИО / Агентство:** {{ $lead->name }}
- **E-mail:** {{ $lead->email }}
- **Телефон:** {{ $lead->phone }}
- **Город:** {{ $lead->city ?: '—' }}
- **Поддержка автора:** {{ $lead->support_amount > 0 ? number_format($lead->support_amount, 0, '', ' ').' ₽' : 'без поддержки' }}
- **Дата заявки:** {{ $lead->created_at->format('d.m.Y H:i') }}

Спасибо,<br>
{{ config('app.name') }}
</x-mail::message>

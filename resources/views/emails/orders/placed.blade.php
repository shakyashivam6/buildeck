<x-mail::message>
# Order Confirmed

Hello {{ $customerName ?: 'Customer' }},

Your order **{{ $order->order_number }}** of **₹{{ number_format((float) $order->grand_total, 2) }}** has been placed successfully.

@if ($order->items->isNotEmpty())
<x-mail::table>
| Item | Qty | Total |
| :--- | :---: | ---: |
@foreach ($order->items as $item)
| {{ $item->product?->name ?? 'Item' }} | {{ $item->quantity }} {{ $item->uom?->code ?? '' }} | ₹{{ number_format((float) ($item->total ?? $item->price * $item->quantity), 2) }} |
@endforeach
</x-mail::table>
@endif

Thank you for shopping with us!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
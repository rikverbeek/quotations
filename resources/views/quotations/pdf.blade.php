{{--
  Quotation rendering template.

  Phase 0: returned as text/html by GET /api/quotations/{uuid}/pdf so the
  endpoint is functional end-to-end without a PDF binary dependency.
  Phase 1: render this same template via spatie/laravel-pdf to produce a
  real PDF binary; no controller change required.
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->uuid }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #222; margin: 2em; }
        h1 { font-size: 18px; margin: 0 0 0.5em; }
        table { border-collapse: collapse; width: 100%; margin-top: 1em; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        .meta td { border: none; padding: 2px 6px; }
        .totals td { font-weight: bold; }
    </style>
</head>
<body>
    <h1>Quotation {{ $quotation->uuid }}</h1>

    <table class="meta">
        <tr><td>Status</td><td>{{ $quotation->status }}</td></tr>
        <tr><td>Created</td><td>{{ optional($quotation->created_at)->toDateString() }}</td></tr>
        <tr><td>Expires</td><td>{{ optional($quotation->expires_at)->toDateString() ?? '—' }}</td></tr>
        @if ($quotation->contact)
            <tr><td>Contact</td><td>{{ $quotation->contact->email_address }}</td></tr>
            @if ($quotation->contact->company_name)
                <tr><td>Company</td><td>{{ $quotation->contact->company_name }}</td></tr>
            @endif
        @endif
    </table>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Discount</th>
                <th>Comment</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quotation->products as $line)
                <tr>
                    <td>
                        {{ $line->product_name ?? ('#' . $line->product_id) }}
                        @if ($line->product_model)
                            <br><small>{{ $line->product_model }}</small>
                        @endif
                    </td>
                    <td>{{ $line->quantity }}</td>
                    <td>{{ $line->price }}</td>
                    <td>{{ $line->discount_percent }}%</td>
                    <td>{{ $line->comment }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td>{{ $quotation->subtotal }}</td></tr>
        <tr><td>Tax</td><td>{{ $quotation->tax_total }}</td></tr>
        <tr><td>Grand total</td><td>{{ $quotation->grand_total }}</td></tr>
    </table>

    @if ($quotation->note)
        <p><strong>Note:</strong> {{ $quotation->note }}</p>
    @endif
</body>
</html>

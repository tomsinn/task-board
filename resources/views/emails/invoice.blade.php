@php
    /** @var \App\Models\Invoice $invoice */
    /** @var string|null $customMessage */
    $currency = $invoice->client->currency ?? 'USD';

    $total = $currency . ' ' . number_format($invoice->total_cents / 100, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Invoice {{ $invoice->invoice_number }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f4f5; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #27272a;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; padding: 32px;">
        <p style="margin: 0 0 16px;">Hi {{ $invoice->client->name }},</p>
        <p style="margin: 0 0 16px;">
            Invoice <strong>{{ $invoice->invoice_number }}</strong> from {{ $invoice->team->name }} is attached as a PDF.
        </p>
        @if ($customMessage !== null && trim($customMessage) !== '')
            <p style="margin: 0 0 16px;">{{ $customMessage }}</p>
        @endif
        <table cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse; margin: 0 0 16px; font-size: 13px;">
            <tr>
                <td style="padding: 6px 0; color: #71717a;">Invoice number</td>
                <td style="padding: 6px 0; text-align: right; font-weight: bold;">{{ $invoice->invoice_number }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #71717a;">Issued</td>
                <td style="padding: 6px 0; text-align: right;">{{ $invoice->issue_date->format('M j, Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #71717a;">Due</td>
                <td style="padding: 6px 0; text-align: right;">{{ $invoice->due_date->format('M j, Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #71717a; border-top: 1px solid #e4e4e7;">Amount due</td>
                <td style="padding: 6px 0; text-align: right; font-weight: bold; border-top: 1px solid #e4e4e7;">{{ $total }}</td>
            </tr>
        </table>
        <p style="margin: 0;">
            Thanks,<br/>
            {{ $invoice->team->name }}
        </p>
    </div>
</body>
</html>
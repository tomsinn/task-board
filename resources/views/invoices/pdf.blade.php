@php
    /** @var \App\Models\Invoice $invoice */
    $currency = $invoice->client->currency ?? 'USD';

    $symbol = match ($currency) {
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        default => $currency . ' ',
    };

    $money = fn (int $cents): string => $symbol . number_format($cents / 100, 2);

    $formatDuration = function (int $minutes): string {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => $rest . 'm',
            $rest === 0 => $hours . 'h',
            default => $hours . 'h ' . $rest . 'm',
        };
    };

    $taxPercent = rtrim(rtrim(number_format($invoice->tax_rate_bps / 100, 2), '0'), '.');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #27272a;
        }

        .muted {
            color: #71717a;
        }

        .team-name {
            font-size: 16px;
            font-weight: bold;
        }

        .doc-title {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .section-label {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #71717a;
            text-transform: uppercase;
            padding-bottom: 4px;
        }

        table {
            border-collapse: collapse;
        }

        .items th {
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #71717a;
            border-bottom: 1px solid #d4d4d8;
            padding: 6px 4px;
        }

        .items th.num {
            text-align: right;
        }

        .items td {
            padding: 6px 4px;
            border-bottom: 1px solid #e4e4e7;
        }

        .num {
            text-align: right;
        }

        .totals td {
            padding: 3px 4px;
        }

        .grand-total {
            font-weight: bold;
            font-size: 12px;
            border-top: 1px solid #d4d4d8;
        }

        .status-badge {
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td width="55%" valign="top">
                <div class="team-name">{{ $invoice->team->name }}</div>
                <div class="doc-title" style="padding-top: 12px;">INVOICE</div>
            </td>
            <td width="45%" valign="top" align="right">
                <div style="font-size: 13px; font-weight: bold;">{{ $invoice->invoice_number }}</div>
                <div class="status-badge muted" style="padding-top: 4px;">{{ $invoice->status->label() }}</div>
                <div class="muted" style="padding-top: 8px;">Issued: {{ $invoice->issue_date->format('M j, Y') }}</div>
                <div class="muted">Due: {{ $invoice->due_date->format('M j, Y') }}</div>
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td height="24"></td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td width="55%" valign="top">
                <div class="section-label">Bill to</div>
                <div style="font-weight: bold;">{{ $invoice->client->name }}</div>
                @if ($invoice->client->company_name !== null)
                    <div class="muted">{{ $invoice->client->company_name }}</div>
                @endif
                @if ($invoice->client->email !== null)
                    <div class="muted">{{ $invoice->client->email }}</div>
                @endif
                @if ($invoice->client->address !== null)
                    <div class="muted">{{ $invoice->client->address }}</div>
                @endif
            </td>
            <td width="45%" valign="top" align="right">
                @if ($invoice->project !== null)
                    <div class="section-label">Project</div>
                    <div>{{ $invoice->project->key }} — {{ $invoice->project->name }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td height="24"></td>
        </tr>
    </table>

    <table class="items" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <th>Description</th>
            <th width="15%" class="num">Time</th>
            <th width="20%" class="num">Rate</th>
            <th width="20%" class="num">Amount</th>
        </tr>
        @forelse ($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="num">{{ $formatDuration((int) $item->quantity_minutes) }}</td>
                <td class="num">{{ $money((int) $item->unit_rate_cents) }}/h</td>
                <td class="num">{{ $money((int) $item->amount_cents) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="muted">No billable line items.</td>
            </tr>
        @endforelse
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td width="60%"></td>
            <td width="40%" valign="top">
                <table class="totals" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td class="muted">Subtotal</td>
                        <td class="num">{{ $money((int) $invoice->subtotal_cents) }}</td>
                    </tr>
                    <tr>
                        <td class="muted">Tax ({{ $taxPercent }}%)</td>
                        <td class="num">{{ $money((int) $invoice->tax_cents) }}</td>
                    </tr>
                    <tr>
                        <td class="grand-total">Total</td>
                        <td class="num grand-total">{{ $money((int) $invoice->total_cents) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($invoice->notes !== null && trim($invoice->notes) !== '')
        <table width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td height="24"></td>
            </tr>
        </table>

        <table width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td>
                    <div class="section-label">Notes</div>
                    <div class="muted">{{ $invoice->notes }}</div>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
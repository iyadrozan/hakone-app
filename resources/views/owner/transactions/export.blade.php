<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $transaction->invoice_number }} - Hakone</title>
    <style>
        :root {
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Instrument Sans", "Segoe UI", sans-serif;
            color: #0f172a;
            background: #f8fafc;
        }

        .page {
            max-width: 960px;
            margin: 0 auto;
            padding: 40px 24px 56px;
        }

        .toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 24px;
        }

        .print-button {
            appearance: none;
            border: 0;
            border-radius: 999px;
            background: #0ea5e9;
            color: white;
            font-size: 14px;
            font-weight: 600;
            padding: 12px 18px;
            cursor: pointer;
        }

        .sheet {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.08);
        }

        .hero {
            padding: 28px 32px;
            background: linear-gradient(135deg, #e0f2fe 0%, #f8fafc 100%);
            border-bottom: 1px solid #e2e8f0;
        }

        .eyebrow {
            margin: 0 0 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: #0284c7;
        }

        .title-row {
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
        }

        .title {
            margin: 0;
            font-size: 34px;
            line-height: 1.1;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 700;
        }

        .badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .badge.paid {
            background: #dcfce7;
            color: #166534;
        }

        .badge.overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.cancelled {
            background: #e2e8f0;
            color: #334155;
        }

        .subtitle {
            margin: 12px 0 0;
            color: #475569;
            font-size: 14px;
        }

        .section {
            padding: 32px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .panel {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 18px 20px;
            min-height: 110px;
        }

        .label {
            margin: 0 0 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .value {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
        }

        .muted {
            margin-top: 6px;
            color: #64748b;
            font-size: 14px;
        }

        .note {
            margin-top: 20px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 20px;
            color: #475569;
            font-size: 14px;
            line-height: 1.7;
        }

        .footer {
            margin-top: 28px;
            color: #94a3b8;
            font-size: 12px;
        }

        @media print {
            body {
                background: white;
            }

            .page {
                max-width: none;
                padding: 0;
            }

            .toolbar {
                display: none;
            }

            .sheet {
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
<div class="page">
    <div class="toolbar">
        <button class="print-button" onclick="window.print()">Unduh PDF</button>
    </div>

    @php
        $statusLabel = match ($transaction->status) {
            \App\Models\Transaction::STATUS_PENDING => 'Belum Dibayar',
            \App\Models\Transaction::STATUS_PAID => 'Lunas',
            \App\Models\Transaction::STATUS_OVERDUE => 'Terlambat',
            \App\Models\Transaction::STATUS_CANCELLED => 'Dibatalkan',
        };
    @endphp

    <div class="sheet">
        <div class="hero">
            <p class="eyebrow">Invoice Hakone</p>
            <div class="title-row">
                <h1 class="title">{{ $transaction->invoice_number }}</h1>
                <span class="badge {{ $transaction->status }}">{{ $statusLabel }}</span>
            </div>
            <p class="subtitle">
                Periode {{ \Illuminate\Support\Carbon::create($transaction->year, $transaction->month, 1)->translatedFormat('F Y') }}
            </p>
        </div>

        <div class="section">
            <div class="grid">
                <div class="panel">
                    <p class="label">Property</p>
                    <p class="value">{{ $transaction->property?->name ?? $property->name }}</p>
                    <p class="muted">Unit {{ $transaction->unit?->name ?? '-' }}{{ $transaction->unit?->type ? ' • '.$transaction->unit->type : '' }}</p>
                </div>

                <div class="panel">
                    <p class="label">Penyewa</p>
                    <p class="value">{{ $transaction->renter?->user?->name ?? '-' }}</p>
                    <p class="muted">{{ $transaction->renter?->user?->email ?? '-' }}</p>
                </div>

                <div class="panel">
                    <p class="label">Jumlah</p>
                    <p class="value">{{ $transaction->amount_formatted }}</p>
                    <p class="muted">Jatuh tempo {{ $transaction->due_date?->translatedFormat('d F Y') ?? '-' }}</p>
                </div>

                <div class="panel">
                    <p class="label">Pembayaran</p>
                    <p class="value">{{ $transaction->payment_method ?: '-' }}</p>
                    <p class="muted">Dibayar pada {{ $transaction->paid_at?->translatedFormat('d F Y H:i') ?? '-' }}</p>
                </div>

                <div class="panel">
                    <p class="label">Midtrans Order ID</p>
                    <p class="value">{{ $transaction->midtrans_order_id ?: '-' }}</p>
                    <p class="muted">Transaction ID {{ $transaction->midtrans_transaction_id ?: '-' }}</p>
                </div>

                <div class="panel">
                    <p class="label">Status Tagihan</p>
                    <p class="value">{{ $statusLabel }}</p>
                    <p class="muted">Dibuat {{ $transaction->created_at?->translatedFormat('d F Y H:i') ?? '-' }}</p>
                </div>
            </div>

            <div class="note">
                <strong>Catatan:</strong><br>
                {{ $transaction->notes ?: 'Tidak ada catatan tambahan untuk invoice ini.' }}
            </div>

            <p class="footer">
                Dokumen ini dibuat dari Hakone dan dioptimalkan untuk disimpan sebagai PDF dari browser.
            </p>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', () => {
        if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
            window.print()
        }
    })
</script>
</body>
</html>

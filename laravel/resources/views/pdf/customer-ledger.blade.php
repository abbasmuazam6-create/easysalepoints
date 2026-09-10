<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Customer Ledger - {{ $customer->name }}</title>
    <style>
        /* Professional Ledger Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #fff;
            padding: 30px 35px;
            color: #1a1a2e;
            font-size: 12px;
            line-height: 1.5;
        }

        /* Header Section */
        .ledger-header {
            border-bottom: 3px solid #1a1a2e;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .shop-logo {
            max-height: 70px;
            max-width: 70px;
            object-fit: contain;
        }

        .shop-info h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .shop-info .address {
            font-size: 12px;
            color: #4a4a6a;
            margin-top: 2px;
        }

        .shop-info .contact {
            font-size: 11px;
            color: #6a6a8a;
            margin-top: 2px;
        }

        .header-right {
            text-align: right;
        }

        .header-right .title {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a2e;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-right .sub-title {
            font-size: 12px;
            color: #4a4a6a;
        }

        .header-right .date-time {
            font-size: 11px;
            color: #6a6a8a;
            margin-top: 4px;
        }

        /* Customer Info Section */
        .customer-info {
            background: #f8f9fc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }

        .customer-info .label {
            font-weight: 600;
            color: #4a4a6a;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .customer-info .value {
            font-weight: 500;
            color: #1a1a2e;
            font-size: 13px;
        }

        .customer-info table {
            width: 100%;
            border-collapse: collapse;
        }

        .customer-info td {
            padding: 4px 8px;
            vertical-align: top;
        }

        .customer-info .col-label {
            width: 100px;
        }

        .customer-info .col-value {
            width: 200px;
        }

        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .summary-card {
            background: #f8f9fc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 14px;
            text-align: center;
        }

        .summary-card .card-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #6a6a8a;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .summary-card .card-value {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a2e;
            margin-top: 2px;
        }

        .summary-card .card-value.positive {
            color: #059669;
        }

        .summary-card .card-value.negative {
            color: #dc2626;
        }

        /* Table Styles */
        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-top: 5px;
        }

        .ledger-table thead th {
            background: #1a1a2e;
            color: #ffffff;
            padding: 10px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid #1a1a2e;
        }

        .ledger-table thead th.text-right {
            text-align: right;
        }

        .ledger-table thead th.text-center {
            text-align: center;
        }

        .ledger-table tbody td {
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .ledger-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        .ledger-table tbody tr:hover {
            background: #f1f5f9;
        }

        .ledger-table .text-right {
            text-align: right;
        }

        .ledger-table .text-center {
            text-align: center;
        }

        .ledger-table .text-left {
            text-align: left;
        }

        .ledger-table .amount {
            font-weight: 500;
            font-variant-numeric: tabular-nums;
        }

        .ledger-table .debit {
            color: #059669;
        }

        .ledger-table .credit {
            color: #dc2626;
        }

        .ledger-table .balance {
            font-weight: 600;
            color: #1a1a2e;
        }

        .ledger-table .type-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .ledger-table .type-badge.sale {
            background: #dbeafe;
            color: #1e40af;
        }

        .ledger-table .type-badge.payment {
            background: #dcfce7;
            color: #166534;
        }

        /* Table Footer */
        .ledger-table tfoot tr {
            background: #f1f5f9 !important;
        }

        .ledger-table tfoot td {
            padding: 10px 12px;
            border: 1px solid #1a1a2e;
            font-weight: 700;
            font-size: 12px;
        }

        .ledger-table tfoot .grand-total {
            background: #1a1a2e;
            color: #ffffff;
        }

        .ledger-table tfoot .grand-total td {
            border-color: #1a1a2e;
        }

        /* Notes Section */
        .notes-section {
            margin-top: 15px;
            padding: 12px 16px;
            background: #f8f9fc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .notes-section .notes-label {
            font-weight: 600;
            color: #4a4a6a;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .notes-section .notes-content {
            font-size: 12px;
            color: #4a4a6a;
            margin-top: 2px;
        }

        /* Footer */
        .ledger-footer {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #6a6a8a;
        }

        .ledger-footer .footer-left {
            text-align: left;
        }

        .ledger-footer .footer-right {
            text-align: right;
        }

        /* Print Styles */
        @media print {
            body {
                padding: 20px;
                background: #fff;
            }

            .ledger-table tbody tr:hover {
                background: #fafbfc;
            }

            .ledger-table thead th {
                background: #1a1a2e !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .ledger-table tfoot .grand-total {
                background: #1a1a2e !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .ledger-table .type-badge.sale,
            .ledger-table .type-badge.payment {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .summary-card {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .customer-info {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .notes-section {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .ledger-header {
                flex-direction: column;
                text-align: center;
            }

            .header-left {
                flex-direction: column;
            }

            .summary-cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .customer-info table {
                font-size: 11px;
            }

            .ledger-table {
                font-size: 11px;
            }

            .ledger-table thead th,
            .ledger-table tbody td {
                padding: 5px 8px;
            }
        }
    </style>
</head>
<body>

    <!-- ============================================================ -->
    <!-- HEADER -->
    <!-- ============================================================ -->
    <div class="ledger-header">
        <div class="header-left">
            @if($shop->logo)
                <img src="{{ asset('storage/' . $shop->logo) }}" alt="{{ $shop->name }}" class="shop-logo">
            @endif
            <div class="shop-info">
                <h1>{{ $shop->name }}</h1>
                <div class="address">{{ $shop->address ?? 'No address provided' }}</div>
                <div class="contact">
                    @if($shop->phone) Phone: {{ $shop->phone }} @endif
                    @if($shop->email) | Email: {{ $shop->email }} @endif
                    @if($shop->tax_number) | Tax ID: {{ $shop->tax_number }} @endif
                </div>
            </div>
        </div>
        <div class="header-right">
            <div class="title">Customer Ledger</div>
            <div class="sub-title">Statement of Account</div>
            <div class="date-time">Generated: {{ now()->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- CUSTOMER INFO -->
    <!-- ============================================================ -->
    <div class="customer-info">
        <table>
            <tr>
                <td class="col-label"><span class="label">Customer</span></td>
                <td class="col-value"><span class="value">{{ $customer->name }}</span></td>
                <td class="col-label"><span class="label">Phone</span></td>
                <td class="col-value"><span class="value">{{ $customer->phone ?? '-' }}</span></td>
            </tr>
            <tr>
                <td class="col-label"><span class="label">Email</span></td>
                <td class="col-value"><span class="value">{{ $customer->email ?? '-' }}</span></td>
                <td class="col-label"><span class="label">Address</span></td>
                <td class="col-value"><span class="value">{{ $customer->address ?? '-' }}</span></td>
            </tr>
            <tr>
                <td class="col-label"><span class="label">Customer Type</span></td>
                <td class="col-value"><span class="value">{{ ucfirst($customer->customer_type ?? 'Retail') }}</span></td>
                <td class="col-label"><span class="label">Opening Balance</span></td>
                <td class="col-value"><span class="value">Rs {{ number_format($summary['opening_balance'] ?? 0, 2) }}</span></td>
            </tr>
        </table>
    </div>

    <!-- ============================================================ -->
    <!-- SUMMARY CARDS -->
    <!-- ============================================================ -->
    <div class="summary-cards">
        <div class="summary-card">
            <div class="card-label">Opening Balance</div>
            <div class="card-value">Rs {{ number_format($summary['opening_balance'] ?? 0, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="card-label">Total Sales</div>
            <div class="card-value positive">Rs {{ number_format($summary['total_sales'] ?? 0, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="card-label">Total Payments</div>
            <div class="card-value">Rs {{ number_format($summary['total_payments'] ?? 0, 2) }}</div>
        </div>
        <div class="summary-card">
            <div class="card-label">Current Balance</div>
            <div class="card-value {{ ($summary['current_balance'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                Rs {{ number_format($summary['current_balance'] ?? 0, 2) }}
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- LEDGER TABLE -->
    <!-- ============================================================ -->
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width:12%;">Date</th>
                <th style="width:8%;" class="text-center">Type</th>
                <th style="width:18%;">Reference</th>
                <th style="width:20%;" class="text-left">Description</th>
                <th style="width:14%;" class="text-right">Debit (Rs)</th>
                <th style="width:14%;" class="text-right">Credit (Rs)</th>
                <th style="width:14%;" class="text-right">Balance (Rs)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ledger as $entry)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}</td>
                    <td class="text-center">
                        <span class="type-badge {{ strtolower($entry['type']) === 'sale' ? 'sale' : 'payment' }}">
                            {{ $entry['type'] }}
                        </span>
                    </td>
                    <td>{{ $entry['reference'] }}</td>
                    <td>{{ $entry['notes'] ?? '-' }}</td>
                    <td class="text-right amount debit">
                        {{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}
                    </td>
                    <td class="text-right amount credit">
                        {{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}
                    </td>
                    <td class="text-right balance">
                        Rs {{ number_format($entry['balance'], 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 30px; color: #6a6a8a;">
                        No transactions found for this customer.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right"><strong>Totals</strong></td>
                <td class="text-right"><strong>Rs {{ number_format($summary['total_sales'] ?? 0, 2) }}</strong></td>
                <td class="text-right"><strong>Rs {{ number_format($summary['total_payments'] ?? 0, 2) }}</strong></td>
                <td class="text-right"><strong>Rs {{ number_format($summary['current_balance'] ?? 0, 2) }}</strong></td>
            </tr>
            <tr class="grand-total">
                <td colspan="6" class="text-right"><strong>Net Balance</strong></td>
                <td class="text-right"><strong>Rs {{ number_format($summary['current_balance'] ?? 0, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <!-- ============================================================ -->
    <!-- NOTES -->
    <!-- ============================================================ -->
    @if($customer->notes)
        <div class="notes-section">
            <div class="notes-label">Notes</div>
            <div class="notes-content">{{ $customer->notes }}</div>
        </div>
    @endif

    <!-- ============================================================ -->
    <!-- FOOTER -->
    <!-- ============================================================ -->
    <div class="ledger-footer">
        <div class="footer-left">
            <p>Generated by: {{ auth()->user()->name ?? 'System' }}</p>
            <p>This is a computer-generated document. No signature required.</p>
        </div>
        <div class="footer-right">
            <p>Page 1 of 1</p>
            <p>Printed: {{ now()->format('d M Y, h:i A') }}</p>
        </div>
    </div>

</body>
</html>
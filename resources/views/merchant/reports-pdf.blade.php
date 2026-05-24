<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report - {{ $merchant->business_name ?? $merchant->name }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #6366f1;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            color: #1f2937;
        }
        .header p {
            margin: 5px 0 0;
            color: #6b7280;
            font-size: 11px;
        }
        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 25px;
        }
        .stat-box {
            display: table-cell;
            width: 25%;
            padding: 10px;
            text-align: center;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        .stat-box .label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .stat-box .value {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #1f2937;
            margin: 20px 0 10px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            background: #f3f4f6;
            padding: 8px 10px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        table td {
            padding: 8px 10px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 11px;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $merchant->business_name ?? $merchant->name }} - Report</h1>
        <p>Period: {{ $periodLabel }} | Generated: {{ $generatedAt }}</p>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid">
        <div class="stat-box">
            <div class="label">Total Revenue</div>
            <div class="value">₦{{ number_format($totalRevenue, 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Total Fees</div>
            <div class="value">₦{{ number_format($totalFees, 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Net Revenue</div>
            <div class="value">₦{{ number_format($netRevenue, 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Success Rate</div>
            <div class="value">{{ $successRate }}%</div>
        </div>
    </div>

    <p style="font-size: 11px; color: #6b7280;">Total Transactions: {{ number_format($totalTransactions) }}</p>

    <!-- Channel Breakdown -->
    @if($providerBreakdown->isNotEmpty())
    <div class="section-title">Channel Breakdown</div>
    <table>
        <thead>
            <tr>
                <th>Channel</th>
                <th class="text-right">Transactions</th>
                <th class="text-right">Total Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($providerBreakdown as $provider)
            <tr>
                <td>Bridgenetic</td>
                <td class="text-right">{{ number_format($provider->count) }}</td>
                <td class="text-right">₦{{ number_format($provider->total_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- Top Customers -->
    @if($topCustomers->isNotEmpty())
    <div class="section-title">Top Customers</div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Customer</th>
                <th class="text-right">Total Deposits</th>
                <th class="text-right">Transactions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($topCustomers as $index => $customer)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $customer->customer_name }}</td>
                <td class="text-right">₦{{ number_format($customer->total_deposits, 2) }}</td>
                <td class="text-right">{{ number_format($customer->transaction_count) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">
        This report was automatically generated by Bridgenetic Payment Gateway.
    </div>
</body>
</html>

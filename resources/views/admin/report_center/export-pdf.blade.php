<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report Center</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 6px; }
        .meta { margin-bottom: 14px; color: #555; }
        .cards { width: 100%; margin-bottom: 16px; }
        .cards td { width: 33%; padding: 8px; border: 1px solid #ddd; }
        .cards strong { display: block; font-size: 16px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; }
        table.data th { background: #f3f3f3; }
        h2 { font-size: 13px; margin: 16px 0 6px; }
    </style>
</head>
<body>
    <h1>Report Center</h1>
    <div class="meta">
        Period: <strong>{{ $periodLabel }}</strong> |
        Agent: <strong>{{ $agentLabel }}</strong> |
        Generated: {{ $generatedAt }}
    </div>

    <table class="cards">
        <tr>
            <td>Total assigned<strong>{{ $summary['total'] }}</strong></td>
            <td>Profile filled<strong>{{ $summary['filled'] }}</strong></td>
            <td>Profile pending<strong>{{ $summary['pending'] }}</strong></td>
        </tr>
    </table>

    <h2>Agent-wise summary</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Agent</th>
                <th>Unique Code</th>
                <th>Assigned</th>
                <th>Filled</th>
                <th>Pending</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($agentSummary as $agent)
                <tr>
                    <td>{{ $agent['agent_name'] }}</td>
                    <td>{{ $agent['agent_code'] }}</td>
                    <td>{{ $agent['total'] }}</td>
                    <td>{{ $agent['filled'] }}</td>
                    <td>{{ $agent['pending'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No assignments in this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Customer listing</h2>
    <table class="data">
        <thead>
            <tr>
                <th>#</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Agent</th>
                <th>Code</th>
                <th>Assigned At</th>
                <th>Profile %</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['customer_name'] }}</td>
                    <td>{{ $row['customer_email'] }}</td>
                    <td>{{ $row['agent_name'] }}</td>
                    <td>{{ $row['agent_code'] }}</td>
                    <td>{{ $row['assigned_at'] }}</td>
                    <td>{{ $row['profile_percent'] }}%</td>
                    <td>{{ $row['status'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No customers found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

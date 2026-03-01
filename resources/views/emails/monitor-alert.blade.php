<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Monitor Alert</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }
        .status-down {
            color: #dc3545;
        }
        .status-up {
            color: #28a745;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 18px;
            margin: 10px 0;
        }
        .status-badge.down {
            background-color: #dc3545;
            color: white;
        }
        .status-badge.up {
            background-color: #28a745;
            color: white;
        }
        .details {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .details table {
            width: 100%;
        }
        .details td {
            padding: 8px 0;
        }
        .details td:first-child {
            font-weight: 600;
            width: 120px;
            color: #666;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #666;
            font-size: 14px;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
        .error-message {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Site Monitor</h1>
            @if($type === 'down')
                <div class="status-badge down">🚨 MONITOR DOWN</div>
            @else
                <div class="status-badge up">✅ MONITOR RECOVERED</div>
            @endif
        </div>

        <h2 class="{{ $type === 'down' ? 'status-down' : 'status-up' }}">
            {{ $monitor->name }}
        </h2>

        <div class="details">
            <table>
                <tr>
                    <td>Monitor URL:</td>
                    <td><a href="{{ $monitor->url }}">{{ $monitor->url }}</a></td>
                </tr>
                <tr>
                    <td>Status:</td>
                    <td class="{{ $type === 'down' ? 'status-down' : 'status-up' }}">
                        <strong>{{ strtoupper($type) }}</strong>
                    </td>
                </tr>
                <tr>
                    <td>Time:</td>
                    <td>{{ now()->toDateTimeString() }}</td>
                </tr>
                @if($type === 'up' && $duration)
                    <tr>
                        <td>Downtime:</td>
                        <td>{{ $duration }} minutes</td>
                    </tr>
                @endif
            </table>
        </div>

        @if($type === 'down' && $incident->description)
            <div class="error-message">
                <strong>Error Details:</strong><br>
                {{ $incident->description }}
            </div>
        @endif

        <div style="text-align: center;">
            <a href="{{ config('app.url') }}/dashboard/monitors/{{ $monitor->id }}" class="button">
                View in Dashboard
            </a>
        </div>

        <div class="footer">
            <p>You're receiving this alert because you're subscribed to notifications for {{ $monitor->name }}.</p>
            <p>
                <a href="{{ config('app.url') }}/dashboard/notifications">Manage Notifications</a> |
                <a href="{{ $monitor->organization->statusPage?->url() ?? config('app.url') }}">Status Page</a>
            </p>
            <p style="margin-top: 20px; font-size: 12px; color: #999;">
                Sent by Site Monitor ({{ config('app.url') }})
            </p>
        </div>
    </div>
</body>
</html>

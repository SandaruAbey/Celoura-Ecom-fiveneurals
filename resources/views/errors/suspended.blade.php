<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ brand()->siteName() }} | Account Suspended</title>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F7F7F8;
            color: #17171A;
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, sans-serif;
            padding: 24px;
        }
        .card {
            max-width: 480px;
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #EBEBED;
            border-radius: 16px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 12px 32px rgba(23, 23, 26, 0.06);
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #FEE2E2;
            color: #DC2626;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 14px;
        }
        h1 { margin: 0 0 10px; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; }
        p { margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #52525B; }
        .meta { font-size: 12px; color: #71717A; padding-top: 16px; border-top: 1px solid #EBEBED; }
        a { color: {{ brand()->accentColor() }}; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Subscription Suspended</span>
        <h1>{{ brand()->siteName() }} is temporarily unavailable</h1>
        <p>
            {{ $plan->suspension_message ?: 'This store subscription is currently suspended pending payment update. Please contact FiveNeurals to reactivate your service.' }}
        </p>
        <div class="meta">
            Plan: <strong>{{ $plan->plan_name }}</strong> · Powered by <a href="https://www.fiveneurals.com/" target="_blank" rel="noopener">FiveNeurals</a>
        </div>
    </div>
</body>
</html>

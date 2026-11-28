<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Restricted</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            max-width: 540px;
            width: 100%;
            background: #1e293b;
            padding: 40px 32px;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
            text-align: center;
            border: 1px solid rgba(148, 163, 184, 0.15);
        }
        .icon {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #ef4444;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 700;
            color: #fff;
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.35);
        }
        h1 {
            margin: 0 0 12px;
            font-size: 26px;
            font-weight: 600;
            color: #f8fafc;
        }
        p {
            color: #cbd5e1;
            line-height: 1.65;
            margin: 10px 0;
            font-size: 15px;
        }
        .muted {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 28px;
            border-top: 1px solid rgba(148, 163, 184, 0.15);
            padding-top: 18px;
        }
        code {
            background: rgba(255, 255, 255, 0.08);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 13px;
            font-family: "SF Mono", Menlo, Monaco, Consolas, monospace;
            color: #f1f5f9;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">!</div>
        <h1>Access Restricted</h1>
        @if(($reason ?? '') === 'device')
            <p>This application can only be used from <strong>company computers</strong>.</p>
            <p>Mobile phones are not allowed. Please use your office desktop or laptop.</p>
        @else
            <p>This application can only be accessed from inside the <strong>company network</strong>.</p>
            <p>Please connect to the office network and try again.</p>
        @endif
        <p class="muted">
            If you believe this is an error, please contact IT support.<br>
            Your IP: <code>{{ $ip ?? request()->ip() }}</code>
        </p>
    </div>
</body>
</html>

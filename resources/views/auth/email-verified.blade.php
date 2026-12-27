<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email verified · {{ config('app.name', 'StayEasy') }}</title>
    <style>
        body { margin:0; min-height:100vh; display:grid; place-items:center; padding:24px; background:#f5f2e9; color:#25342d; font-family:Arial,sans-serif; }
        main { width:min(520px,100%); padding:40px; border:1px solid #dce1d8; background:#fffefa; text-align:center; }
        h1 { color:#183b31; font:normal 36px Georgia,serif; }
        p { color:#66756c; line-height:1.6; }
        a { display:inline-block; margin-top:18px; padding:13px 18px; background:#183b31; color:#fff; text-decoration:none; }
    </style>
</head>
<body>
    <main>
        <h1>Email verified</h1>
        <p>Your customer account is ready to book. Return to the hotel site and continue with your selected service.</p>
        <a href="{{ $frontendUrl }}">Return to the hotel website</a>
    </main>
</body>
</html>

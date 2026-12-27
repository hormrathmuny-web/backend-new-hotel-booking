<div>
    <!-- Always remember that you are absolutely unique. Just like everyone else. - Margaret Mead -->
</div>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Property owner sign in · {{ config('app.name', 'StayEasy') }}</title>
    <style>
        :root { color-scheme:light; --cream:#f5f2e9; --paper:#fffefa; --green:#183b31; --muted:#66756c; --line:#dce1d8; --red:#a43d35; }
        * { box-sizing:border-box; } body { min-height:100vh; margin:0; display:grid; grid-template-columns:1fr 1fr; background:var(--cream); color:#25342d; font-family:Arial,sans-serif; }
        .intro { display:flex; flex-direction:column; justify-content:center; padding:clamp(36px,9vw,128px); background:var(--green); color:#f8f5eb; }
        .brand { margin-bottom:62px; font-size:13px; letter-spacing:.16em; text-transform:uppercase; } .eyebrow { color:#c7d0ba; font-size:12px; font-weight:700; letter-spacing:.19em; text-transform:uppercase; }
        h1 { max-width:580px; margin:14px 0; font:400 clamp(44px,6vw,78px)/1 Georgia,serif; } .intro p { max-width:380px; color:#d9e0d6; line-height:1.7; }
        .form-side { display:grid; place-items:center; padding:32px; } .card { width:min(100%,440px); padding:clamp(28px,5vw,52px); border:1px solid var(--line); background:var(--paper); box-shadow:0 22px 70px #183b3110; }
        h2 { margin:0 0 28px; color:var(--green); font:400 34px Georgia,serif; } label { display:block; margin:0 0 8px; color:#405248; font-size:13px; font-weight:600; }
        input { width:100%; min-height:50px; margin:0 0 20px; padding:12px 14px; border:1px solid #cbd4ca; border-radius:2px; font:inherit; } button { width:100%; min-height:50px; border:0; background:var(--green); color:white; font-weight:700; cursor:pointer; }
        .error { margin:0 0 16px; color:var(--red); font-size:14px; } .back { display:inline-block; margin-top:22px; color:var(--muted); font-size:13px; }
        @media(max-width:760px) { body { grid-template-columns:1fr; } .intro { padding:36px 28px; } .brand { margin-bottom:34px; } .form-side { padding:24px; } }
    </style>
</head>
<body>
    <section class="intro"><div class="brand">StayEasy · Property Management</div><p class="eyebrow">Owner portal</p><h1>Bookings, in your hands.</h1><p>Review requests for your assigned hotel services and keep track of every decision.</p></section>
    <main class="form-side"><form class="card" method="POST" action="{{ route('property-owner.login.store') }}">
        @csrf
        <h2>Sign in</h2>
        @if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
        <label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
        <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Continue to dashboard</button>
        <a class="back" href="{{ route('pages.home') }}">Return to hotel website</a>
    </form></main>
</body>
</html>

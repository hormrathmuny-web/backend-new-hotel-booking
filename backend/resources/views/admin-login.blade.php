<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin sign in · {{ config('app.name', 'StayEasy') }}</title>
    <style>
        :root { color-scheme: light; --cream:#f5f2e9; --paper:#fffefa; --green:#183b31; --muted:#66756c; --line:#dce1d8; --red:#a43d35; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; background:var(--cream); color:#25342d; font-family:Arial, sans-serif; }
        .shell { min-height:100vh; display:grid; grid-template-columns:minmax(0,1fr) minmax(380px,.85fr); }
        .intro { display:flex; flex-direction:column; justify-content:center; padding:clamp(36px,9vw,128px); background:var(--green); color:#f8f5eb; }
        .brand { margin:0 0 72px; font-size:13px; letter-spacing:.16em; text-transform:uppercase; }
        .eyebrow { margin:0 0 18px; color:#c7d0ba; font-size:12px; font-weight:700; letter-spacing:.19em; }
        h1 { max-width:620px; margin:0; font-family:Georgia, 'Times New Roman', serif; font-size:clamp(48px,7vw,88px); font-weight:400; line-height:.98; letter-spacing:-.045em; }
        .intro-copy { max-width:380px; margin:26px 0 0; color:#d9e0d6; font-size:16px; line-height:1.7; }
        .form-side { display:grid; place-items:center; padding:40px 28px; }
        .card { width:min(100%,460px); padding:clamp(28px,5vw,52px); border:1px solid var(--line); background:var(--paper); box-shadow:0 22px 70px #183b3110; }
        .card-kicker { margin:0 0 10px; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.14em; text-transform:uppercase; }
        h2 { margin:0 0 30px; color:var(--green); font-family:Georgia, 'Times New Roman', serif; font-size:34px; font-weight:400; }
        .field { margin:0 0 20px; }
        label { display:block; margin:0 0 8px; color:#405248; font-size:13px; font-weight:600; }
        input[type=email], input[type=password], input[type=text] { width:100%; min-height:50px; padding:12px 14px; border:1px solid #cbd4ca; border-radius:2px; background:#fff; color:#26362f; font:inherit; font-size:15px; }
        input:focus-visible, button:focus-visible, a:focus-visible { outline:3px solid #90a68e; outline-offset:2px; }
        .password-wrap { position:relative; }
        .password-wrap input { padding-right:58px; }
        .toggle { position:absolute; top:4px; right:4px; display:grid; width:44px; height:42px; place-items:center; border:0; background:transparent; color:var(--green); cursor:pointer; }
        .toggle svg { width:20px; height:20px; fill:none; stroke:currentColor; stroke-linecap:round; stroke-linejoin:round; stroke-width:1.7; }
        .remember { display:flex; min-height:44px; align-items:center; gap:10px; margin:2px 0 20px; color:#526157; font-size:14px; }
        .remember input { width:18px; height:18px; accent-color:var(--green); }
        .submit { width:100%; min-height:50px; border:0; background:var(--green); color:white; font:inherit; font-size:14px; font-weight:700; letter-spacing:.04em; cursor:pointer; }
        .submit:disabled { opacity:.65; cursor:wait; }
        .alert { margin:0 0 20px; padding:12px 14px; border-left:3px solid var(--red); background:#fbefed; color:#7c2e29; font-size:14px; line-height:1.5; }
        .error { display:block; margin-top:7px; color:var(--red); font-size:13px; line-height:1.45; }
        .back { display:inline-block; margin-top:22px; color:var(--muted); font-size:13px; text-decoration:underline; text-underline-offset:3px; }
        @media(max-width:760px) { .shell { grid-template-columns:1fr; } .intro { min-height:330px; padding:36px 28px; } .brand { margin-bottom:44px; } h1 { font-size:58px; } .intro-copy { margin-top:18px; } .form-side { padding:26px 18px 38px; } .card { max-width:520px; } }
        @media(max-width:380px) { h1 { font-size:48px; } }
    </style>
</head>
<body>
    <main class="shell">
        <section class="intro" aria-labelledby="page-title">
            <p class="brand">StayEasy</p>
            <p class="eyebrow">HOTEL STAFF</p>
            <h1 id="page-title">Admin sign in.</h1>
            <p class="intro-copy">Sign in to manage hotel operations and guest requests.</p>
        </section>

        <section class="form-side" aria-label="Administrator sign in form">
            <div class="card">
                <p class="card-kicker">Private staff access</p>
                <h2>Welcome back</h2>

                @if (!empty($rateLimitMessage))
                    <p class="alert" role="alert">{{ $rateLimitMessage }}</p>
                @elseif ($errors->has('service'))
                    <p class="alert" role="alert">{{ $errors->first('service') }}</p>
                @elseif ($errors->has('credentials'))
                    <p class="alert" role="alert">{{ $errors->first('credentials') }}</p>
                @endif

                <form id="admin-login-form" method="POST" action="{{ route('admin.login.store') }}">
                    @csrf
                    <div class="field">
                        <label for="email">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $email ?? '') }}" autocomplete="email" required autofocus aria-describedby="email-error">
                        @error('email')<span class="error" id="email-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input id="password" name="password" type="password" autocomplete="current-password" required>
                            <button class="toggle" id="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            </button>
                        </div>
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <label class="remember" for="remember">
                        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <span>Remember me</span>
                    </label>

                    <button class="submit" id="submit-button" type="submit">Sign In</button>
                </form>
                <a class="back" href="{{ url('/') }}">Return to hotel website</a>
            </div>
        </section>
    </main>

    <script>
        const password = document.getElementById('password');
        const toggle = document.getElementById('password-toggle');
        toggle.addEventListener('click', () => {
            const showing = password.type === 'password';
            password.type = showing ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(showing));
            toggle.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
        });

        document.getElementById('admin-login-form').addEventListener('submit', () => {
            const button = document.getElementById('submit-button');
            button.disabled = true;
            button.textContent = 'Signing in…';
        });
    </script>
</body>
</html>

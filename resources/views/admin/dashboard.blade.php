<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin dashboard · {{ config('app.name', 'StayEasy') }}</title>
    <style>
        :root { color-scheme:light; --cream:#f5f2e9; --paper:#fffefa; --green:#183b31; --muted:#68766d; --line:#dce1d8; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; background:var(--cream); color:#27372f; font-family:Arial,sans-serif; }
        a { color:inherit; }
        .topbar { min-height:78px; display:flex; align-items:center; justify-content:space-between; gap:20px; padding:14px clamp(20px,5vw,72px); border-bottom:1px solid var(--line); background:var(--paper); }
        .brand { color:var(--green); font-family:Georgia,'Times New Roman',serif; font-size:25px; }
        .identity { display:flex; align-items:center; gap:18px; color:#48584f; font-size:14px; }
        .signout { min-height:44px; padding:0 17px; border:1px solid #bac6ba; background:transparent; color:var(--green); font:inherit; font-weight:700; cursor:pointer; }
        .layout { width:min(1280px,100%); min-height:calc(100vh - 78px); margin:0 auto; display:grid; grid-template-columns:235px 1fr; }
        .sidebar { padding:34px 20px; border-right:1px solid var(--line); }
        .side-label { margin:0 0 16px; color:#829087; font-size:10px; font-weight:700; letter-spacing:.16em; }
        .nav { display:grid; gap:5px; }
        .nav a { display:flex; min-height:46px; align-items:center; padding:0 13px; color:#43544a; font-size:14px; text-decoration:none; }
        .nav a:hover,.nav a:focus-visible { background:#e8ece3; color:var(--green); outline-offset:1px; }
        .content { padding:clamp(28px,5vw,68px); }
        .eyebrow { margin:0 0 14px; color:#7b887f; font-size:11px; font-weight:700; letter-spacing:.15em; }
        h1 { margin:0; color:var(--green); font-family:Georgia,'Times New Roman',serif; font-size:clamp(38px,5vw,58px); font-weight:400; letter-spacing:-.04em; }
        .welcome { margin:13px 0 34px; color:var(--muted); line-height:1.65; }
        .cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:15px; }
        .card { min-height:140px; padding:23px; border:1px solid var(--line); background:var(--paper); text-decoration:none; }
        .card:hover { border-color:#9bab98; }
        .card h2 { margin:0 0 11px; color:var(--green); font-family:Georgia,'Times New Roman',serif; font-size:24px; font-weight:400; }
        .card p { margin:0; color:var(--muted); font-size:13px; line-height:1.55; }
        .placeholder { margin-top:24px; padding:18px 20px; border-left:3px solid #8da087; background:#e9ede5; color:#506055; font-size:13px; line-height:1.6; }
        .notice { margin:0 0 16px; padding:12px 15px; background:#e9ede5; color:#31483a; }
        .notice.error { background:#f6e9e7; color:#7b3029; }
        .notification-list { margin-top:32px; padding:22px; border:1px solid var(--line); background:var(--paper); }
        .notification-list h2 { margin:0 0 8px; color:var(--green); font:400 25px Georgia,serif; }
        .notification-list p { color:var(--muted); font-size:13px; }
        .notification-table { width:100%; border-collapse:collapse; overflow:auto; }
        .notification-table th,.notification-table td { padding:11px 9px; border-bottom:1px solid var(--line); text-align:left; vertical-align:top; font-size:13px; }
        .notification-table th { color:var(--muted); font-size:10px; letter-spacing:.08em; text-transform:uppercase; }
        .notification-table form { margin:0; }
        .notification-table button { padding:7px 10px; border:0; background:var(--green); color:#fff; cursor:pointer; }
        @media(max-width:720px) { .layout { grid-template-columns:1fr; } .sidebar { padding:18px; border-right:0; border-bottom:1px solid var(--line); } .nav { grid-template-columns:repeat(2,minmax(0,1fr)); } .nav a { padding:0 10px; } .content { padding:32px 20px; } }
        @media(max-width:440px) { .topbar { align-items:flex-start; } .identity { flex-direction:column; align-items:flex-end; gap:8px; } .cards { grid-template-columns:1fr; } }
    </style>
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">StayEasy</a>
        <div class="identity">
            <span>Signed in as <strong>{{ $admin->name }}</strong></span>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="signout" type="submit">Sign Out</button>
            </form>
        </div>
    </header>

    <div class="layout">
        <aside class="sidebar" aria-label="Admin navigation">
            <p class="side-label">HOTEL MANAGEMENT</p>
            <nav class="nav">
                <a href="#rooms">Rooms</a>
                <a href="#bookings">Bookings</a>
                <a href="#events">Events</a>
                <a href="#dining">Dining</a>
                <a href="#nearby-places">Nearby Places</a>
                <a href="#hotel-details">Hotel Details</a>
            </nav>
        </aside>

        <main class="content">
            @if(session('notification_status'))<p class="notice" role="status">{{ session('notification_status') }}</p>@endif
            @if(session('notification_error'))<p class="notice error" role="alert">{{ session('notification_error') }}</p>@endif
            <p class="eyebrow">ADMIN DASHBOARD</p>
            <h1>Welcome back, {{ $admin->name }}.</h1>
            <p class="welcome">Choose a section to manage your hotel.</p>

            <div class="cards">
                <a class="card" id="rooms" href="{{ url('/backend/room-types') }}"><h2>Rooms</h2><p>Manage room types and room details.</p></a>
                <a class="card" id="bookings" href="#bookings"><h2>Bookings</h2><p>Booking management will appear here.</p></a>
                <a class="card" id="events" href="#events"><h2>Events</h2><p>Event request management will appear here.</p></a>
                <a class="card" id="dining" href="#dining"><h2>Dining</h2><p>Restaurant and skybar requests will appear here.</p></a>
                <a class="card" id="nearby-places" href="#nearby-places"><h2>Nearby Places</h2><p>Local attraction management will appear here.</p></a>
                <a class="card" id="hotel-details" href="#hotel-details"><h2>Hotel Details</h2><p>Hotel information management will appear here.</p></a>
            </div>

            <p class="placeholder">This is the secure staff area. Management sections can be connected to the existing hotel tools as they are added.</p>
            <section class="notification-list" aria-labelledby="notification-heading">
                <h2 id="notification-heading">Recent email notifications</h2>
                <p>Delivery attempts are recorded here. Failed messages can be safely retried.</p>
                <div style="overflow-x:auto">
                    <table class="notification-table">
                        <thead><tr><th>Reference</th><th>Type</th><th>Recipient</th><th>Status</th><th>Attempts</th><th>Sent</th><th></th></tr></thead>
                        <tbody>
                            @forelse($notifications as $notification)
                                <tr>
                                    <td>{{ $notification->reference }}</td>
                                    <td>{{ str_replace('_', ' ', $notification->notification_type) }}</td>
                                    <td>{{ $notification->recipient_email }}</td>
                                    <td>{{ ucfirst($notification->status) }}@if($notification->last_error)<br><small>{{ $notification->last_error }}</small>@endif</td>
                                    <td>{{ $notification->attempt_count }}</td>
                                    <td>{{ $notification->sent_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                    <td>
                                        @if($notification->status === 'failed')
                                            <form method="POST" action="{{ route('admin.booking-notifications.retry', $notification) }}">@csrf<button type="submit">Retry</button></form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7">No email notifications have been recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>

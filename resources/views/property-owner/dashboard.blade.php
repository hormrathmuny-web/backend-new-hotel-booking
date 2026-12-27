<div>
    <!-- Well begun is half done. - Aristotle -->
</div>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Owner dashboard · {{ config('app.name', 'StayEasy') }}</title>
    <style>
        :root { --green:#183b31; --cream:#f5f2e9; --paper:#fffefa; --line:#dce1d8; --muted:#66756c; }
        * { box-sizing:border-box; } body { margin:0; background:var(--cream); color:#25342d; font-family:Arial,sans-serif; }
        header { display:flex; justify-content:space-between; align-items:center; gap:20px; padding:18px 5vw; background:var(--paper); border-bottom:1px solid var(--line); }
        header a { color:var(--green); text-decoration:none; font-weight:700; letter-spacing:.1em; } header form { margin:0; }
        button { cursor:pointer; } .signout { padding:10px 14px; border:1px solid var(--line); background:transparent; color:var(--green); }
        main { width:min(1280px,92vw); margin:38px auto 70px; } .heading { display:flex; justify-content:space-between; align-items:end; gap:20px; margin-bottom:24px; }
        h1 { margin:0 0 8px; color:var(--green); font:400 clamp(34px,5vw,52px) Georgia,serif; } .muted { color:var(--muted); }
        .cards { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:12px; margin:24px 0; }
        .card { padding:20px; border:1px solid var(--line); background:var(--paper); } .card span { color:var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.08em; } .card strong { display:block; margin-top:10px; color:var(--green); font:400 30px Georgia,serif; }
        .filters { display:flex; gap:10px; flex-wrap:wrap; margin:22px 0; } .filters input,.filters select { min-height:42px; padding:8px 11px; border:1px solid var(--line); background:var(--paper); font:inherit; } .filters button { min-height:42px; padding:0 18px; border:0; background:var(--green); color:white; }
        .table-wrap { overflow:auto; border:1px solid var(--line); background:var(--paper); } table { width:100%; border-collapse:collapse; min-width:850px; } th,td { padding:13px 14px; border-bottom:1px solid var(--line); text-align:left; vertical-align:top; font-size:14px; } th { color:var(--muted); font-size:11px; letter-spacing:.08em; text-transform:uppercase; } td small { display:block; margin-top:5px; color:var(--muted); }
        .status { display:inline-block; padding:5px 9px; border-radius:20px; background:#edf0ea; color:#405248; font-size:12px; text-transform:capitalize; } .empty { padding:28px; color:var(--muted); text-align:center; }
        .actions { display:flex; gap:6px; flex-wrap:wrap; margin-top:8px; } .actions button { padding:7px 9px; border:0; background:var(--green); color:white; font-size:12px; } .actions .decline { background:#8d4038; } .actions input { width:140px; max-width:100%; padding:6px; border:1px solid var(--line); }
        .history { margin-top:28px; } .history li { padding:11px 0; border-bottom:1px solid var(--line); color:#526157; font-size:14px; }
        @media(max-width:900px) { .cards { grid-template-columns:repeat(3,1fr); } } @media(max-width:580px) { header { padding:16px 4vw; } main { width:92vw; margin-top:25px; } .cards { grid-template-columns:repeat(2,1fr); } .heading { align-items:start; flex-direction:column; } }
    </style>
</head>
<body>
    <header><a href="{{ route('property-owner.dashboard', absolute: false) }}">STAYEASY · OWNER PORTAL</a><form method="POST" action="{{ route('property-owner.logout', absolute: false) }}">@csrf<button class="signout" type="submit">Sign out</button></form></header>
    <main>
        @if(session('status'))<p class="status" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<p class="status" role="alert">{{ $errors->first() }}</p>@endif
        <div class="heading"><div><h1>Welcome, {{ $owner->name }}</h1><div class="muted">Requests assigned to the services you manage.</div></div></div>
        <section class="cards" aria-label="Booking summary">
            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'cancelled' => 'Cancelled'] as $key => $label)<div class="card"><span>{{ $label }}</span><strong>{{ $counts[$key] }}</strong></div>@endforeach
            <div class="card"><span>Total requests</span><strong>{{ $counts->sum() }}</strong></div>
        </section>
        <form class="filters" method="GET" action="{{ route('property-owner.dashboard', absolute: false) }}">
            <input name="search" value="{{ request('search') }}" placeholder="Search name, email or reference" aria-label="Search bookings">
            <select name="service" aria-label="Filter by service"><option value="">All services</option>@foreach(['rooms','restaurant','hall','skybar'] as $service)<option value="{{ $service }}" @selected(request('service') === $service)>{{ ucfirst($service) }}</option>@endforeach</select>
            <select name="status" aria-label="Filter by status"><option value="">All statuses</option>@foreach(['pending','approved','declined','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
            <input type="date" name="date" value="{{ request('date') }}" aria-label="Filter by service date"><button type="submit">Filter</button>
        </form>
        <section class="table-wrap" aria-label="Assigned bookings"><table><thead><tr><th>Reference / service</th><th>Customer</th><th>Date / time</th><th>Details</th><th>Status</th></tr></thead><tbody>
            @forelse($bookings as $booking)
                @php
                    $service = $booking->service_type;
                    $date = match($service) { 'rooms' => $booking->check_in?->format('Y-m-d'), 'hall' => $booking->event_date?->format('Y-m-d'), default => $booking->reservation_date?->format('Y-m-d') };
                    $time = $service === 'hall' ? $booking->start_time : ($service === 'rooms' ? 'Check-out '.$booking->check_out?->format('Y-m-d') : $booking->reservation_time);
                    $status = $booking->status === 'requested' ? 'pending' : ($booking->status === 'confirmed' ? 'approved' : $booking->status);
                @endphp
                <tr><td><strong>{{ $booking->reference }}</strong><small>{{ ucfirst($service) }}</small></td><td>{{ $booking->guest_name }}<small>{{ $booking->email }} · {{ $booking->phone }}</small></td><td>{{ $date }}<small>{{ $time }}</small></td><td>{{ $service === 'rooms' ? ($booking->adults.' adults, '.$booking->children.' children') : $booking->guests.' guests' }}<small>{{ $booking->special_requests ?? $booking->notes ?? $booking->requests ?? '' }}</small><small>Payment: {{ $booking->latest_payment?->status ?? 'not started' }}@if($booking->latest_payment) · {{ $booking->latest_payment->currency }} {{ number_format((float) $booking->latest_payment->amount, 2) }} · {{ $booking->latest_payment->payment_reference }}@endif</small></td><td><span class="status">{{ $status }}</span>
                    @if(in_array($booking->status, ['pending', 'requested'], true))
                        <form class="actions" method="POST" action="{{ route('property-owner.bookings.decide', ['service' => $service, 'booking' => $booking->id], absolute: false) }}">@csrf
                            <button name="decision" value="approved" type="submit">Approve</button>
                            <input name="reason" aria-label="Decline reason" placeholder="Decline reason">
                            <button class="decline" name="decision" value="declined" type="submit">Decline</button>
                        </form>
                    @endif
                </td></tr>
            @empty<tr><td class="empty" colspan="5">No assigned bookings match these filters.</td></tr>@endforelse
        </tbody></table></section>
        <section class="history"><h2>Recent activity</h2>@if($history->isEmpty())<p class="muted">No activity has been recorded yet.</p>@else<ul>@foreach($history as $item)<li><strong>{{ $item->reference }}</strong> · {{ $item->description }} <span class="muted">{{ $item->created_at->diffForHumans() }}</span></li>@endforeach</ul>@endif</section>
    </main>
</body>
</html>

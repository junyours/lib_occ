@php
    use App\Models\AdminNotification;

    $notifications = AdminNotification::where('admin_id', auth()->id())
        ->orderBy('created_at', 'desc')
        ->take(10)
        ->get();

    $unreadCount = AdminNotification::where('admin_id', auth()->id())
        ->where('is_read', false)
        ->count();
@endphp

<div class="relative" x-data="{ open: false }">

    {{-- ── Bell button ── --}}
    <button
        @click="open = !open"
        class="relative focus:outline-none"
        style="
            width: 38px; height: 38px;
            border-radius: 10px;
            background: var(--green-pale);
            border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: background .15s;
        "
        onmouseover="this.style.background='var(--green-light)'"
        onmouseout="this.style.background='var(--green-pale)'"
    >
        <i class="fas fa-bell" style="color: var(--green-mid); font-size: 0.9rem;"></i>

        @if($unreadCount > 0)
            <span style="
                position: absolute; top: -5px; right: -5px;
                background: #ef4444; color: #fff;
                font-size: 0.6rem; font-weight: 800;
                min-width: 18px; height: 18px;
                border-radius: 99px;
                display: flex; align-items: center; justify-content: center;
                padding: 0 4px;
                border: 2px solid #fff;
                box-shadow: 0 1px 4px rgba(0,0,0,.15);
            ">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    {{-- ── Dropdown panel ── --}}
    <div
        x-show="open"
        @click.away="open = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 z-50"
        style="
            display: none;
            top: calc(100% + 10px);
            width: 380px;
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--border);
            box-shadow: 0 12px 40px rgba(15,76,42,.13);
            overflow: hidden;
        "
    >

        {{-- Header --}}
        <div style="
            background: linear-gradient(135deg, var(--green-deep), var(--green-mid));
            padding: 14px 18px;
            display: flex; align-items: center; justify-content: space-between;
        ">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="
                    width: 32px; height: 32px; border-radius: 9px;
                    background: rgba(255,255,255,.15);
                    display: flex; align-items: center; justify-content: center;
                ">
                    <i class="fas fa-bell" style="color: #a7f3c8; font-size: .85rem;"></i>
                </div>
                <div>
                    <div style="font-size: .88rem; font-weight: 700; color: #fff;">Notifications</div>
                    @if($unreadCount > 0)
                        <div style="font-size: .68rem; color: rgba(255,255,255,.65);">
                            {{ $unreadCount }} unread
                        </div>
                    @else
                        <div style="font-size: .68rem; color: rgba(255,255,255,.55);">All caught up</div>
                    @endif
                </div>
            </div>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" style="
                        font-size: .72rem; font-weight: 700;
                        color: #a7f3c8;
                        background: rgba(255,255,255,.12);
                        border: 1px solid rgba(255,255,255,.2);
                        border-radius: 8px;
                        padding: 5px 11px;
                        cursor: pointer;
                        transition: background .15s;
                    "
                    onmouseover="this.style.background='rgba(255,255,255,.2)'"
                    onmouseout="this.style.background='rgba(255,255,255,.12)'"
                    >
                        <i class="fas fa-check-double" style="margin-right:4px;"></i>Mark all read
                    </button>
                </form>
            @endif
        </div>

        {{-- Notification list --}}
        <div style="max-height: 420px; overflow-y: auto;">
            <style>
                .notif-scroll::-webkit-scrollbar { width: 3px; }
                .notif-scroll::-webkit-scrollbar-track { background: transparent; }
                .notif-scroll::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }
                .notif-item { border-bottom: 1px solid var(--green-pale); transition: background .12s; }
                .notif-item:last-child { border-bottom: none; }
                .notif-item:hover { background: var(--green-pale) !important; }
            </style>

            @forelse($notifications as $notification)
                @php
                    $borrower = null;
                    if ($notification->type === 'borrower_registration') {
                        $borrower = App\Models\Borrower::find($notification->notifiable_id);
                    }

                    // Icon + colours per type – add 'borrow_out_request'
                    $iconMap = [
                        'staff_login'           => ['icon' => 'fa-sign-in-alt',  'bg' => '#eff6ff',        'color' => '#3b82f6'],
                        'borrower_registration' => ['icon' => 'fa-user-plus',    'bg' => 'var(--green-light)', 'color' => 'var(--green-mid)'],
                        'borrower_verification' => ['icon' => 'fa-id-card',      'bg' => '#fef3c7',        'color' => '#d97706'],
                        'borrow_out_request'    => ['icon' => 'fa-hand-holding-heart', 'bg' => '#e0f2fe', 'color' => '#0ea5e9'],
                    ];
                    $ic = $iconMap[$notification->type] ?? ['icon' => 'fa-bell', 'bg' => '#f1f5f9', 'color' => '#64748b'];
                @endphp

                <div
                    class="notif-item"
                    style="
                        padding: 13px 18px;
                        background: {{ !$notification->is_read ? 'var(--green-pale)' : '#fff' }};
                        position: relative;
                    "
                >
                    {{-- Unread indicator bar --}}
                    @if(!$notification->is_read)
                        <div style="
                            position: absolute; left: 0; top: 0; bottom: 0;
                            width: 3px; background: var(--green-bright);
                            border-radius: 0 2px 2px 0;
                        "></div>
                    @endif

                    <div style="display: flex; align-items: flex-start; gap: 12px;">

                        {{-- Icon --}}
                        <div style="
                            width: 36px; height: 36px; border-radius: 10px;
                            background: {{ $ic['bg'] }};
                            display: flex; align-items: center; justify-content: center;
                            flex-shrink: 0; margin-top: 1px;
                        ">
                            <i class="fas {{ $ic['icon'] }}" style="color: {{ $ic['color'] }}; font-size: .82rem;"></i>
                        </div>

                        {{-- Body --}}
                        <div style="flex: 1; min-width: 0;">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                                <p style="
                                    font-size: .83rem; font-weight: 700;
                                    color: var(--charcoal);
                                    line-height: 1.3;
                                ">{{ $notification->title }}</p>
                                <span style="
                                    font-size: .65rem; color: var(--muted);
                                    white-space: nowrap; flex-shrink: 0; margin-top: 2px;
                                ">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>

                            <p style="font-size: .78rem; color: var(--muted); margin-top: 3px; line-height: 1.45;">
                                {{ $notification->message }}
                            </p>

                            {{-- Staff login note --}}
                            @if($notification->type === 'staff_login')
                                <span style="
                                    display: inline-block; margin-top: 6px;
                                    font-size: .65rem; font-weight: 700;
                                    background: #eff6ff; color: #3b82f6;
                                    padding: 2px 8px; border-radius: 99px;
                                    border: 1px solid #bfdbfe;
                                ">
                                    <i class="fas fa-shield-alt" style="margin-right:3px;"></i>Login activity
                                </span>
                            @endif

                            {{-- Borrower registration actions --}}
                            @if($notification->type === 'borrower_registration')
                                <a
                                    href="{{ route('admin.borrowers.show', $notification->notifiable_id) }}"
                                    style="
                                        display: inline-block; margin-top: 7px;
                                        font-size: .72rem; font-weight: 700;
                                        color: var(--green-mid);
                                        text-decoration: none;
                                    "
                                >
                                    View Profile →
                                </a>

                                @if($borrower && $borrower->verification_status === 'pending')
                                    <div style="display: flex; gap: 7px; margin-top: 8px;">
                                        <form method="POST" action="{{ route('admin.borrowers.approve', $borrower) }}">
                                            @csrf
                                            <button type="submit" style="
                                                font-size: .7rem; font-weight: 700;
                                                background: var(--green-mid); color: #fff;
                                                border: none; border-radius: 8px;
                                                padding: 5px 12px; cursor: pointer;
                                                transition: background .15s;
                                            "
                                            onmouseover="this.style.background='var(--green-deep)'"
                                            onmouseout="this.style.background='var(--green-mid)'"
                                            >
                                                <i class="fas fa-check" style="margin-right:3px;"></i>Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.borrowers.reject', $borrower) }}">
                                            @csrf
                                            <button type="submit" style="
                                                font-size: .7rem; font-weight: 700;
                                                background: #fee2e2; color: #dc2626;
                                                border: 1px solid #fecaca; border-radius: 8px;
                                                padding: 5px 12px; cursor: pointer;
                                                transition: background .15s;
                                            "
                                            onmouseover="this.style.background='#fecaca'"
                                            onmouseout="this.style.background='#fee2e2'"
                                            >
                                                <i class="fas fa-times" style="margin-right:3px;"></i>Reject
                                            </button>
                                        </form>
                                    </div>

                                @elseif($borrower && $borrower->verification_status === 'verified')
                                    <span style="
                                        display: inline-block; margin-top: 6px;
                                        font-size: .65rem; font-weight: 700;
                                        background: var(--green-light); color: var(--green-mid);
                                        padding: 2px 8px; border-radius: 99px;
                                        border: 1px solid var(--border);
                                    ">
                                        <i class="fas fa-check-circle" style="margin-right:3px;"></i>Verified
                                    </span>

                                @elseif($borrower && $borrower->verification_status === 'rejected')
                                    <span style="
                                        display: inline-block; margin-top: 6px;
                                        font-size: .65rem; font-weight: 700;
                                        background: #fee2e2; color: #dc2626;
                                        padding: 2px 8px; border-radius: 99px;
                                        border: 1px solid #fecaca;
                                    ">
                                        <i class="fas fa-times-circle" style="margin-right:3px;"></i>Rejected
                                    </span>
                                @endif
                            @endif

                            {{-- Borrow-out request: View Details link --}}
                            @if($notification->type === 'borrow_out_request')
                                <a
                                    href="{{ route('admin.borrow-requests.show', $notification->notifiable_id) }}"
                                    style="
                                        display: inline-block; margin-top: 7px;
                                        font-size: .72rem; font-weight: 700;
                                        color: var(--green-mid);
                                        text-decoration: none;
                                        border: 1px solid var(--green-mid);
                                        padding: 3px 10px;
                                        border-radius: 99px;
                                        background: var(--green-pale);
                                        transition: background .15s;
                                    "
                                    onmouseover="this.style.background='var(--green-light)'"
                                    onmouseout="this.style.background='var(--green-pale)'"
                                >
                                    View Details →
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

            @empty
                <div style="padding: 40px 20px; text-align: center;">
                    <div style="
                        width: 52px; height: 52px; border-radius: 14px;
                        background: var(--green-pale);
                        display: flex; align-items: center; justify-content: center;
                        margin: 0 auto 12px;
                    ">
                        <i class="fas fa-bell-slash" style="color: var(--border); font-size: 1.2rem;"></i>
                    </div>
                    <p style="font-size: .88rem; font-weight: 700; color: var(--charcoal);">All caught up!</p>
                    <p style="font-size: .76rem; color: var(--muted); margin-top: 4px;">No notifications yet</p>
                </div>
            @endforelse
        </div>

        {{-- Footer --}}
        <div style="
            padding: 11px 18px;
            background: var(--green-pale);
            border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        ">
            <a
                href="{{ route('admin.borrowers.index', ['type' => 'pending']) }}"
                style="
                    font-size: .75rem; font-weight: 700;
                    color: var(--green-mid); text-decoration: none;
                "
            >
                View pending verifications →
            </a>
            @if($unreadCount > 0)
                <span style="
                    font-size: .65rem; font-weight: 700;
                    background: #fee2e2; color: #dc2626;
                    padding: 2px 8px; border-radius: 99px;
                    border: 1px solid #fecaca;
                ">{{ $unreadCount }} unread</span>
            @else
                <span style="
                    font-size: .65rem; color: var(--muted);
                ">
                    <i class="fas fa-check-circle" style="color: var(--green-bright); margin-right: 3px;"></i>All read
                </span>
            @endif
        </div>

    </div>
</div>
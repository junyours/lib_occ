@extends('layouts.admin')

@section('content')

<style>
    .profile-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .profile-input {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.875rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        transition: border-color .15s, box-shadow .15s;
        outline: none;
    }
    .profile-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,0.10);
        background: #fff;
    }
    .profile-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        color: var(--muted);
        margin-bottom: 6px;
        text-transform: uppercase;
    }
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 22px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
    .section-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--green-light);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .section-icon i {
        color: var(--green-mid);
        font-size: 0.85rem;
    }
    .divider {
        height: 1px;
        background: var(--border);
        margin: 20px 0;
    }
    .alert-success {
        background: var(--green-light);
        border: 1px solid var(--green-bright);
        border-radius: 10px;
        color: var(--green-deep);
        padding: 10px 16px;
        font-size: 0.83rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .error-text {
        color: #dc2626;
        font-size: 0.75rem;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
</style>

<!-- Page header -->
<div class="mb-6">
    <div class="flex items-center gap-2 text-sm mb-1" style="color:var(--muted);">
        <a href="{{ route('admin.dashboard') }}" style="color:var(--muted);text-decoration:none;" class="hover:underline">Dashboard</a>
        <i class="fas fa-chevron-right" style="font-size:0.6rem;"></i>
        <span style="color:var(--green-deep);font-weight:600;">Profile Settings</span>
    </div>
    <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Profile Settings</h1>
    <p style="color:var(--muted);font-size:0.85rem;margin-top:4px;">Manage your account information and password.</p>
</div>

<div class="grid gap-5" style="grid-template-columns: 260px 1fr; align-items: start;">

    <!-- ── Left: Avatar card ── -->
    <div class="profile-card p-6 flex flex-col items-center text-center gap-3">
        <img src="https://ui-avatars.com/api/?background=0f4c2a&color=fff&size=96&name={{ urlencode(auth()->user()->name) }}"
             class="rounded-full shadow-md" style="width:80px;height:80px;">
        <div>
            <div style="font-weight:700;font-size:0.95rem;color:var(--charcoal);">{{ auth()->user()->name }}</div>
            <div style="font-size:0.75rem;color:var(--muted);">{{ auth()->user()->email }}</div>
        </div>
        <div style="background:var(--green-light);color:var(--green-deep);border-radius:99px;padding:3px 14px;font-size:0.72rem;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;">
            Administrator
        </div>
        <div class="divider" style="width:100%;margin:8px 0;"></div>
        <div style="font-size:0.75rem;color:var(--muted);line-height:1.6;">
            <i class="fas fa-calendar-alt mr-1" style="opacity:.5;"></i>
            Member since {{ auth()->user()->created_at->format('M Y') }}
        </div>
    </div>

    <!-- ── Right: Forms ── -->
    <div class="flex flex-col gap-5">

        <!-- Success messages -->
        @if (session('status') === 'profile-updated')
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                Profile information updated successfully.
            </div>
        @endif
        @if (session('status') === 'password-updated')
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                Password changed successfully.
            </div>
        @endif

        <!-- Profile Information -->
        <div class="profile-card p-6">
            <div class="flex items-center gap-3 mb-5">
                <div class="section-icon"><i class="fas fa-user"></i></div>
                <div>
                    <div style="font-weight:700;font-size:0.95rem;color:var(--charcoal);">Profile Information</div>
                    <div style="font-size:0.75rem;color:var(--muted);">Update your name and email address.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')

                <div>
                    <label class="profile-label" for="name">Full Name</label>
                    <input id="name" type="text" name="name"
                           value="{{ old('name', $user->name) }}"
                           class="profile-input" required autocomplete="name">
                    @error('name')
                        <div class="error-text"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="profile-label" for="email">Email Address</label>
                    <input id="email" type="email" name="email"
                           value="{{ old('email', $user->email) }}"
                           class="profile-input" required autocomplete="username">
                    @error('email')
                        <div class="error-text"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                    @enderror
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save mr-2" style="font-size:0.8rem;"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- Update Password -->
        <div class="profile-card p-6">
            <div class="flex items-center gap-3 mb-5">
                <div class="section-icon"><i class="fas fa-lock"></i></div>
                <div>
                    <div style="font-weight:700;font-size:0.95rem;color:var(--charcoal);">Change Password</div>
                    <div style="font-size:0.75rem;color:var(--muted);">Use a strong password you don't use elsewhere.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('put')

                <div>
                    <label class="profile-label" for="current_password">Current Password</label>
                    <div style="position:relative;">
                        <input id="current_password" type="password" name="current_password"
                               class="profile-input" required autocomplete="current-password"
                               style="padding-right:42px;">
                        <button type="button" onclick="togglePw('current_password',this)"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:0;">
                            <i class="fas fa-eye" style="font-size:0.8rem;"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <div class="error-text"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="profile-label" for="password">New Password</label>
                    <div style="position:relative;">
                        <input id="password" type="password" name="password"
                               class="profile-input" required autocomplete="new-password"
                               style="padding-right:42px;">
                        <button type="button" onclick="togglePw('password',this)"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:0;">
                            <i class="fas fa-eye" style="font-size:0.8rem;"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="error-text"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="profile-label" for="password_confirmation">Confirm New Password</label>
                    <div style="position:relative;">
                        <input id="password_confirmation" type="password" name="password_confirmation"
                               class="profile-input" required autocomplete="new-password"
                               style="padding-right:42px;">
                        <button type="button" onclick="togglePw('password_confirmation',this)"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--muted);padding:0;">
                            <i class="fas fa-eye" style="font-size:0.8rem;"></i>
                        </button>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-key mr-2" style="font-size:0.8rem;"></i>Update Password
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

@endsection
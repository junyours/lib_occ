@extends('layouts.admin')

@section('content')

<style>
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .f-input {
        border: 1.5px solid var(--border);
        border-radius: 10px;
        padding: 9px 14px;
        font-size: .86rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        width: 100%;
        box-sizing: border-box;
    }
    .f-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,.10);
        background: #fff;
    }
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
    .btn-ghost {
        background: #fff;
        color: var(--muted);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 18px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s;
    }
    .btn-ghost:hover {
        background: var(--green-pale);
        color: var(--green-deep);
    }
    .staff-table thead th {
        padding: 11px 20px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        background: var(--green-pale);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }
    .staff-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .12s;
    }
    .staff-table tbody tr:last-child { border-bottom: none; }
    .staff-table tbody tr:hover { background: var(--green-pale); }
    .staff-table tbody td {
        padding: 13px 20px;
        font-size: 0.855rem;
        color: var(--charcoal);
        vertical-align: middle;
    }
    .badge-inactive {
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 0.8rem;
        transition: background .13s, color .13s;
        text-decoration: none;
        background: transparent;
    }
    .action-btn.view  { color: var(--muted); }
    .action-btn.view:hover  { background: var(--green-light); color: var(--green-deep); }
    .action-btn.activate { color: var(--green-mid); }
    .action-btn.activate:hover { background: var(--green-light); color: var(--green-deep); }

    /* Modal */
    .modal-overlay {
        position: fixed; inset: 0;
        background: rgba(0,0,0,0.35);
        z-index: 40;
        display: flex; align-items: center; justify-content: center;
    }
    .modal-box {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 20px 60px rgba(15,76,42,0.18);
        padding: 32px 28px;
        width: 100%;
        max-width: 400px;
        position: relative;
        z-index: 50;
        text-align: center;
    }
    .modal-icon {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: var(--green-light);
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 16px;
        font-size: 1.2rem;
        color: var(--green-mid);
    }
    .modal-btn-cancel {
        background: var(--green-pale);
        color: var(--charcoal);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-cancel:hover { background: var(--green-light); }
    .modal-btn-success {
        background: var(--green-deep);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-success:hover { background: var(--green-mid); }
</style>

<div x-data="{ showReactivateModal: false, borrowerToReactivate: null }">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Archived Borrowers</h1>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Deactivated borrowers — reactivate to restore borrowing access.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.borrowers.index') }}" class="btn-ghost">
                <i class="fas fa-arrow-left" style="font-size:0.8rem;"></i> Back to Borrowers
            </a>
        </div>
    </div>

    <!-- Search Bar -->
    <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.borrowers.archive') }}"
              style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Search
                </label>
                <div style="position:relative;">
                    <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Name, email, phone…"
                           class="f-input" style="padding-left:34px;">
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:flex-end;">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-search" style="font-size:.76rem;"></i> Search
                </button>

                <a href="{{ route('admin.borrowers.archive') }}" class="btn-ghost">
                    <i class="fas fa-rotate-left"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Borrowers Table -->
    <div class="staff-card overflow-hidden">
        <table class="staff-table min-w-full">
            <thead>
                <tr>
                    <th class="text-left" style="border-radius:18px 0 0 0;">Borrower</th>
                    <th class="text-left">Email</th>
                    <th class="text-left">Status</th>
                    <th class="text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($borrowers as $b)
                <tr>
                    <td>
                        <span style="font-weight:600;">
                            {{ $b->last_name }}, {{ $b->first_name }}
                            @if($b->middle_name)
                                {{ substr($b->middle_name, 0, 1) }}.
                            @endif
                        </span>
                    </td>
                    <td style="color:var(--muted);">{{ $b->user->email }}</td>
                    <td>
                        <span class="badge-inactive"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Inactive</span>
                    </td>
                    <td>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.borrowers.show', $b) }}" class="action-btn view" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button type="button" class="action-btn activate" title="Reactivate"
                                    @click="borrowerToReactivate = {{ $b->id }}; showReactivateModal = true">
                                <i class="fas fa-rotate-left"></i>
                            </button>
                            <form id="reactivate-form-{{ $b->id }}"
                                  action="{{ route('admin.borrowers.activate', $b) }}"
                                  method="POST" style="display:none;">
                                @csrf @method('PUT')
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align:center;padding:48px 20px;">
                        <div style="color:var(--muted);">
                            <i class="fas fa-box-archive" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                            <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No archived borrowers found</div>
                            <div style="font-size:0.82rem;">
                                <a href="{{ route('admin.borrowers.index') }}" style="color:var(--green-mid);font-weight:600;text-decoration:none;">Back to active borrowers →</a>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($borrowers->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--border);">
            {{ $borrowers->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Reactivate Modal -->
    <div x-show="showReactivateModal" x-cloak class="modal-overlay" @click.self="showReactivateModal = false">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fas fa-rotate-left"></i>
            </div>
            <h3 style="font-weight:700;font-size:1rem;color:var(--charcoal);margin:0 0 8px;">Reactivate Borrower?</h3>
            <p style="font-size:0.84rem;color:var(--muted);margin:0 0 24px;line-height:1.6;">
                This borrower will be able to borrow books again. You can deactivate them at any time.
            </p>
            <div class="flex justify-center gap-3">
                <button type="button" class="modal-btn-cancel" @click="showReactivateModal = false">Cancel</button>
                <button type="button" class="modal-btn-success"
                        @click="document.getElementById('reactivate-form-' + borrowerToReactivate).submit(); showReactivateModal = false">
                    <i class="fas fa-rotate-left mr-1" style="font-size:0.8rem;"></i> Reactivate
                </button>
            </div>
        </div>
    </div>

</div>

@endsection
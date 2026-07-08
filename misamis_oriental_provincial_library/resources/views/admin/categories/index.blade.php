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
    .btn-primary:disabled {
        opacity: .5;
        cursor: not-allowed;
    }
    .btn-ghost {
        background: var(--green-pale);
        color: var(--charcoal);
        border: 1px solid var(--border);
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
        transition: background .15s;
    }
    .btn-ghost:hover { background: var(--green-light); }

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
    .action-btn.view  { color: #8b5cf6; }
    .action-btn.view:hover  { background: #f5f3ff; color: #7c3aed; }
    .action-btn.edit  { color: #2563eb; }
    .action-btn.edit:hover  { background: #eff6ff; color: #1d4ed8; }

    .count-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--green-light);
        color: var(--green-deep);
        border: 1px solid var(--border);
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.78rem;
        font-weight: 700;
    }

    /* Summary card */
    .summary-card {
        background: var(--cream);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 20px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
        position: relative;
        overflow: hidden;
    }
    .summary-card::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        background: var(--green-mid);
        border-radius: 4px 0 0 4px;
    }
    .summary-icon {
        width: 50px; height: 50px;
        border-radius: 13px;
        background: var(--green-light);
        border: 1px solid var(--border);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        color: var(--green-deep);
        flex-shrink: 0;
    }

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
    .modal-error {
        font-size: .76rem;
        color: #dc2626;
        margin-top: 6px;
        text-align: left;
    }
</style>

<div x-data="categoryManager()" x-init="init()">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Categories</h1>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Organize your library's book collection by category.</p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="showModal = true" class="btn-primary">
                <i class="fas fa-plus" style="font-size:0.8rem;"></i> Create Category
            </button>
        </div>
    </div>

    <!-- Total Summary Card -->
    <div class="summary-card">
        <div>
            <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Categories</p>
            <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;" id="total-categories-count">{{ $totalCategories }}</p>
            <p style="font-size:.74rem;color:var(--muted);margin-top:3px;">Active book categories</p>
        </div>
        <div class="summary-icon">
            <i class="fas fa-tags"></i>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="staff-card overflow-hidden">
        <table class="staff-table min-w-full">
            <thead>
                <tr>
                    <th class="text-left" style="border-radius:18px 0 0 0;">Name</th>
                    <th class="text-left">Total Books</th>
                    <th class="text-left">Actions</th>
                </tr>
            </thead>
            <tbody id="categories-table-body">
                @forelse($categories as $cat)
                <tr class="category-row" data-id="{{ $cat->id }}" data-name="{{ $cat->name }}">
                    <td>
                        <span style="font-weight:600;">{{ $cat->name }}</span>
                    </td>
                    <td>
                        <span class="count-pill">
                            <i class="fas fa-book" style="font-size:.66rem;"></i> {{ $cat->books_count }}
                        </span>
                    </td>
                    <td>
                        <!-- View (show books) -->
                        <a href="{{ route('admin.categories.show', $cat) }}" class="action-btn view" title="View books">
                            <i class="fas fa-eye"></i>
                        </a>
                        <!-- Edit -->
                        <a href="{{ route('admin.categories.edit', $cat) }}" class="action-btn edit" title="Edit category">
                            <i class="fas fa-pen"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" style="text-align:center;padding:48px 20px;">
                        <div style="color:var(--muted);">
                            <i class="fas fa-tags" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                            <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No categories yet</div>
                            <div style="font-size:0.82rem;">Create your first category to start organizing books.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($categories->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--border);">
            {{ $categories->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Create Category Modal -->
    <div x-show="showModal" x-cloak class="modal-overlay" @click.self="closeModal()">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fas fa-tag"></i>
            </div>
            <h3 style="font-family:'DM Serif Display',serif;font-size:1.15rem;color:var(--charcoal);margin:0 0 16px;">Create New Category</h3>

            <div style="margin-bottom:20px;text-align:left;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Category Name
                </label>
                <input type="text" x-model="newCategoryName" placeholder="e.g. Fiction, Science, History"
                       class="f-input" @keydown.enter="submitCategory()">
                <div x-show="errorMessage" class="modal-error" x-text="errorMessage"></div>
            </div>

            <div class="flex justify-center gap-3">
                <button type="button" class="btn-ghost" @click="closeModal()">Cancel</button>
                <button type="button" class="btn-primary"
                        @click="submitCategory()"
                        :disabled="!newCategoryName.trim() || submitting">
                    <span x-show="!submitting" style="display:flex;align-items:center;gap:7px;">
                        <i class="fas fa-plus" style="font-size:.76rem;"></i> Create
                    </span>
                    <span x-show="submitting" style="display:flex;align-items:center;gap:7px;">
                        <i class="fas fa-spinner fa-spin"></i> Creating…
                    </span>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    function categoryManager() {
        return {
            showModal: false,
            newCategoryName: '',
            errorMessage: '',
            submitting: false,
            async submitCategory() {
                const name = this.newCategoryName.trim();
                if (!name) return;
                this.errorMessage = '';
                this.submitting = true;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                try {
                    const response = await fetch('{{ route("admin.categories.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({ name: name })
                    });
                    if (!response.ok) {
                        let errMsg = 'Unknown error';
                        try {
                            const errorData = await response.json();
                            if (errorData.errors && errorData.errors.name) {
                                errMsg = errorData.errors.name[0];
                            } else if (errorData.message) {
                                errMsg = errorData.message;
                            }
                        } catch(e) {
                            errMsg = `HTTP ${response.status}`;
                        }
                        this.errorMessage = errMsg;
                        return;
                    }
                    const data = await response.json();

                    // Remove empty-state row if present
                    const tbody = document.getElementById('categories-table-body');
                    const emptyRow = tbody.querySelector('tr td[colspan]');
                    if (emptyRow) emptyRow.closest('tr').remove();

                    // Add new category to the table dynamically
                    const newRow = document.createElement('tr');
                    newRow.className = 'category-row';
                    newRow.setAttribute('data-id', data.id);
                    newRow.setAttribute('data-name', data.name);
                    newRow.innerHTML = `
                        <td><span style="font-weight:600;">${escapeHtml(data.name)}</span></td>
                        <td><span class="count-pill"><i class="fas fa-book" style="font-size:.66rem;"></i> 0</span></td>
                        <td>
                            <a href="/admin/categories/${data.id}" class="action-btn view" title="View books">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="/admin/categories/${data.id}/edit" class="action-btn edit" title="Edit category">
                                <i class="fas fa-pen"></i>
                            </a>
                        </td>
                    `;
                    tbody.appendChild(newRow);

                    // Update total categories counter
                    const totalSpan = document.getElementById('total-categories-count');
                    if (totalSpan) {
                        let current = parseInt(totalSpan.innerText);
                        totalSpan.innerText = current + 1;
                    }
                    this.closeModal();
                } catch (err) {
                    this.errorMessage = err.message;
                } finally {
                    this.submitting = false;
                }
            },
            closeModal() {
                this.showModal = false;
                this.newCategoryName = '';
                this.errorMessage = '';
                this.submitting = false;
            },
            init() {}
        };
    }
    function escapeHtml(str) {
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
</script>

@endsection
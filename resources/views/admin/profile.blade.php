@extends('layouts.admin')
@section('title', 'Profile')
@section('page-title', 'Profile')

@section('content')

<div class="profile-layout">
    <div class="section-card profile-card">

        {{-- Avatar Row --}}
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="profile-info">
                <h2>{{ Auth::user()->name }}</h2>
                <p>{{ Auth::user()->email }}</p>
                <span class="role-chip">
                    <i class="fas fa-shield-halved"></i>
                    {{ ucfirst(Auth::user()->role) }}
                </span>
            </div>
            <button class="btn-edit-profile" onclick="toggleEdit()">
                <i class="fas fa-pen"></i> Edit Profile
            </button>
        </div>

        <div class="profile-divider"></div>

        @if(session('success'))
            <div class="alert-success-msg">
                <i class="fas fa-circle-check"></i> {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert-error-msg">
                <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
            </div>
        @endif

        {{-- Profile Form --}}
        <form method="POST" action="{{ route('admin.profile.update') }}" id="profileForm">
            @csrf @method('PUT')
            <div class="profile-form-grid">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name"
                           value="{{ Auth::user()->name }}"
                           id="profileName" readonly>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           value="{{ Auth::user()->email }}"
                           id="profileEmail" readonly>
                </div>
                <div class="form-group">
                    <label>Role &amp; Permission</label>
                    <input type="text" value="{{ ucfirst(Auth::user()->role) }}"
                           readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label>Account Status</label>
                    <input type="text" value="{{ ucfirst(Auth::user()->status) }}"
                           readonly class="input-readonly">
                </div>
            </div>
            <div class="profile-save-row" id="saveRow" style="display:none">
                <button type="button" class="btn-cancel-edit" onclick="toggleEdit()">
                    <i class="fas fa-xmark"></i> Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>

        <div class="profile-divider"></div>

        {{-- Security Settings --}}
        <h3 class="section-sub-title">Security Settings</h3>

        <button type="button" class="security-row" onclick="openPasswordModal()">
            <div class="security-row-left">
                <div class="security-icon"><i class="fas fa-lock"></i></div>
                <div>
                    <span class="security-title">Change Password</span>
                    <span class="security-desc">Update your account password</span>
                </div>
            </div>
            <i class="fas fa-chevron-right"></i>
        </button>

    </div>
</div>

{{-- ── Change Password Modal ─────────────────────── --}}
<div class="modal-overlay" id="passwordModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-lock"></i> Change Password</h3>
            <button type="button" class="modal-close" onclick="closePasswordModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.profile.password.update') }}">
            @csrf @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label>Current Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="current_password" id="currentPw"
                               placeholder="Enter current password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('currentPw', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label>New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="newPw"
                               placeholder="At least 8 characters" required>
                        <button type="button" class="pw-eye" onclick="togglePw('newPw', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="confirmPw"
                               placeholder="Repeat new password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('confirmPw', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="closePasswordModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-floppy-disk"></i> Update Password
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('styles')
<style>
.security-row {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: #F8F9FC;
    border: 1px solid var(--border);
    border-radius: 10px;
    cursor: pointer;
    text-align: left;
    transition: all 0.2s;
    font-family: 'Inter', sans-serif;
    color: var(--text);
    margin-bottom: 8px;
}
.security-row:hover { background: #F0F2F7; border-color: var(--gold); }

.pw-field-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}
.pw-field-wrapper input { width: 100%; padding-right: 42px; }
.pw-eye {
    position: absolute; right: 12px;
    background: none; border: none;
    cursor: pointer; color: var(--muted);
    font-size: 13px; padding: 4px;
    transition: color 0.2s;
}
.pw-eye:hover { color: var(--gold); }

/* Modal styles */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 200;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.modal-card {
    background: #fff;
    border-radius: 14px;
    width: 100%;
    max-width: 460px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
}
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
}
.modal-header h3 {
    font-size: 15px; font-weight: 700;
    color: var(--text);
    display: flex; align-items: center; gap: 8px;
}
.modal-header h3 i { color: var(--gold); }
.modal-close {
    background: none; border: none;
    font-size: 16px; color: var(--muted);
    cursor: pointer; padding: 4px 8px;
    border-radius: 6px; transition: all 0.2s;
}
.modal-close:hover { background: #F3F4F6; color: var(--text); }
.modal-body  { padding: 20px 22px; }
.modal-footer {
    padding: 14px 22px;
    border-top: 1px solid var(--border);
    display: flex; justify-content: flex-end; gap: 10px;
}
</style>
@endpush

@push('scripts')
<script>
// Profile edit toggle
function toggleEdit() {
    const fields  = ['profileName', 'profileEmail'];
    const saveRow = document.getElementById('saveRow');
    const editing = saveRow.style.display !== 'none';
    fields.forEach(id => {
        document.getElementById(id).readOnly = editing;
    });
    saveRow.style.display = editing ? 'none' : 'flex';
    if (!editing) document.getElementById('profileName').focus();
}

// Password modal
function openPasswordModal() {
    document.getElementById('passwordModal').style.display = 'flex';
}
function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
    document.getElementById('passwordModal').querySelector('form').reset();
}
// Close on overlay click
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) closePasswordModal();
});

// Password toggle
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const hide  = input.type === 'password';
    input.type  = hide ? 'text' : 'password';
    btn.innerHTML = hide
        ? '<i class="fas fa-eye-slash"></i>'
        : '<i class="fas fa-eye"></i>';
}

// Auto-open modal if password errors exist
@if($errors->has('current_password') || $errors->has('password'))
    document.addEventListener('DOMContentLoaded', () => openPasswordModal());
@endif
</script>
@endpush
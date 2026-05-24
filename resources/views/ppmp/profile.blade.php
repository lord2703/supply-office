@extends('layouts.admin')
@section('title', 'Profile')
@section('page-title', 'Profile')

@section('content')

<style>
.profile-layout {
    max-width: 680px;
}
.profile-card {
    padding: 32px !important;
}
.profile-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.profile-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--gold, #F5C518), #D4A800);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #000;
    flex-shrink: 0;
    box-shadow: 0 4px 16px rgba(245,197,24,0.3);
}
.profile-info { flex: 1; }
.profile-info h2 {
    font-size: 20px;
    font-weight: 700;
    color: var(--text, #1A1D23);
    margin-bottom: 4px;
}
.profile-info p {
    font-size: 13px;
    color: var(--muted, #6B7280);
    margin-bottom: 8px;
}
.role-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(245,197,24,0.12);
    border: 1px solid rgba(245,197,24,0.3);
    color: #92700A;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 20px;
}
.btn-edit-profile {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 18px;
    background: var(--card-bg, #fff);
    border: 1.5px solid var(--border, #E5E7EB);
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text, #1A1D23);
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: background 0.2s, border-color 0.2s;
}
.btn-edit-profile:hover {
    background: #F8F9FC;
    border-color: var(--gold, #F5C518);
}
.profile-divider {
    height: 1px;
    background: var(--border, #E5E7EB);
    margin: 20px 0;
}
.profile-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
@media (max-width: 560px) {
    .profile-form-grid { grid-template-columns: 1fr; }
}
.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted, #6B7280);
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 14px;
    background: var(--input-bg, #F8F9FC);
    border: 1.5px solid var(--border, #E5E7EB);
    border-radius: 10px;
    font-size: 13.5px;
    color: var(--text, #1A1D23);
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.form-group input:focus {
    border-color: var(--gold, #F5C518);
    box-shadow: 0 0 0 3px rgba(245,197,24,0.12);
    background: #fff;
}
.input-readonly {
    background: var(--input-bg, #F8F9FC) !important;
    color: var(--muted, #6B7280) !important;
    cursor: not-allowed;
}
.profile-save-row {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 8px;
}
.btn-save-profile {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 22px;
    background: linear-gradient(135deg, var(--gold, #F5C518), #D4A800);
    color: #000;
    font-size: 13px;
    font-weight: 700;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: opacity 0.2s, transform 0.15s;
}
.btn-save-profile:hover { opacity: 0.9; transform: translateY(-1px); }
.btn-cancel-edit {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 18px;
    background: var(--card-bg, #fff);
    border: 1.5px solid var(--border, #E5E7EB);
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text, #1A1D23);
    cursor: pointer;
    font-family: 'Inter', sans-serif;
}
.section-sub-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--text, #1A1D23);
    margin-bottom: 12px;
}
.security-row {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: var(--input-bg, #F8F9FC);
    border: 1.5px solid var(--border, #E5E7EB);
    border-radius: 12px;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: border-color 0.2s, background 0.2s;
}
.security-row:hover {
    border-color: var(--gold, #F5C518);
    background: #FFFBEB;
}
.security-row-left { display: flex; align-items: center; gap: 14px; }
.security-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: rgba(245,197,24,0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    color: #92700A;
    flex-shrink: 0;
}
.security-title {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: var(--text, #1A1D23);
}
.security-desc {
    display: block;
    font-size: 12px;
    color: var(--muted, #6B7280);
    margin-top: 2px;
}
/* Modal */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.modal-card {
    background: var(--card-bg, #fff);
    border-radius: 16px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
}
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px 16px;
    border-bottom: 1px solid var(--border, #E5E7EB);
}
.modal-header h3 {
    font-size: 15px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}
.modal-close {
    background: none;
    border: none;
    font-size: 16px;
    cursor: pointer;
    color: var(--muted, #6B7280);
    padding: 4px;
}
.modal-body { padding: 20px 24px; display: flex; flex-direction: column; gap: 14px; }
.modal-footer {
    padding: 16px 24px 20px;
    border-top: 1px solid var(--border, #E5E7EB);
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
.pw-field-wrapper { position: relative; display: flex; align-items: center; }
.pw-field-wrapper input { padding-right: 42px !important; }
.pw-eye {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    color: var(--muted, #6B7280);
    font-size: 14px;
    padding: 4px;
}
.pw-eye:hover { color: var(--gold, #F5C518); }
</style>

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
                    <i class="fas fa-id-badge"></i>
                    {{ Auth::user()->isAdmin() ? 'Supply Officer' : 'PPMP Officer' }}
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
                    <label>Full Name</label>
                    <input type="text" name="name"
                           value="{{ Auth::user()->name }}"
                           id="profileName" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           value="{{ Auth::user()->email }}"
                           id="profileEmail" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <input type="text"
                           value="{{ Auth::user()->isAdmin() ? 'Supply Officer' : 'PPMP Officer' }}"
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

{{-- Change Password Modal --}}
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
                        <button type="button" class="pw-eye" onclick="togglePw('currentPw',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <span style="font-size:12px;color:#EF4444;margin-top:4px;display:block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="form-group">
                    <label>New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="newPw"
                               placeholder="At least 8 characters" required>
                        <button type="button" class="pw-eye" onclick="togglePw('newPw',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="confirmPw"
                               placeholder="Repeat new password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('confirmPw',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="closePasswordModal()">Cancel</button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-floppy-disk"></i> Update Password
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function toggleEdit() {
    const fields  = ['profileName', 'profileEmail'];
    const saveRow = document.getElementById('saveRow');
    const editing = saveRow.style.display === 'flex';
    fields.forEach(id => {
        const el = document.getElementById(id);
        el.readOnly = editing;
        el.classList.toggle('input-readonly', editing);
    });
    saveRow.style.display = editing ? 'none' : 'flex';
}
function openPasswordModal()  { document.getElementById('passwordModal').style.display = 'flex'; }
function closePasswordModal() { document.getElementById('passwordModal').style.display = 'none'; }
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    input.type     = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
});
@if(session('success') || $errors->has('current_password'))
document.addEventListener('DOMContentLoaded', () => {
    @if($errors->has('current_password'))
    openPasswordModal();
    @endif
});
@endif
</script>
@endpush

@endsection
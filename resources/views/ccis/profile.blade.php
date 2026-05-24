@extends('layouts.ccis')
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
                    <i class="fas fa-id-badge"></i>
                    CCIS Department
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
        <form method="POST" action="{{ route('ccis.profile.update') }}" id="profileForm">
            @csrf @method('PUT')
            <div class="profile-form-grid">
                <div class="form-group">
                    <label>Full Name</label>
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
                    <label>Role</label>
                    <input type="text" value="CCIS Department"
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

{{-- Change Password Modal --}}
<div class="modal-overlay" id="passwordModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-lock"></i> Change Password</h3>
            <button type="button" class="modal-close" onclick="closePasswordModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.profile.password.update') }}">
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
</script>
@endpush

@endsection
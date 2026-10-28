<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Profile — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/profile.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Profile'])
        <div class="page-body">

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
                    <label for="profileName">Name</label>
                    <input type="text" name="name" autocomplete="off"
                           value="{{ Auth::user()->name }}"
                           id="profileName" readonly>
                </div>
                <div class="form-group">
                    <label for="profileEmail">Email Address</label>
                    <input type="email" name="email" autocomplete="off"
                           value="{{ Auth::user()->email }}"
                           id="profileEmail" readonly>
                </div>
                <div class="form-group">
                    <label for="profileRole">Role &amp; Permission</label>
                    <input type="text" id="profileRole" autocomplete="off" value="{{ ucfirst(Auth::user()->role) }}"
                           readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label for="profileStatus">Account Status</label>
                    <input type="text" id="profileStatus" autocomplete="off" value="{{ ucfirst(Auth::user()->status) }}"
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

{{-- Change password modal --}}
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
                    <label for="currentPw">Current Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="current_password" id="currentPw" autocomplete="current-password"
                               placeholder="Enter current password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('currentPw', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="newPw">New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="newPw" autocomplete="new-password"
                               placeholder="At least 8 characters" required>
                        <button type="button" class="pw-eye" onclick="togglePw('newPw', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirmPw">Confirm New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="confirmPw" autocomplete="new-password"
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

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = {
    hasPasswordErrors: @json($errors->has('current_password') || $errors->has('password'))
};
</script>
<script src="{{ versioned_asset('js/admin/profile.js') }}"></script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Profile — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/ccis/profile.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="ccis-layout">
    @include('ccis.partials.sidebar')
    <main class="ccis-main">
        @include('ccis.partials.topbar', ['pageTitle' => 'Profile'])
        <div class="ccis-page-body">

<div style="max-width:680px">

    <div class="ccis-card">

        {{-- Avatar Row --}}
        <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;flex-wrap:wrap">
            <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--ccis-primary),var(--ccis-primary-dark));display:flex;align-items:center;justify-content:center;font-size:28px;color:#fff;flex-shrink:0;box-shadow:0 4px 16px rgba(22,163,74,0.3)">
                <i class="fas fa-user"></i>
            </div>
            <div style="flex:1">
                <h2 style="font-size:20px;font-weight:700;color:var(--ccis-text);margin-bottom:4px">{{ Auth::user()->name }}</h2>
                <p style="font-size:13px;color:var(--ccis-muted);margin-bottom:8px">{{ Auth::user()->email }}</p>
                <span style="display:inline-flex;align-items:center;gap:6px;background:var(--ccis-light);border:1px solid #BBF7D0;color:var(--ccis-primary-dark);font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px">
                    <i class="fas fa-id-badge"></i> CCIS Department
                </span>
            </div>
            <button onclick="toggleEdit()"
                    style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;background:#fff;border:1.5px solid var(--ccis-border);border-radius:10px;font-size:13px;font-weight:600;color:var(--ccis-text);cursor:pointer;font-family:'Inter',sans-serif;transition:border-color 0.2s">
                <i class="fas fa-pen"></i> Edit Profile
            </button>
        </div>

        <div class="ccis-divider" style="margin:0 0 20px"></div>

        @if(session('success'))
        <div class="ccis-alert-success" style="margin-bottom:16px">
            <i class="fas fa-circle-check"></i> {{ session('success') }}
        </div>
        @endif
        @if($errors->any())
        <div style="display:flex;align-items:center;gap:8px;padding:11px 14px;border-radius:10px;background:#FEE2E2;border:1px solid #FECACA;color:#DC2626;font-size:13px;margin-bottom:16px">
            <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
        </div>
        @endif

        {{-- Profile Form --}}
        <form method="POST" action="{{ route('ccis.profile.update') }}" id="profileForm">
            @csrf @method('PUT')
            <div class="ccis-profile-grid">
                <div class="ccis-form-group" style="margin:0">
                    <label for="profileName">Full Name</label>
                    <input type="text" name="name" autocomplete="off"
                           value="{{ Auth::user()->name }}"
                           id="profileName" readonly class="ccis-readonly">
                </div>
                <div class="ccis-form-group" style="margin:0">
                    <label for="profileEmail">Email Address</label>
                    <input type="email" name="email" autocomplete="off"
                           value="{{ Auth::user()->email }}"
                           id="profileEmail" readonly class="ccis-readonly">
                </div>
                <div class="ccis-form-group" style="margin:0">
                    <label for="profileRole">Role</label>
                    <input type="text" id="profileRole" autocomplete="off" value="CCIS Department" readonly class="ccis-readonly">
                </div>
                <div class="ccis-form-group" style="margin:0">
                    <label for="profileStatus">Account Status</label>
                    <input type="text" id="profileStatus" autocomplete="off" value="{{ ucfirst(Auth::user()->status) }}" readonly class="ccis-readonly">
                </div>
            </div>
            <div id="saveRow" style="display:none;gap:10px;justify-content:flex-end;margin-top:8px">
                <button type="button" onclick="toggleEdit()" class="ccis-btn ccis-btn-ghost">
                    <i class="fas fa-xmark"></i> Cancel
                </button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>

        <div class="ccis-divider" style="margin:20px 0"></div>

        {{-- Security Settings --}}
        <h3 style="font-size:14px;font-weight:700;color:var(--ccis-text);margin-bottom:12px">Security Settings</h3>

        <button type="button" onclick="openPasswordModal()"
                style="width:100%;display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#FAFBFC;border:1.5px solid var(--ccis-border);border-radius:12px;cursor:pointer;font-family:'Inter',sans-serif;transition:border-color 0.2s">
            <div style="display:flex;align-items:center;gap:14px">
                <div style="width:38px;height:38px;border-radius:10px;background:var(--ccis-light);border:1px solid #BBF7D0;display:flex;align-items:center;justify-content:center;font-size:16px;color:var(--ccis-primary)">
                    <i class="fas fa-lock"></i>
                </div>
                <div style="text-align:left">
                    <span style="display:block;font-size:14px;font-weight:600;color:var(--ccis-text)">Change Password</span>
                    <span style="display:block;font-size:12px;color:var(--ccis-muted);margin-top:2px">Update your account password</span>
                </div>
            </div>
            <i class="fas fa-chevron-right" style="color:var(--ccis-muted);font-size:13px"></i>
        </button>

    </div>
</div>

{{-- Change Password Modal --}}
<div class="ccis-modal" id="passwordModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:440px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-lock"></i> Change Password</span>
            <button class="ccis-modal-close" onclick="closePasswordModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('ccis.profile.password.update') }}">
            @csrf @method('PUT')
            <div class="ccis-modal-body">
                <div class="ccis-form-group">
                    <label for="currentPw">Current Password <span class="ccis-req">*</span></label>
                    <div style="position:relative;display:flex;align-items:center">
                        <input type="password" name="current_password" id="currentPw" autocomplete="current-password"
                               placeholder="Enter current password" required
                               style="padding-right:42px !important">
                        <button type="button" onclick="togglePw('currentPw',this)"
                                style="position:absolute;right:12px;background:none;border:none;cursor:pointer;color:var(--ccis-muted);font-size:14px;padding:4px">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    @error('current_password')
                    <span style="font-size:12px;color:#DC2626;margin-top:4px;display:block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="ccis-form-group">
                    <label for="newPw">New Password <span class="ccis-req">*</span></label>
                    <div style="position:relative;display:flex;align-items:center">
                        <input type="password" name="password" id="newPw" autocomplete="new-password"
                               placeholder="At least 8 characters" required
                               style="padding-right:42px !important">
                        <button type="button" onclick="togglePw('newPw',this)"
                                style="position:absolute;right:12px;background:none;border:none;cursor:pointer;color:var(--ccis-muted);font-size:14px;padding:4px">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label for="confirmPw">Confirm New Password <span class="ccis-req">*</span></label>
                    <div style="position:relative;display:flex;align-items:center">
                        <input type="password" name="password_confirmation" id="confirmPw" autocomplete="new-password"
                               placeholder="Repeat new password" required
                               style="padding-right:42px !important">
                        <button type="button" onclick="togglePw('confirmPw',this)"
                                style="position:absolute;right:12px;background:none;border:none;cursor:pointer;color:var(--ccis-muted);font-size:14px;padding:4px">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="closePasswordModal()">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary">
                    <i class="fas fa-floppy-disk"></i> Update Password
                </button>
            </div>
        </form>
    </div>
</div>

        </div>
    </main>
</div>

<script src="{{ versioned_asset('js/ccis/profile.js') }}"></script>
<script>
@if($errors->has('current_password'))
document.addEventListener('DOMContentLoaded', () => openPasswordModal());
@endif
</script>
</body>
</html>
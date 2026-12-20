{{-- Profile page content of both portals. Needs $portal ('admin.' or 'ccis.') and $signIns. --}}
@php $me = Auth::user(); @endphp

@if(session('success'))
    <div class="alert-success-msg ccis-alert-success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert-error-msg ccis-alert-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
@endif

<div class="profile-grid">
    <div class="section-card ccis-card profile-id">
        <div class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</div>
        <h2>{{ $me->name }}</h2>
        <p>{{ $me->email }}</p>

        <dl class="profile-rows">
            <div><dt>Role</dt><dd>{{ $me->isCcis() ? 'CCIS' : 'Admin' }}</dd></div>
            <div><dt>Member since</dt><dd>{{ $me->created_at?->format('M j, Y') ?? '—' }}</dd></div>
        </dl>

        <button type="button" class="btn-edit-profile" onclick="openModal('profileModal')">Edit Profile</button>
        <button type="button" class="btn-edit-profile" onclick="openModal('passwordModal')">Change Password</button>
        <a href="{{ route($portal . 'guide') }}" class="btn-edit-profile">User Guide</a>
    </div>

    <div class="section-card ccis-card">
        <h3 class="profile-title">Recent sign-ins</h3>
        <ul class="sign-ins">
            @forelse($signIns as $signIn)
            <li>
                <i class="fas {{ $signIn->is_mobile ? 'fa-mobile-screen' : 'fa-desktop' }}" aria-hidden="true"></i>
                <div>
                    <div>{{ $signIn->device }}</div>
                    <small>{{ $signIn->ip_address }}</small>
                </div>
                <div class="sign-in-when">
                    <div>{{ $signIn->created_at->isToday() ? 'Today' : $signIn->created_at->format('M j, Y') }}, {{ $signIn->created_at->format('g:i A') }}</div>
                    @unless($signIn->successful)
                        <small class="failed">Failed</small>
                    @endunless
                </div>
            </li>
            @empty
            <li>No sign-ins recorded yet.</li>
            @endforelse
        </ul>
    </div>
</div>

<div class="modal-overlay ccis-modal" id="profileModal" style="display:none" aria-labelledby="profileModalTitle">
    <div class="modal-card ccis-modal-card" style="max-width:460px">
        <div class="modal-header ccis-modal-header">
            <h3 id="profileModalTitle">Edit Profile</h3>
            <button type="button" class="modal-close ccis-modal-close" onclick="closeModal('profileModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route($portal . 'profile.update') }}">
            @csrf @method('PUT')
            <div class="modal-body ccis-modal-body">
                <div class="form-group ccis-form-group">
                    <label for="profileName">Username <span class="req ccis-req">*</span></label>
                    <input type="text" name="name" id="profileName" autocomplete="username" maxlength="255" value="{{ $me->name }}" required>
                </div>
                <div class="form-group ccis-form-group">
                    <label for="profileEmail">Email <span class="req ccis-req">*</span></label>
                    <input type="email" name="email" id="profileEmail" autocomplete="email" maxlength="255" value="{{ $me->email }}" required>
                </div>
            </div>
            <div class="modal-footer ccis-modal-footer">
                <button type="button" class="btn-cancel-edit ccis-btn" onclick="closeModal('profileModal')">Cancel</button>
                <button type="submit" class="btn-save-profile ccis-btn ccis-btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay ccis-modal" id="passwordModal" style="display:none" aria-labelledby="passwordModalTitle">
    <div class="modal-card ccis-modal-card" style="max-width:460px">
        <div class="modal-header ccis-modal-header">
            <h3 id="passwordModalTitle">Change Password</h3>
            <button type="button" class="modal-close ccis-modal-close" onclick="closeModal('passwordModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route($portal . 'profile.password.update') }}">
            @csrf @method('PUT')
            <div class="modal-body ccis-modal-body">
                <div class="form-group ccis-form-group">
                    <label for="currentPw">Current Password <span class="req ccis-req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="current_password" id="currentPw" autocomplete="current-password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('currentPw', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group ccis-form-group">
                    <label for="newPw">New Password <span class="req ccis-req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="newPw" autocomplete="new-password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('newPw', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group ccis-form-group">
                    <label for="confirmPw">Confirm New Password <span class="req ccis-req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="confirmPw" autocomplete="new-password" required>
                        <button type="button" class="pw-eye" onclick="togglePw('confirmPw', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <small class="ios-hint">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="modal-footer ccis-modal-footer">
                <button type="button" class="btn-cancel-edit ccis-btn" onclick="closeModal('passwordModal')">Cancel</button>
                <button type="submit" class="btn-save-profile ccis-btn ccis-btn-primary">Change Password</button>
            </div>
        </form>
    </div>
</div>

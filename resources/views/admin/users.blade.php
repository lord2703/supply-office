<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Users — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/settings.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
    @include('partials.app-style')
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Users'])
        <div class="page-body">

@if(session('success'))
    <div class="alert-success-msg" style="margin-bottom:16px">
        <i class="fas fa-circle-check"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div class="alert-error-msg" style="margin-bottom:16px">
        <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
    </div>
@endif

<div class="section-card">
    <div class="section-header">
        <button type="button" class="btn-add" onclick="openAddUser()">
            <i class="fas fa-plus"></i> Add User
        </button>
    </div>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td class="item-name-cell">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role === 'ccis' ? 'CCIS' : 'Admin' }}</td>
                    <td>
                        <span class="status-badge {{ $user->status === 'active' ? 'in' : 'out' }}">{{ ucfirst($user->status) }}</span>
                    </td>
                    <td>
                        <div class="action-btns">
                            <button type="button" class="icon-act" title="Edit" aria-label="Edit {{ $user->name }}"
                                    data-url="{{ route('admin.users.update', $user) }}"
                                    data-name="{{ $user->name }}" data-email="{{ $user->email }}"
                                    data-role="{{ $user->role }}" data-status="{{ $user->status }}"
                                    onclick="openEditUser(this)">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button type="button" class="icon-act" title="Reset password" aria-label="Reset password of {{ $user->name }}"
                                    data-url="{{ route('admin.users.reset-password', $user) }}" data-name="{{ $user->name }}"
                                    onclick="openResetPassword(this)">
                                <i class="fas fa-key"></i>
                            </button>
                            @if(Auth::id() !== $user->id)
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                  data-confirm="Delete this user account? They will no longer be able to sign in."
                                  data-confirm-title="Delete User" data-confirm-ok="Delete" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button type="submit" class="icon-act" title="Delete" aria-label="Delete {{ $user->name }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addUserModal" style="display:none" aria-labelledby="addUserModalTitle">
    <div class="modal-card" style="max-width:460px">
        <div class="modal-header">
            <h3 id="addUserModalTitle">Add User</h3>
            <button type="button" class="modal-close" onclick="closeModal('addUserModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.users.store') }}" id="addUserForm">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="addName">Username <span class="req">*</span></label>
                    <input type="text" name="name" id="addName" autocomplete="off" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label for="addEmail">Email <span class="req">*</span></label>
                    <input type="email" name="email" id="addEmail" autocomplete="off" maxlength="255" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="addRole">Role</label>
                        <select name="role" id="addRole" required>
                            <option value="ccis">CCIS</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="addStatus">Status</label>
                        <select name="status" id="addStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="addPw">Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="addPw" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" onclick="togglePw('addPw', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="addPwConfirm">Confirm Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="addPwConfirm" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" onclick="togglePw('addPwConfirm', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <small class="ios-hint">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn-add">Add User</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editUserModal" style="display:none" aria-labelledby="editUserModalTitle">
    <div class="modal-card" style="max-width:460px">
        <div class="modal-header">
            <h3 id="editUserModalTitle">Edit User</h3>
            <button type="button" class="modal-close" onclick="closeModal('editUserModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="" id="editUserForm">
            @csrf @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label for="editName">Username <span class="req">*</span></label>
                    <input type="text" name="name" id="editName" autocomplete="off" maxlength="255" required>
                </div>
                <div class="form-group">
                    <label for="editEmail">Email <span class="req">*</span></label>
                    <input type="email" name="email" id="editEmail" autocomplete="off" maxlength="255" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editRole">Role</label>
                        <select name="role" id="editRole" required>
                            <option value="ccis">CCIS</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editStatus">Status</label>
                        <select name="status" id="editStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editUserModal')">Cancel</button>
                <button type="submit" class="btn-add">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="resetPwModal" style="display:none" aria-labelledby="resetPwModalTitle">
    <div class="modal-card" style="max-width:460px">
        <div class="modal-header">
            <h3 id="resetPwModalTitle">Reset Password</h3>
            <button type="button" class="modal-close" onclick="closeModal('resetPwModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="" id="resetPwForm">
            @csrf @method('PUT')
            <div class="modal-body">
                <div class="ios-note" id="resetPwUser"></div>
                <div class="form-group">
                    <label for="resetPw">New Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password" id="resetPw" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" onclick="togglePw('resetPw', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="resetPwConfirm">Confirm Password <span class="req">*</span></label>
                    <div class="pw-field-wrapper">
                        <input type="password" name="password_confirmation" id="resetPwConfirm" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="pw-eye" onclick="togglePw('resetPwConfirm', this)" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <small class="ios-hint">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('resetPwModal')">Cancel</button>
                <button type="submit" class="btn-add">Reset Password</button>
            </div>
        </form>
    </div>
</div>

        </div>
    </main>
</div>

<script src="{{ versioned_asset('js/admin/users.js') }}"></script>
</body>
</html>

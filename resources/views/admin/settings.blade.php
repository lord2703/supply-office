<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Settings — UA-TLMC</title>
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin/settings.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha384-/o6I2CkkWC//PSjvWC/eYN7l3xM3tJm8ZzVkCOfp//W05QcE3mlGskpoHB6XqI+B" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Settings'])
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

<div class="settings-layout">

    {{-- System settings --}}
    <div class="section-card">
        <div class="section-title-row" style="margin-bottom:20px">
            <i class="fas fa-gear"></i>
            <h3>System Settings</h3>
        </div>
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf @method('PUT')
            <div class="settings-group">
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldSystemName">System Name</label>
                        <small>Name displayed across the system</small>
                    </div>
                    <input type="text" name="system_name" id="fieldSystemName" autocomplete="off"
                           value="{{ $settings['system_name'] ?? 'Supply Office' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldInstitution">Institution</label>
                        <small>University or campus name</small>
                    </div>
                    <input type="text" name="institution" id="fieldInstitution" autocomplete="off"
                           value="{{ $settings['institution'] ?? 'University of Antique – TLMC' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldLowStock">Low Stock Threshold</label>
                        <small>Default minimum before "Low Stock" triggers</small>
                    </div>
                    <input type="number" name="low_stock_threshold" id="fieldLowStock" autocomplete="off" min="1" style="width:120px"
                           value="{{ $settings['low_stock_threshold'] ?? 10 }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldPerPage">Items Per Page</label>
                        <small>Number of rows shown in tables</small>
                    </div>
                    <select name="per_page" id="fieldPerPage">
                        @foreach([10,15,20,25,50] as $n)
                            <option value="{{ $n }}" {{ ($settings['per_page'] ?? 15) == $n ? 'selected' : '' }}>
                                {{ $n }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="settings-save-row">
                <button type="submit" class="btn-save-settings">
                    <i class="fas fa-floppy-disk"></i> Save Settings
                </button>
            </div>
        </form>
    </div>

    {{-- User management --}}
    <div class="inv-layout" style="margin-top:24px">

        {{-- Left: Users Table --}}
        <div class="inv-main">
            <div class="section-card">
                <div class="section-title-row" style="margin-bottom:16px">
                    <i class="fas fa-users-gear"></i>
                    <h3>User Management</h3>
                </div>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $i => $user)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td class="item-name-cell">{{ $user->name }}</td>
                                <td style="color:var(--muted);font-size:13px">{{ $user->email }}</td>
                                <td>
                                    @php
                                        $roleColors = [
                                            'admin' => 'background:rgba(217,98,43,0.12);color:#9A3F14',
                                            'ccis'  => 'background:rgba(46,140,93,0.12);color:#1F6B45',
                                        ];
                                        $rc = $roleColors[$user->role] ?? 'background:#F1F5F9;color:#475569';
                                    @endphp
                                    <span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:600;{{ $rc }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge {{ $user->status === 'active' ? 'in' : 'out' }}">
                                        <i class="fas {{ $user->status === 'active' ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                                        {{ ucfirst($user->status) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-edit" title="Edit"
                                                onclick="openEditUser({{ $user }})">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        @if(Auth::id() !== $user->id)
                                        <form method="POST"
                                              action="{{ route('admin.settings.users.destroy', $user->id) }}"
                                              data-confirm="Delete this user account? They will no longer be able to sign in."
                                  data-confirm-title="Delete User" data-confirm-ok="Delete" data-confirm-variant="danger">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="empty-row">
                                    <i class="fas fa-users"></i> No users found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right: Add / Edit User Form --}}
        <div class="inv-side">
            <div class="section-card" id="userFormCard">
                <div class="section-title-row" style="margin-bottom:20px">
                    <i class="fas fa-user-plus"></i>
                    <h3 id="userFormTitle">Add New User</h3>
                </div>

                <form method="POST" action="{{ route('admin.settings.users.store') }}" id="userForm">
                    @csrf
                    <input type="hidden" name="_method" id="userFormMethod" value="POST">

                    <div class="form-group">
                        <label for="uFieldName">Username <span class="req">*</span></label>
                        <input type="text" name="name" id="uFieldName" autocomplete="off"
                               placeholder="e.g., admin, ccis" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldEmail">Email Address <span class="req">*</span></label>
                        <input type="email" name="email" id="uFieldEmail" autocomplete="off"
                               placeholder="user@ua-tlmc.edu.ph" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldRole">Role <span class="req">*</span></label>
                        <select name="role" id="uFieldRole" required>
                            <option value="admin">Admin (Supply Officer)</option>
                            <option value="ccis">CCIS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uFieldStatus">Status <span class="req">*</span></label>
                        <select name="status" id="uFieldStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="uFieldPw">Password
                            <span id="pwRequired" class="req">*</span>
                            <small id="pwNote" style="display:none;color:var(--muted)">(leave blank to keep)</small>
                        </label>
                        <input type="password" name="password" id="uFieldPw" autocomplete="new-password"
                               placeholder="Min. 8 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="uFieldPwConfirm">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="uFieldPwConfirm" autocomplete="new-password"
                               placeholder="Repeat password">
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-cancel" id="uCancelBtn"
                                onclick="resetUserForm()" style="display:none">
                            <i class="fas fa-xmark"></i> Cancel
                        </button>
                        <button type="submit" class="btn-add" id="uSubmitBtn">
                            <i class="fas fa-user-plus"></i>
                            <span id="uSubmitLabel">Add User</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</div>

        </div>
    </main>
</div>

<script>
window.PAGE_CONFIG = { storeUrl: '{{ route("admin.settings.users.store") }}' };
</script>
<script src="{{ versioned_asset('js/admin/settings.js') }}"></script>
</body>
</html>
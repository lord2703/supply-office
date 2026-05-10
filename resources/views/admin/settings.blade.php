@extends('layouts.admin')
@section('title', 'Settings')
@section('page-title', 'Settings')

@section('content')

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

    {{-- System Settings --}}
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
                        <span>System Name</span>
                        <small>Name displayed across the system</small>
                    </div>
                    <input type="text" name="system_name"
                           value="{{ $settings['system_name'] ?? 'Supply Office' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Institution</span>
                        <small>University or campus name</small>
                    </div>
                    <input type="text" name="institution"
                           value="{{ $settings['institution'] ?? 'University of Antique – TLMC' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Low Stock Threshold</span>
                        <small>Default minimum before "Low Stock" triggers</small>
                    </div>
                    <input type="number" name="low_stock_threshold" min="1" style="width:120px"
                           value="{{ $settings['low_stock_threshold'] ?? 10 }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <span>Items Per Page</span>
                        <small>Number of rows shown in tables</small>
                    </div>
                    <select name="per_page">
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

    {{-- User Management --}}
    <div class="inv-layout">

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
                                <th>Name</th>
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
                                <td>{{ $user->email }}</td>
                                <td>
                                    <span class="role-badge {{ $user->role }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge {{ $user->status === 'active' ? 'in' : 'out' }}">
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
                                              onsubmit="return confirm('Delete this user?')">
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
                        <label>Full Name <span class="req">*</span></label>
                        <input type="text" name="name" id="uFieldName"
                               placeholder="e.g., Juan Dela Cruz" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address <span class="req">*</span></label>
                        <input type="email" name="email" id="uFieldEmail"
                               placeholder="user@supply-office.com" required>
                    </div>
                    <div class="form-group">
                        <label>Role <span class="req">*</span></label>
                        <select name="role" id="uFieldRole" required>
                            <option value="admin">Admin (Supply Officer)</option>
                            <option value="ppmp">PPMP</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status <span class="req">*</span></label>
                        <select name="status" id="uFieldStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password <span id="pwRequired" class="req">*</span>
                            <small id="pwNote" style="display:none;color:var(--muted)">(leave blank to keep)</small>
                        </label>
                        <input type="password" name="password" id="uFieldPw"
                               placeholder="Min. 8 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="password_confirmation"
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

    </div>{{-- end inv-layout --}}

</div>

<script>
function openEditUser(u) {
    document.getElementById('userFormTitle').textContent  = 'Edit User';
    document.getElementById('userFormMethod').value       = 'PUT';
    document.getElementById('uFieldName').value           = u.name;
    document.getElementById('uFieldEmail').value          = u.email;
    document.getElementById('uFieldRole').value           = u.role;
    document.getElementById('uFieldStatus').value         = u.status;
    document.getElementById('uFieldPw').value             = '';
    document.getElementById('uFieldPw').required          = false;
    document.getElementById('pwRequired').style.display   = 'none';
    document.getElementById('pwNote').style.display       = 'inline';
    document.getElementById('uSubmitLabel').textContent   = 'Update User';
    document.getElementById('uSubmitBtn').className       = 'btn-add btn-update';
    document.getElementById('uCancelBtn').style.display   = 'flex';
    document.getElementById('userForm').action            = '/admin/settings/users/' + u.id;
    document.getElementById('userFormCard').scrollIntoView({ behavior: 'smooth' });
}

function resetUserForm() {
    document.getElementById('userFormTitle').textContent  = 'Add New User';
    document.getElementById('userFormMethod').value       = 'POST';
    document.getElementById('userForm').reset();
    document.getElementById('userForm').action            = '{{ route("admin.settings.users.store") }}';
    document.getElementById('uFieldPw').required          = true;
    document.getElementById('pwRequired').style.display   = 'inline';
    document.getElementById('pwNote').style.display       = 'none';
    document.getElementById('uSubmitLabel').textContent   = 'Add User';
    document.getElementById('uSubmitBtn').className       = 'btn-add';
    document.getElementById('uCancelBtn').style.display   = 'none';
}
</script>

@endsection
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Departments — UA-TLMC</title>
    <link rel="stylesheet" href="{{ asset('css/admin/partials/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/partials/topbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/departments.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="layout">
    @include('admin.partials.sidebar')
    <main class="main">
        @include('admin.partials.topbar', ['pageTitle' => 'Departments'])
        <div class="page-body">

<div class="inv-layout">

    {{-- Left: Table --}}
    <div class="inv-main">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-building"></i>
                    <h3>Department Records</h3>
                </div>
                <div class="search-box">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="text" id="searchInput" placeholder="Search departments...">
                </div>
            </div>

            @if(session('success'))
                <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif

            <div class="table-wrapper">
                <table class="data-table" id="deptTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Total Transactions</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $i => $dept)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="item-name-cell">{{ $dept->name }}</td>
                            <td>{{ $dept->description ?? '—' }}</td>
                            <td>
                                <span class="txn-id">{{ $dept->transactions_count }} txns</span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-edit" onclick="DeptForm.openEdit({{ $dept }})" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.departments.destroy', $dept->id) }}"
                                          onsubmit="return confirm('Delete this department?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-delete" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="empty-row">
                                <i class="fas fa-building"></i> No departments yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($departments->hasPages())
                <div class="pagination-wrap">{{ $departments->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Right: Add/Edit Form --}}
    <div class="inv-side">
        <div class="section-card" id="deptFormCard">
            <div class="section-title-row" style="margin-bottom:20px">
                <i class="fas fa-circle-plus"></i>
                <h3 id="formTitle">Add Department</h3>
            </div>

            @if($errors->any())
                <div class="alert-error-msg">
                    <i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.departments.store') }}" id="deptForm">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-group">
                    <label>Department Name <span class="req">*</span></label>
                    <input type="text" name="name" id="fieldName"
                           placeholder="e.g., Registrar" required
                           value="{{ old('name') }}">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="fieldDesc" rows="3"
                              placeholder="Brief description...">{{ old('description') }}</textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelEdit"
                            onclick="DeptForm.reset()" style="display:none">
                        <i class="fas fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="btn-add" id="submitBtn">
                        <i class="fas fa-plus"></i>
                        <span id="submitLabel">Add Department</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
const DeptForm = (() => {
    const form       = document.getElementById('deptForm');
    const formCard   = document.getElementById('deptFormCard');
    const formTitle  = document.getElementById('formTitle');
    const formMethod = document.getElementById('formMethod');
    const cancelBtn  = document.getElementById('cancelEdit');
    const submitBtn  = document.getElementById('submitBtn');
    const submitLbl  = document.getElementById('submitLabel');
    const fieldName  = document.getElementById('fieldName');
    const fieldDesc  = document.getElementById('fieldDesc');

    function openEdit(d) {
        formTitle.textContent   = 'Edit Department';
        formMethod.value        = 'PUT';
        fieldName.value         = d.name;
        fieldDesc.value         = d.description ?? '';
        submitLbl.textContent   = 'Update Department';
        submitBtn.className     = 'btn-add btn-update';
        cancelBtn.style.display = 'flex';
        form.action             = '/admin/departments/' + d.id;
        formCard.scrollIntoView({ behavior: 'smooth' });
    }

    function reset() {
        formTitle.textContent   = 'Add Department';
        formMethod.value        = 'POST';
        form.reset();
        form.action             = '{{ route("admin.departments.store") }}';
        submitLbl.textContent   = 'Add Department';
        submitBtn.className     = 'btn-add';
        cancelBtn.style.display = 'none';
    }

    return { openEdit, reset };
})();

document.getElementById('searchInput').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#deptTable tbody tr').forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

        </div>
    </main>
</div>

<script src="{{ asset('js/admin/departments.js') }}"></script>
</body>
</html>

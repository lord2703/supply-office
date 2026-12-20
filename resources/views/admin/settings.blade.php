<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Settings — UA-TLMC</title>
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
                    </div>
                    <input type="text" name="system_name" id="fieldSystemName" autocomplete="off"
                           value="{{ $settings['system_name'] ?? 'Supply Office' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldInstitution">Institution</label>
                    </div>
                    <input type="text" name="institution" id="fieldInstitution" autocomplete="off"
                           value="{{ $settings['institution'] ?? 'University of Antique – TLMC' }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldLowStock">Low Stock Threshold</label>
                    </div>
                    <input type="number" name="low_stock_threshold" id="fieldLowStock" autocomplete="off" min="1" style="width:120px"
                           value="{{ $settings['low_stock_threshold'] ?? 10 }}">
                </div>
                <div class="settings-row">
                    <div class="settings-label">
                        <label for="fieldPerPage">Items Per Page</label>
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

</div>

        </div>
    </main>
</div>

</body>
</html>
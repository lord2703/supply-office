        {{-- Topbar --}}
        <header class="ccis-topbar">
            <div class="ccis-topbar-left">
                <button class="ccis-toggle" id="ccisToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="ccis-breadcrumb">
                    <span>CCIS Portal</span>
                    <i class="fas fa-chevron-right" style="font-size:10px;margin:0 6px;opacity:0.5"></i>
                    <span>{{ $pageTitle ?? 'Dashboard' }}</span>
                </div>
            </div>
            <div class="ccis-topbar-right">
                <span class="ccis-date"><i class="fas fa-calendar-days"></i> <span id="ccisDate"></span></span>

                {{-- Notification Bell --}}
                <div class="ccis-notif-wrap" id="ccisNotifWrap">
                    <button class="ccis-notif-btn" id="ccisNotifBtn">
                        <i class="fas fa-bell"></i>
                        <span class="ccis-notif-badge" id="ccisNotifBadge" style="display:none">0</span>
                    </button>
                    <div class="ccis-notif-dropdown" id="ccisNotifDropdown" style="display:none">
                        <div class="ccis-notif-header">
                            <span>Notifications</span>
                            <button id="ccisMarkAll" class="ccis-mark-all">Mark all read</button>
                        </div>
                        <div class="ccis-notif-list" id="ccisNotifList">
                            <div class="ccis-notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>
                        </div>
                    </div>
                </div>

                <div class="ccis-topbar-user">
                    <div class="ccis-topbar-avatar"><i class="fas fa-user"></i></div>
                    <div>
                        <span style="font-size:13px;font-weight:600">{{ Auth::user()->name }}</span>
                        <span style="font-size:11px;color:#86efac;display:block">CCIS</span>
                    </div>
                </div>
            </div>
        </header>

<script src="{{ asset('js/ccis/partials/topbar.js') }}"></script>

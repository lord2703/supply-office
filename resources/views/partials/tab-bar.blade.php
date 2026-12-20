{{-- Bottom tabs on phones. Each of $tabs: route, active pattern, icon, label, count. $more: patterns behind "More". --}}
<nav class="ios-tabbar" aria-label="Main">
    @foreach($tabs as [$route, $pattern, $icon, $label, $count])
    <a href="{{ route($route) }}" class="ios-tab {{ request()->routeIs($pattern) ? 'active' : '' }}"
       @if(request()->routeIs($pattern)) aria-current="page" @endif>
        <i class="fas {{ $icon }}" aria-hidden="true"></i>
        {{ $label }}
        @if($count > 0)
        <span class="ios-tab-count" title="{{ $count }} waiting">{{ $count > 99 ? '99+' : $count }}</span>
        @endif
    </a>
    @endforeach
    @isset($more)
    <button type="button" class="ios-tab {{ request()->routeIs(...$more) ? 'active' : '' }}" data-ios-more>
        <i class="fas fa-ellipsis" aria-hidden="true"></i>
        More
    </button>
    @endisset
</nav>

{{-- User guide content of both portals. Needs $portal ('admin.' or 'ccis.') and $guide. --}}
<div class="section-card ccis-card guide-top">
    <div>
        <h3>New here?</h3>
        <p>The tour points at each part of the menu and says what it is for. It takes about a minute.</p>
    </div>
    <a href="{{ route($portal . 'dashboard', ['tour' => 1]) }}" class="btn-save-profile ccis-btn ccis-btn-primary">Start the tour</a>
</div>

<div class="guide-search">
    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
    <input type="search" id="guideSearch" autocomplete="off" placeholder="Search the guide" aria-label="Search the guide">
</div>

@foreach($guide as $part)
<section class="guide-part">
    <h2>{{ $part['title'] }}</h2>
    @if($part['intro'])
    <div class="guide-text guide-intro">{!! $part['intro'] !!}</div>
    @endif
    <div class="section-card ccis-card guide-list">
        @foreach($part['topics'] as $topic)
        <details class="guide-topic" id="{{ $topic['id'] }}">
            <summary>{{ $topic['title'] }} <i class="fas fa-chevron-right" aria-hidden="true"></i></summary>
            <div class="guide-text">
                {!! $topic['html'] !!}
                @if($topic['url'])
                <a href="{{ $topic['url'] }}" class="guide-open">Open this page <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                @endif
            </div>
        </details>
        @endforeach
    </div>
</section>
@endforeach

<p class="guide-none" id="guideNone" role="status" hidden>Nothing in the guide matches that. Try a shorter word, such as “approve” or “stock”.</p>

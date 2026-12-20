{{-- Period filter of a report. Needs $tab (iur or ris), $dateFrom and $dateTo. --}}
@php
    use App\Support\ReportPeriod;

    [$month, $year] = ReportPeriod::monthAndYear($dateFrom, $dateTo);
@endphp
<div class="section-card" style="margin-bottom:20px">
    <div class="section-title-row" style="margin-bottom:16px">
        <i class="fas fa-calendar-days"></i>
        <h3>Report Period: {{ ReportPeriod::label($dateFrom, $dateTo) }}</h3>
    </div>
    <form method="GET" action="{{ route('admin.reports.index') }}" id="{{ $tab }}FilterForm" data-period-form>
        <input type="hidden" name="tab" value="{{ $tab }}">

        <div class="period-buttons" role="group" aria-label="Quick periods">
            <button type="button" class="period-btn {{ !$dateFrom && !$dateTo ? 'active' : '' }}" data-from="" data-to="">All Dates</button>
            @foreach(ReportPeriod::quick() as $label => [$from, $to])
            <button type="button" class="period-btn {{ $dateFrom === $from && $dateTo === $to ? 'active' : '' }}" data-from="{{ $from }}" data-to="{{ $to }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="period-fields">
            <div class="form-group">
                <label for="{{ $tab }}Month">Month</label>
                <select id="{{ $tab }}Month" class="filter-select" data-period-month>
                    <option value="">Choose a month</option>
                    @foreach(range(1, 12) as $number)
                    <option value="{{ $number }}" @selected($month === $number)>{{ \Carbon\Carbon::create(2000, $number)->format('F') }}</option>
                    @endforeach
                    <option value="0" @selected($month === 0)>Whole year</option>
                </select>
            </div>
            <div class="form-group">
                <label for="{{ $tab }}Year">Year</label>
                <select id="{{ $tab }}Year" class="filter-select" data-period-year>
                    @foreach(collect(ReportPeriod::years())->push($year)->filter()->unique()->sortDesc() as $option)
                    <option value="{{ $option }}" @selected($option === ($year ?? now()->year))>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="{{ $tab }}DateFrom">Date From</label>
                <input type="date" name="date_from" id="{{ $tab }}DateFrom" value="{{ $dateFrom }}">
            </div>
            <div class="form-group">
                <label for="{{ $tab }}DateTo">Date To</label>
                <input type="date" name="date_to" id="{{ $tab }}DateTo" value="{{ $dateTo }}">
            </div>
            <button type="submit" class="btn-add"><i class="fas fa-filter"></i> Filter</button>
            <a href="{{ route('admin.reports.index', ['tab' => $tab]) }}" class="btn-cancel" data-no-ajax><i class="fas fa-rotate-left"></i> Reset</a>
        </div>
    </form>
</div>

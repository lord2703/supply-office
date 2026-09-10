{{-- CCIS — Purchase Request tab --}}
<div class="ccis-stat-grid">
    <div class="ccis-stat-card blue">
        <div class="ccis-stat-icon"><i class="fas fa-file-invoice"></i></div>
        <div><div class="ccis-stat-label">Total</div><div class="ccis-stat-value">{{ $totalPr }}</div></div>
    </div>
    <div class="ccis-stat-card amber">
        <div class="ccis-stat-icon"><i class="fas fa-clock"></i></div>
        <div><div class="ccis-stat-label">Pending Review</div><div class="ccis-stat-value">{{ $pending }}</div></div>
    </div>
    <div class="ccis-stat-card green">
        <div class="ccis-stat-icon"><i class="fas fa-circle-check"></i></div>
        <div><div class="ccis-stat-label">Approved</div><div class="ccis-stat-value">{{ $approved }}</div></div>
    </div>
    <div class="ccis-stat-card red">
        <div class="ccis-stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div><div class="ccis-stat-label">Rejected</div><div class="ccis-stat-value">{{ $rejected }}</div></div>
    </div>
</div>

<div class="ccis-card">
    <div class="ccis-card-header">
        <div class="ccis-card-title"><i class="fas fa-file-invoice"></i> My Purchase Requests</div>
        <button type="button" class="ccis-btn ccis-btn-primary" onclick="PrForm.open()">
            <i class="fas fa-plus"></i> New Purchase Request
        </button>
    </div>

    <div class="ccis-table-wrapper">
        <table class="ccis-table">
            <thead>
                <tr>
                    <th>PR No.</th><th>Item</th><th>Qty</th><th>Quarter</th>
                    <th>Status</th><th>Reviewed By</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prs as $pr)
                <tr>
                    <td>PR-{{ str_pad($pr->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td style="font-weight:600">
                        {{ $pr->item_description }}
                        @if($pr->status === 'rejected' && $pr->review_remarks)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px">{{ $pr->review_remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $pr->quantity }} {{ $pr->unit }}</td>
                    <td>{{ $pr->quarter }} {{ $pr->fiscal_year }}</td>
                    <td>
                        <span class="ccis-status {{ $pr->status === 'approved' ? 'approved' : ($pr->status === 'rejected' ? 'disapproved' : 'pending') }}">
                            {{ ucfirst($pr->status) }}
                        </span>
                    </td>
                    <td>{{ $pr->approver->name ?? '—' }}</td>
                    <td>
                        @if($pr->status === 'approved')
                        <a href="{{ route('admin.pr.print', $pr->id) }}" target="_blank" class="ccis-btn ccis-btn-ghost ccis-btn-sm">
                            <i class="fas fa-print"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="ccis-empty-row"><i class="fas fa-file-invoice"></i> No purchase requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($prs->hasPages())
    <div class="ccis-pagination">{{ $prs->links() }}</div>
    @endif
</div>

{{-- New PR Modal --}}
<div class="ccis-modal" id="newPrModal" style="display:none">
    <div class="ccis-modal-card" style="max-width:560px">
        <div class="ccis-modal-header">
            <span><i class="fas fa-file-invoice"></i> New Purchase Request</span>
            <button type="button" class="ccis-modal-close" onclick="PrForm.close()"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="{{ route('ccis.procurement.pr.store') }}" id="newPrForm" onsubmit="return PrForm.validate()">
            @csrf
            <div class="ccis-modal-body">
                <label style="font-size:12.5px;font-weight:600;color:var(--ccis-muted);display:block;margin-bottom:8px">
                    Items <span class="ccis-req">*</span>
                </label>
                <div class="ccis-form-group item-search-wrap" style="margin-bottom:10px">
                    <input type="text" id="prItemSearchInput" autocomplete="off"
                           placeholder="Type an item name to search, then click it to add...">
                    <div class="item-search-dropdown" id="prItemSearchResults" style="display:none"></div>
                </div>
                <div id="prSelectedItemsList">
                    <div class="selected-items-empty" id="prSelectedItemsEmpty">No items added yet — search the catalog above.</div>
                </div>

                @php
                    $prItemCatalog = $items->map(fn($i) => ['id' => $i->id, 'name' => $i->name, 'category' => $i->category, 'unit' => $i->unit]);
                @endphp
                <script>window.PR_ITEM_CATALOG = @json($prItemCatalog);</script>

                <div class="ccis-form-row">
                    <div class="ccis-form-group">
                        <label>Quarter <span class="ccis-req">*</span></label>
                        <select name="quarter" required>
                            <option value="">Quarter</option>
                            @foreach(['Q1','Q2','Q3','Q4'] as $q)
                            <option value="{{ $q }}">{{ $q }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ccis-form-group">
                        <label>Fiscal Year <span class="ccis-req">*</span></label>
                        <input type="number" name="fiscal_year" min="2020" required value="{{ date('Y') }}">
                    </div>
                </div>
                <div class="ccis-form-group">
                    <label>Purpose / Remarks</label>
                    <textarea name="remarks" rows="3" placeholder="Optional notes for the Supply Office..."></textarea>
                </div>
            </div>
            <div class="ccis-modal-footer">
                <button type="button" class="ccis-btn ccis-btn-ghost" onclick="PrForm.close()">Cancel</button>
                <button type="submit" class="ccis-btn ccis-btn-primary"><i class="fas fa-paper-plane"></i> Submit for Review</button>
            </div>
        </form>
    </div>
</div>
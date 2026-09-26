
{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total IAR</span>
            <span class="stat-value">{{ $totalIar }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clipboard-list"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-magnifying-glass"></i></div>
        <div class="stat-info">
            <span class="stat-label">For Inspection</span>
            <span class="stat-value">{{ $forInspection }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-magnifying-glass"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Accepted</span>
            <span class="stat-value">{{ $accepted }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-check"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Rejected</span>
            <span class="stat-value">{{ $rejected }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-clipboard-list"></i>
            <h3>Inspection & Acceptance Reports</h3>
        </div>
        <div class="proc-filters">
            <select id="statusFilter" class="filter-select">
                <option value="">All Status</option>
                <option value="for_inspection">For Inspection</option>
                <option value="accepted">Accepted</option>
                <option value="rejected">Rejected</option>
                <option value="partial">Partial</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" autocomplete="off" placeholder="Search IAR...">
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
    @endif

    <div class="table-wrapper">
        <table class="data-table" id="iarTable">
            <thead>
                <tr>
                    <th>IAR No.</th>
                    <th>PO No.</th>
                    <th>Item / Description</th>
                    <th>Qty Delivered</th>
                    <th>Qty Accepted</th>
                    <th>Inspected By</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($iars as $iar)
                <tr data-status="{{ $iar->status }}">
                    <td><span class="pr-id">IAR-{{ str_pad($iar->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                    <td><span class="pr-id">PO-{{ str_pad($iar->purchaseOrder->id ?? 0, 4, '0', STR_PAD_LEFT) }}</span></td>
                    <td class="item-name-cell">
                        {{ $iar->item_description }}
                        @if($iar->rejection_reason)
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px;font-weight:500">
                            <i class="fas fa-comment"></i> {{ $iar->status === 'rejected' ? 'CCIS rejected' : 'Previously rejected' }}: {{ $iar->rejection_reason }}
                        </div>
                        @elseif($iar->status === 'rejected')
                        <div style="font-size:11.5px;color:#DC2626;margin-top:3px;font-weight:500">CCIS rejected this delivery (no reason given)</div>
                        @endif
                        @if($iar->status === 'for_inspection')
                        <div style="font-size:11.5px;color:#64748B;margin-top:3px">Waiting for CCIS to inspect{{ $iar->redelivery_count ? ' the redelivery' : '' }}</div>
                        @elseif($iar->remarks)
                        <div style="font-size:11.5px;color:#64748B;margin-top:3px">{{ $iar->remarks }}</div>
                        @endif
                    </td>
                    <td>{{ $iar->quantity_delivered }}</td>
                    <td>{{ $iar->quantity_accepted ?? '—' }}</td>
                    <td>{{ $iar->inspector->name ?? '—' }}</td>
                    <td>{{ $iar->created_at->format('M d, Y') }}</td>
                    <td>
                        <span class="proc-status {{ $iar->status }}">
                            {{ ucfirst(str_replace('_', ' ', $iar->status)) }}
                        </span>
                        @if($iar->redelivery_count)
                        <div style="font-size:11px;color:#64748B;margin-top:3px">Redelivered ×{{ $iar->redelivery_count }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="action-btns">
                            @if($iar->status === 'rejected')
                            <button type="button" class="btn-approve" title="Redeliver the correct item"
                                    style="width:auto;padding:0 10px;gap:6px;font-size:12px;font-weight:600"
                                    onclick="openRedeliver(this)"
                                    data-url="{{ route('admin.iar.redeliver', $iar->id) }}"
                                    data-no="{{ $iar->iar_no }}" data-item="{{ $iar->item_description }}"
                                    data-reason="{{ $iar->rejection_reason }}">
                                <i class="fas fa-truck"></i> Redeliver
                            </button>
                            @endif

                            <a href="{{ route('admin.iar.print', $iar) }}"
                               target="_blank" class="btn-edit" title="Print IAR">
                                <i class="fas fa-print"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="empty-row">
                        <i class="fas fa-clipboard-list"></i> No IAR records yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($iars->hasPages())
        <div class="pagination-wrap">{{ $iars->links() }}</div>
    @endif
</div>

{{-- Redeliver Modal — the correct item was brought to CCIS --}}
<div class="modal-overlay" id="redeliverModal" style="display:none">
    <div class="modal-card" style="max-width:460px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-truck"></i> Redeliver <span id="redeliverNo"></span></h3>
            <button type="button" class="modal-close" onclick="document.getElementById('redeliverModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="redeliverForm">
            @csrf
            <div class="modal-body">
                <p style="font-size:13px;color:#475569;margin:0 0 10px">
                    <strong id="redeliverItem" style="color:#0F172A"></strong><br>
                    Confirm the correct item has been brought to CCIS. It goes back to CCIS for inspection.
                </p>
                <p id="redeliverReason" style="font-size:12.5px;color:#DC2626;margin:0 0 12px"></p>
                <div class="form-group">
                    <label for="redeliverNote">Note to CCIS <span style="font-weight:500;color:#94A3B8">(optional)</span></label>
                    <textarea name="redelivery_note" id="redeliverNote" rows="2" maxlength="500" autocomplete="off"
                              placeholder="e.g. Replaced with the correct A4 size"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="document.getElementById('redeliverModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile"><i class="fas fa-truck"></i> Mark Redelivered</button>
            </div>
        </form>
    </div>
</div>

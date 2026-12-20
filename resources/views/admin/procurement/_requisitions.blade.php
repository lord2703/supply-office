{{-- Stats --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-signature"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total RIS</span>
            <span class="stat-value">{{ $totalRis }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-signature"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
        <div class="stat-info">
            <span class="stat-label">Issued</span>
            <span class="stat-value">{{ $issued }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-box-open"></i></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-circle-xmark"></i></div>
        <div class="stat-info">
            <span class="stat-label">Denied</span>
            <span class="stat-value">{{ $denied }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-circle-xmark"></i></div>
    </div>
</div>

{{-- Requisitions table --}}
        <div class="section-card">
            <div class="section-header">
                <div class="section-title-row">
                    <i class="fas fa-file-signature"></i>
                    <h3>Requisition & Issue Slips</h3>
                </div>
                <div class="proc-filters">
                    <select id="statusFilter" aria-label="Filter by status" class="filter-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="issued">Issued</option>
                        <option value="denied">Denied</option>
                    </select>
                    <div class="search-box">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="searchInput" autocomplete="off" placeholder="Search RIS...">
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="alert-success-msg"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error-msg"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif

            <div class="table-wrapper">
                <table class="data-table" id="risTable">
                    <thead>
                        <tr>
                            <th>RIS No.</th>
                            <th>Item</th>
                            <th>Qty Requested</th>
                            <th>Qty Issued</th>
                            <th>Requested By</th>
                            <th>Purpose</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ris as $r)
                        <tr data-status="{{ $r->status }}">
                            <td><span class="pr-id">{{ $r->ris_no }}</span></td>
                            <td class="item-name-cell ris-nowrap">
                                {{ $r->inventoryItem->name ?? '—' }}
                                @if($r->itemRequest)
                                <div style="font-size:11px;color:#64748b;font-weight:500">for {{ $r->itemRequest->pr_no }}</div>
                                @endif
                            </td>
                            <td>{{ $r->quantity_requested }}</td>
                            <td>{{ $r->quantity_issued ?? '—' }}</td>
                            <td>{{ $r->requestedBy->name ?? '—' }}</td>
                            <td class="ris-purpose">{{ $r->purpose ?? '—' }}</td>
                            <td class="ris-nowrap">{{ $r->created_at->format('M d, Y') }}</td>
                            <td>
                                <span class="proc-status {{ $r->status }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                                @if($r->status === 'issued')
                                <div class="ris-nowrap" style="font-size:11px;margin-top:4px;font-weight:500;color:{{ $r->received_at ? '#15803D' : '#C2410C' }}">
                                    {{ $r->received_at ? 'Received ' . $r->received_at->format('M d, Y') : 'Awaiting CCIS receipt' }}
                                </div>
                                @endif
                            </td>
                            <td>
                                <div class="action-btns">
                                    @if($r->status === 'pending')
                                    <button class="icon-act" title="Issue Items"
                                            onclick="RISForm.openIssue({{ $r }})" aria-label="Issue Items">
                                        <i class="fas fa-box-open"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.ris.deny', $r->id) }}"
                                          data-confirm="Deny {{ $r->ris_no }}? CCIS will be notified."
                                  data-confirm-title="Deny Requisition" data-confirm-ok="Deny" data-confirm-variant="danger">
                                        @csrf
                                        <button type="submit" class="icon-act" title="Deny" aria-label="Deny">
                                            <i class="fas fa-xmark"></i>
                                        </button>
                                    </form>
                                    @endif

                                    <a href="{{ route('admin.ris.print', $r) }}"
                                       target="_blank" class="icon-act" title="Print RIS" aria-label="Print RIS">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="empty-row">
                                <i class="fas fa-file-signature"></i> No RIS records yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ris->total())
                <div class="pagination-wrap">{{ $ris->links() }}</div>
            @endif
        </div>

{{-- Issue Modal --}}
<div class="modal-overlay" id="issueModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-box-open"></i> Issue Items</h3>
            <button class="modal-close" onclick="RISForm.closeModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="issueForm" action="{{ old('ris_id') ? route('admin.ris.issue', old('ris_id')) : '' }}">
            @csrf
            <input type="hidden" name="ris_id" id="issueRisId" value="{{ old('ris_id') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label for="issueItem">Item</label>
                    <input type="text" id="issueItem" autocomplete="off" readonly class="input-readonly">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="issueRequested">Qty Requested</label>
                        <input type="number" id="issueRequested" autocomplete="off" readonly class="input-readonly">
                    </div>
                    <div class="form-group">
                        <label for="issueQty">Qty to Issue <span class="req">*</span></label>
                        <input type="number" name="quantity_issued" id="issueQty" autocomplete="off"
                               min="1" required placeholder="0" value="{{ old('quantity_issued') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label for="issueRemarks">Remarks</label>
                    <textarea name="remarks" id="issueRemarks" rows="2" autocomplete="off"
                              placeholder="Issue notes...">{{ old('remarks') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="RISForm.closeModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-box-open"></i> Issue
                </button>
            </div>
        </form>
    </div>
</div>
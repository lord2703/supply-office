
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
                    <td class="item-name-cell">{{ $iar->item_description }}</td>
                    <td>{{ $iar->quantity_delivered }}</td>
                    <td>{{ $iar->quantity_accepted ?? '—' }}</td>
                    <td>{{ $iar->inspector->name ?? '—' }}</td>
                    <td>{{ $iar->created_at->format('M d, Y') }}</td>
                    <td>
                        <span class="proc-status {{ $iar->status }}">
                            {{ ucfirst(str_replace('_', ' ', $iar->status)) }}
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            @if($iar->status === 'for_inspection')
                            <button class="btn-approve" title="Accept"
                                    onclick="IARForm.openAccept({{ $iar }})">
                                <i class="fas fa-check"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.iar.reject', $iar->id) }}"
                                  data-confirm="Reject IAR-{{ str_pad($iar->id, 4, '0', STR_PAD_LEFT) }}? The delivery failed inspection — CCIS will need to raise a new Purchase Order."
                                  data-confirm-title="Reject Delivery" data-confirm-ok="Reject" data-confirm-variant="danger">
                                @csrf
                                <button type="submit" class="btn-reject" title="Reject">
                                    <i class="fas fa-xmark"></i>
                                </button>
                            </form>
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

{{-- Accept Modal --}}
<div class="modal-overlay" id="acceptModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-clipboard-check"></i> Accept Delivery</h3>
            <button class="modal-close" onclick="IARForm.closeModal()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="acceptForm" action="{{ old('iar_id') ? route('admin.iar.accept', old('iar_id')) : '' }}">
            @csrf
            <input type="hidden" name="iar_id" id="modalIarId" value="{{ old('iar_id') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label for="modalItem">Item</label>
                    <input type="text" id="modalItem" autocomplete="off" readonly class="input-readonly">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="modalDelivered">Qty Delivered</label>
                        <input type="number" id="modalDelivered" autocomplete="off" readonly class="input-readonly">
                    </div>
                    <div class="form-group">
                        <label for="modalAccepted">Qty Accepted <span class="req">*</span></label>
                        <input type="number" name="quantity_accepted" id="modalAccepted" autocomplete="off"
                               min="1" required placeholder="0" value="{{ old('quantity_accepted') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label for="modalDeliveryType">Delivery Type</label>
                    <select name="delivery_type" id="modalDeliveryType">
                        <option value="complete" {{ old('delivery_type', 'complete') === 'complete' ? 'selected' : '' }}>Complete Delivery</option>
                        <option value="partial"  {{ old('delivery_type') === 'partial' ? 'selected' : '' }}>Partial Delivery</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="modalRemarks">Remarks</label>
                    <textarea name="remarks" id="modalRemarks" rows="2" autocomplete="off"
                              placeholder="Inspection notes...">{{ old('remarks') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="IARForm.closeModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-circle-check"></i> Accept
                </button>
            </div>
        </form>
    </div>
</div>


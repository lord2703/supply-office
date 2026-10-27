{{-- Stat cards --}}
<div class="stat-grid" style="margin-bottom:20px">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total PO</span>
            <span class="stat-value">{{ $totalPo }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-file-contract"></i></div>
    </div>
    <div class="stat-card stat-amber">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pending</span>
            <span class="stat-value">{{ $pending }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-clock"></i></div>
    </div>
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-gear"></i></div>
        <div class="stat-info">
            <span class="stat-label">Processing</span>
            <span class="stat-value">{{ $processing }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-gear"></i></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-info">
            <span class="stat-label">Delivered</span>
            <span class="stat-value">{{ $delivered }}</span>
        </div>
        <div class="stat-bg-icon"><i class="fas fa-truck"></i></div>
    </div>
</div>

{{-- Purchase orders table --}}
<div class="section-card">
    <div class="section-header">
        <div class="section-title-row">
            <i class="fas fa-file-contract"></i>
            <h3>Purchase Orders</h3>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <select id="statusFilter" aria-label="Filter by status" class="filter-select">
                <option value="">All Status</option>
                <option value="pending">Pending Review</option>
                <option value="approved">Approved</option>
                <option value="processing">Processing</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
                <option value="rejected">Rejected</option>
            </select>
            <div class="search-box">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="searchInput" autocomplete="off" placeholder="Search PO...">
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
        <table class="data-table" id="poTable">
            <thead>
                <tr>
                    <th>PO No.</th>
                    <th>Item / Description</th>
                    <th>Category</th>
                    <th>Qty</th>
                    <th>Total Cost</th>
                    <th>Requested By</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pos as $po)
                <tr data-status="{{ $po->status }}">
                    <td><span class="pr-id">{{ $po->po_no }}</span></td>
                    <td class="item-name-cell">
                        {{ $po->item_description }}
                        @if($po->itemRequest)
                        <div style="font-size:11px;color:#64748b;font-weight:500">from {{ $po->itemRequest->pr_no }}</div>
                        @endif
                        @if($po->delivery_terms)
                        <span class="pr-note"><strong>Delivery terms:</strong> {{ $po->delivery_terms }}</span>
                        @endif
                        @if($po->remarks)
                        <span class="pr-note" title="{{ $po->remarks }}"><strong>Remarks:</strong> {{ $po->remarks }}</span>
                        @endif
                    </td>
                    <td>{{ $po->category }}</td>
                    <td>{{ $po->quantity }} {{ $po->unit }}</td>
                    <td style="white-space:nowrap">
                        @if($po->unit_cost > 0)
                            ₱{{ number_format($po->total_cost, 2) }}
                            <div style="font-size:11px;color:#64748b">₱{{ number_format($po->unit_cost, 2) }} / {{ $po->unit }}</div>
                        @else
                            <span style="color:#64748b">Not set</span>
                        @endif
                    </td>
                    <td>{{ $po->creator->name ?? '—' }}</td>
                    <td>{{ $po->created_at->format('M d, Y') }}</td>
                    <td>
                        <span class="proc-status {{ $po->status }}">{{ ucfirst($po->status) }}</span>
                        @if($po->status === 'rejected' && $po->review_remarks)
                        <div style="font-size:11px;color:#991B1B;margin-top:3px;max-width:180px">{{ $po->review_remarks }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="action-btns">

                            {{-- Pending: approve or reject --}}
                            @if($po->status === 'pending')
                            <button type="button" class="btn-approve" title="Approve & set cost"
                                    onclick="openPoCostModal(this)" data-mode="approve"
                                    data-url="{{ route('admin.po.approve', $po->id) }}" data-no="{{ $po->po_no }}"
                                    data-item="{{ $po->item_description }}" data-qty="{{ $po->quantity }}" data-unit="{{ $po->unit }}"
                                    data-cost="{{ $po->itemRequest?->unit_cost }}" data-estimate="{{ $po->itemRequest?->unit_cost }}"
                                    data-terms="{{ $po->delivery_terms }}" data-remarks="{{ $po->remarks }}">
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="button" class="btn-delete" title="Reject"
                                    onclick="openPoRejectModal({{ $po->id }}, '{{ addslashes($po->item_description) }}', this)"
                                    data-terms="{{ $po->delivery_terms }}" data-remarks="{{ $po->remarks }}">
                                <i class="fas fa-xmark"></i>
                            </button>
                            @endif

                            {{-- Approved / processing: change the cost --}}
                            @if(in_array($po->status, ['approved', 'processing'], true))
                            <button type="button" class="btn-edit" title="Edit cost"
                                    onclick="openPoCostModal(this)" data-mode="edit"
                                    data-url="{{ route('admin.po.cost', $po->id) }}" data-no="{{ $po->po_no }}"
                                    data-item="{{ $po->item_description }}" data-qty="{{ $po->quantity }}" data-unit="{{ $po->unit }}"
                                    data-cost="{{ $po->unit_cost }}" data-estimate="{{ $po->itemRequest?->unit_cost }}"
                                    data-terms="{{ $po->delivery_terms }}" data-remarks="{{ $po->remarks }}">
                                <i class="fas fa-peso-sign"></i>
                            </button>
                            @endif

                            {{-- Approved: process or cancel --}}
                            @if($po->status === 'approved')
                            <form method="POST" action="{{ route('admin.po.process', $po->id) }}"
                  data-confirm="Mark {{ $po->po_no }} as processing with the supplier?" data-confirm-title="Start Processing" data-confirm-ok="Mark Processing" data-confirm-variant="primary">
                                @csrf
                                <button type="submit" class="btn-pr" title="Mark as Processing">
                                    <i class="fas fa-gear"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                  data-confirm="Cancel {{ $po->po_no }}? This cannot be undone."
                                  data-confirm-title="Cancel Purchase Order" data-confirm-ok="Cancel PO" data-confirm-variant="danger">
                                @csrf
                                <button type="submit" class="btn-delete" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Processing: deliver --}}
                            @if($po->status === 'processing')
                            <button class="btn-approve" title="Mark as Delivered"
                                    onclick="openDeliverModal({{ $po->id }}, '{{ $po->po_no }}')">
                                <i class="fas fa-truck"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.po.cancel', $po->id) }}"
                                  data-confirm="Cancel {{ $po->po_no }}? This cannot be undone."
                                  data-confirm-title="Cancel Purchase Order" data-confirm-ok="Cancel PO" data-confirm-variant="danger">
                                @csrf
                                <button type="submit" class="btn-delete" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Delivered: link to its IAR --}}
                            @if($po->status === 'delivered' && $po->iar)
                            <a href="{{ route('admin.procurement.index', 'inspections') }}"
                               style="font-size:11.5px;font-weight:600;color:{{ $po->iar->status === 'rejected' ? '#DC2626' : '#1D4ED8' }};white-space:nowrap"
                               title="{{ $po->iar->status === 'for_inspection' ? 'Waiting for CCIS to inspect' : '' }}">
                                <i class="fas fa-clipboard-check"></i> {{ $po->iar->iar_no }} ·
                                {{ match($po->iar->status) { 'for_inspection' => 'CCIS inspecting', 'rejected' => 'Rejected, redeliver', default => ucfirst($po->iar->status) } }}
                            </a>
                            @endif

                            {{-- Print --}}
                            <a href="{{ route('admin.po.print', $po->id) }}"
                               target="_blank" class="btn-edit" title="Print PO">
                                <i class="fas fa-print"></i>
                            </a>

                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        <i class="fas fa-file-contract"></i> No purchase orders yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pos->hasPages())
        <div class="pagination-wrap">{{ $pos->links() }}</div>
    @endif
</div>

{{-- Approve modal (sets the unit cost) --}}
<div class="modal-overlay" id="poApproveModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-peso-sign"></i> <span id="poCostTitle">Approve Purchase Order</span></h3>
            <button type="button" class="modal-close" onclick="document.getElementById('poApproveModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="poApproveForm">
            @csrf
            <div class="modal-body">
                <p id="poApproveInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div class="po-ccis-note" id="poApproveNote" hidden>
                    <div class="po-ccis-note-title">From CCIS</div>
                    <div class="po-ccis-note-terms"></div>
                    <div class="po-ccis-note-remarks"></div>
                </div>
                <div class="form-group">
                    <label for="poApproveUnitCost">Actual Unit Cost (₱) <span class="req">*</span></label>
                    <input type="number" name="unit_cost" id="poApproveUnitCost" step="0.01" min="0" required autocomplete="off"
                           oninput="updatePoCostTotal()">
                    <small id="poCostEstimate" style="display:block;margin-top:4px;font-size:11.5px;color:#64748b"></small>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:9px;font-size:13px">
                    <span style="color:#64748b">Total cost</span>
                    <strong id="poCostTotal" style="font-size:15px;color:#0F172A">₱0.00</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="document.getElementById('poApproveModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile" id="poCostSubmit"><i class="fas fa-check"></i> Approve</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject modal (a reason is required) --}}
<div class="modal-overlay" id="poRejectModal" style="display:none">
    <div class="modal-card" style="max-width:440px;width:95%">
        <div class="modal-header">
            <h3><i class="fas fa-circle-xmark"></i> Reject Purchase Order</h3>
            <button type="button" class="modal-close" onclick="document.getElementById('poRejectModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="poRejectForm">
            @csrf
            <div class="modal-body">
                <p id="poRejectInfo" style="font-size:13px;color:#475569;margin-bottom:12px"></p>
                <div class="po-ccis-note" id="poRejectNote" hidden>
                    <div class="po-ccis-note-title">From CCIS</div>
                    <div class="po-ccis-note-terms"></div>
                    <div class="po-ccis-note-remarks"></div>
                </div>
                <div class="form-group">
                    <label for="poRejectRemarks">Reason for rejection <span class="req">*</span></label>
                    <textarea name="review_remarks" id="poRejectRemarks" rows="3" required
                              placeholder="CCIS will see this."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit" onclick="document.getElementById('poRejectModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-delete" style="padding:9px 18px"><i class="fas fa-xmark"></i> Reject</button>
            </div>
        </form>
    </div>
</div>

{{-- Deliver modal --}}
<div class="modal-overlay" id="deliverModal" style="display:none">
    <div class="modal-card">
        <div class="modal-header">
            <h3><i class="fas fa-truck"></i> Mark as Delivered</h3>
            <button type="button" class="modal-close"
                    onclick="document.getElementById('deliverModal').style.display='none'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" id="deliverForm" action="{{ old('po_id') ? route('admin.po.deliver', old('po_id')) : '' }}">
            @csrf
            <input type="hidden" name="po_id" id="deliverPoId" value="{{ old('po_id') }}">
            <div class="modal-body">
                <div class="form-group">
                    <label for="deliverPoNo">PO Number</label>
                    <input type="text" id="deliverPoNo" autocomplete="off" readonly class="input-readonly">
                </div>
                <div class="form-group">
                    <label for="fieldSignatory">Received By (Signatory) <span class="req">*</span></label>
                    <input type="text" name="signatory" id="fieldSignatory" autocomplete="off"
                           placeholder="Full name of the CCIS person who received the items" required
                           value="{{ old('signatory') }}">
                    <small style="color:var(--muted);font-size:11.5px;margin-top:3px;display:block">
                        <i class="fas fa-info-circle"></i> This name will appear on the printed PO.
                        CCIS is then asked to inspect the items (IAR).
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel-edit"
                        onclick="document.getElementById('deliverModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-save-profile">
                    <i class="fas fa-truck"></i> Mark Delivered
                </button>
            </div>
        </form>
    </div>
</div>
<?php
// Line-item breakdown modal for a selected credit ledger ticket.
?>
<div class="modal fade" id="debtItemsModal" tabindex="-1" aria-labelledby="debtItemsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border rounded-4 shadow-sm overflow-hidden">
            <div class="modal-header px-4 py-3 bg-white border-bottom">
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-semibold text-dark mb-0 text-truncate" id="debtItemsTitle">Credit Items</h6>
                        <span class="badge rounded-pill bg-light text-secondary border fw-medium tabular-nums" id="debtItemsBadge">0 items</span>
                    </div>
                    <div class="small text-muted tabular-nums mt-0.5" id="debtItemsSubtitle"></div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-0 bg-white">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="bg-light border-bottom">
                            <tr class="small text-muted">
                                <th class="ps-4 py-2.5 fw-medium">Item</th>
                                <th class="py-2.5 fw-medium text-end">Qty</th>
                                <th class="py-2.5 fw-medium text-end">Unit</th>
                                <th class="pe-4 py-2.5 fw-medium text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody id="debtItemsBody" class="divide-y"></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer px-4 py-3 bg-light border-top d-flex align-items-center justify-content-between">
                <span class="small text-muted">Ticket Subtotal</span>
                <span class="fw-semibold text-dark tabular-nums" id="debtItemsSubtotal">₱0.00</span>
            </div>
        </div>
    </div>
</div>

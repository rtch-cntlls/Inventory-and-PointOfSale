<div class="modal fade" id="debtPaymentModal" tabindex="-1" aria-labelledby="debtPaymentTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border rounded-4 shadow-sm overflow-hidden">
            <form method="POST" action="/debtors" id="debtPaymentForm">
                <input type="hidden" name="csrf_token" id="debtPaymentCsrf" value="">
                <input type="hidden" name="action" value="record_payment">
                <input type="hidden" name="debt_id" id="debtPaymentId" value="">

                <div class="modal-header px-4 py-3 bg-white border-bottom">
                    <div class="min-w-0">
                        <h6 class="fw-semibold text-dark mb-0" id="debtPaymentTitle">Record Payment</h6>
                        <div class="small text-muted text-truncate" id="debtPaymentCustomer">Customer</div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body px-4 py-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between rounded-3 bg-light px-3 py-2 mb-3">
                        <span class="small text-muted">Remaining balance</span>
                        <span class="fw-semibold text-danger tabular-nums" id="debtPaymentBalanceText">₱0.00</span>
                    </div>

                    <label for="debtPaymentAmount" class="form-label small fw-medium text-dark mb-1">
                        Payment amount
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted fw-medium">₱</span>
                        <input
                            type="number"
                            name="payment_amount"
                            id="debtPaymentAmount"
                            class="form-control shadow-none tabular-nums"
                            min="0.01"
                            step="0.01"
                            required
                        >
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="debtPaymentMaxBtn">
                            Full
                        </button>
                    </div>
                    <div class="form-text small text-danger d-none mt-1" id="debtPaymentError"></div>
                </div>

                <div class="modal-footer px-4 py-3 bg-light border-top d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm filter-trigger rounded-3 px-3" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">
                        Save payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

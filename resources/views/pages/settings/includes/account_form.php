<div class="pb-3 mb-3 border-bottom">
    <h2 class="h6 fw-semibold text-dark mb-0">Account &amp; Security</h2>
    <p class="small text-muted mb-0">Manage your display name and sign-in password</p>
</div>

<form method="POST" action="/settings?tab=account" id="accountSettingsForm">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="section" value="account">

    <!-- Profile -->
    <div class="row g-3 py-3 border-bottom align-items-center">
        <div class="col-md-5">
            <label for="accountNameInput" class="form-label small fw-medium text-dark mb-0">Display name</label>
            <div class="text-muted" style="font-size: 0.78rem;">Visible in audit logs and the navigation bar.</div>
        </div>
        <div class="col-md-7">
            <input type="text"
                   id="accountNameInput"
                   name="name"
                   class="form-control form-control-sm rounded-3 shadow-none"
                   maxlength="150"
                   required
                   value="<?php echo htmlspecialchars((string) ($account['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
    </div>

    <div class="row g-3 py-3 border-bottom align-items-center">
        <div class="col-md-5">
            <label for="accountEmailInput" class="form-label small fw-medium text-dark mb-0">Email address</label>
            <div class="text-muted" style="font-size: 0.78rem;">Managed by your store administrator.</div>
        </div>
        <div class="col-md-7">
            <input type="email"
                   id="accountEmailInput"
                   class="form-control form-control-sm rounded-3 bg-light text-muted shadow-none"
                   disabled
                   value="<?php echo htmlspecialchars((string) ($account['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </div>
    </div>

    <!-- Password -->
    <div class="row g-3 py-3 border-bottom align-items-start">
        <div class="col-md-5">
            <div class="small fw-medium text-dark">Change password</div>
            <div class="text-muted" style="font-size: 0.78rem;">Leave blank to keep your current password. Minimum 8 characters.</div>
        </div>
        <div class="col-md-7 d-flex flex-column gap-2">
            <div>
                <label for="currentPasswordInput" class="form-label text-muted mb-1" style="font-size: 0.75rem;">Current password</label>
                <input type="password"
                       id="currentPasswordInput"
                       name="current_password"
                       class="form-control form-control-sm rounded-3 shadow-none"
                       autocomplete="current-password">
            </div>

            <div class="row g-2">
                <div class="col-sm-6">
                    <label for="newPasswordInput" class="form-label text-muted mb-1" style="font-size: 0.75rem;">New password</label>
                    <input type="password"
                           id="newPasswordInput"
                           name="new_password"
                           class="form-control form-control-sm rounded-3 shadow-none"
                           minlength="8"
                           autocomplete="new-password">
                </div>
                <div class="col-sm-6">
                    <label for="confirmPasswordInput" class="form-label text-muted mb-1" style="font-size: 0.75rem;">Confirm new password</label>
                    <input type="password"
                           id="confirmPasswordInput"
                           name="confirm_password"
                           class="form-control form-control-sm rounded-3 shadow-none"
                           minlength="8"
                           autocomplete="new-password">
                </div>
            </div>
            <div class="small text-danger d-none" id="accountPasswordError" role="alert"></div>
        </div>
    </div>

    <div class="pt-3 d-flex align-items-center justify-content-between gap-2">
        <span class="text-muted" style="font-size: 0.75rem;">Your session remains active after saving.</span>
        <button type="submit" class="btn btn-sm btn-dark rounded-3 px-4 fw-medium">Update account</button>
    </div>
</form>

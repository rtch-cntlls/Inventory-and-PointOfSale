<?php

declare(strict_types=1);

// Load database connection, access guard, and HTTP error helper.
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthGuard.php';
require_once __DIR__ . '/../Helpers/HttpError.php';

// Enforce authentication for all signed-in store roles.
AuthGuard::enforce(['admin', 'manager', 'cashier'], '/');

$currentRole   = strtolower((string) AuthGuard::currentRole());
$canEditStore  = in_array($currentRole, ['admin', 'manager'], true);
$canEditCredit = in_array($currentRole, ['admin', 'manager'], true);
$userId        = (int) ($_SESSION['user_id'] ?? $_SESSION['auth_user_id'] ?? 0);

// Generate a short reference ID for server logs and safe banners.
$makeErrorRef = static function (): string {
    return 'SET-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
};

// Constant-time CSRF verification for POST mutations.
$verifyCsrf = static function (): bool {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $postedToken  = (string) ($_POST['csrf_token'] ?? '');
    return $sessionToken !== '' && $postedToken !== '' && hash_equals($sessionToken, $postedToken);
};

// Pull and clear one-time flash messages.
$flashSuccess = '';
$flashError   = '';
$activeTab    = strtolower(trim((string) ($_GET['tab'] ?? 'store')));
if (!in_array($activeTab, ['store', 'pos', 'account'], true)) {
    $activeTab = 'store';
}

if (!empty($_SESSION['settings_flash_success'])) {
    $flashSuccess = (string) $_SESSION['settings_flash_success'];
    unset($_SESSION['settings_flash_success']);
}
if (!empty($_SESSION['settings_flash_error'])) {
    $flashError = (string) $_SESSION['settings_flash_error'];
    unset($_SESSION['settings_flash_error']);
}

// Default settings values matching `store_settings` (id = 1).
$settings = [
    'store_name'            => 'Store Portal',
    'store_tagline'         => 'Inventory & Point of Sale',
    'currency_symbol'       => '₱',
    'receipt_prefix'        => 'RCP-',
    'tax_rate_pct'          => '0.00',
    'low_stock_threshold'   => '10',
    'credit_enabled'        => '1',
    'default_credit_days'   => '30',
    'max_credit_limit'      => '5000.00',
    'require_customer_name' => '1',
    'updated_by_name'       => null,
    'updated_at'            => null,
];

$account = [
    'name'  => (string) ($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'User'),
    'email' => (string) ($_SESSION['user_email'] ?? $_SESSION['email'] ?? ''),
    'role'  => $currentRole !== '' ? $currentRole : 'cashier',
];

$dbError  = false;
$errorRef = '';

// Load singleton store settings joined with the last editor in `users`.
try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }

    $stmt = $pdo->query(
        "SELECT
            ss.store_name,
            ss.store_tagline,
            ss.currency_symbol,
            ss.receipt_prefix,
            ss.tax_rate_pct,
            ss.low_stock_threshold,
            ss.credit_enabled,
            ss.require_customer_name,
            ss.default_credit_days,
            ss.max_credit_limit,
            ss.updated_at,
            u.full_name AS updated_by_name
         FROM store_settings ss
         LEFT JOIN users u ON u.id = ss.updated_by
         WHERE ss.id = 1
         LIMIT 1"
    );
    $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    if ($row) {
        $settings = [
            'store_name'            => (string) ($row['store_name'] ?? $settings['store_name']),
            'store_tagline'         => (string) ($row['store_tagline'] ?? ''),
            'currency_symbol'       => (string) ($row['currency_symbol'] ?? '₱'),
            'receipt_prefix'        => (string) ($row['receipt_prefix'] ?? 'RCP-'),
            'tax_rate_pct'          => number_format((float) ($row['tax_rate_pct'] ?? 0), 2, '.', ''),
            'low_stock_threshold'   => (string) (int) ($row['low_stock_threshold'] ?? 10),
            'credit_enabled'        => (string) ((int) ($row['credit_enabled'] ?? 1) ? 1 : 0),
            'require_customer_name' => (string) ((int) ($row['require_customer_name'] ?? 1) ? 1 : 0),
            'default_credit_days'   => (string) (int) ($row['default_credit_days'] ?? 30),
            'max_credit_limit'      => number_format((float) ($row['max_credit_limit'] ?? 5000), 2, '.', ''),
            'updated_by_name'       => $row['updated_by_name'] ?? null,
            'updated_at'            => $row['updated_at'] ?? null,
        ];
    }
} catch (Throwable $e) {
    $dbError  = true;
    $errorRef = $makeErrorRef();
    error_log("SettingsController settings query error [{$errorRef}]: " . $e->getMessage());
}

// Load current user profile separately so user query issues do not mask store settings.
try {
    if (isset($pdo) && $pdo instanceof PDO && $userId > 0) {
        $userStmt = $pdo->prepare("SELECT full_name, email, role FROM users WHERE id = :id LIMIT 1");
        $userStmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $userStmt->execute();
        $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);
        if ($userRow) {
            $account['name']  = (string) ($userRow['full_name'] ?? $account['name']);
            $account['email'] = (string) ($userRow['email'] ?? $account['email']);
            $account['role']  = strtolower((string) ($userRow['role'] ?? $account['role']));
        }
    }
} catch (Throwable $e) {
    $refId = $makeErrorRef();
    error_log("SettingsController user query error [{$refId}]: " . $e->getMessage());
}

// Handle POST updates for store settings, POS/credit policy, and account security.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$verifyCsrf()) {
        HttpError::render(403, 'Invalid or expired form token. Please refresh and try again.');
    }

    $section   = (string) ($_POST['section'] ?? 'store');
    $editorId  = $userId > 0 ? $userId : null;

    try {
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            throw new RuntimeException('Database connection is not initialized.');
        }

        if ($section === 'store') {
            if (!$canEditStore) {
                HttpError::render(403);
            }
            $activeTab = 'store';

            $storeName     = trim((string) ($_POST['store_name'] ?? ''));
            $storeTagline  = trim((string) ($_POST['store_tagline'] ?? ''));
            $receiptPrefix = strtoupper(trim((string) ($_POST['receipt_prefix'] ?? 'RCP-')));
            $taxRate       = round((float) ($_POST['tax_rate_pct'] ?? 0), 2);
            $lowStock      = max(0, (int) ($_POST['low_stock_threshold'] ?? 10));

            if ($storeName === '' || mb_strlen($storeName) > 120) {
                throw new RuntimeException('Store name is required and must be 120 characters or fewer.');
            }
            if ($receiptPrefix === '' || !preg_match('/^[A-Z0-9_-]{1,12}$/', $receiptPrefix)) {
                throw new RuntimeException('Receipt prefix must be 1-12 letters, numbers, dashes, or underscores.');
            }
            if ($taxRate < 0 || $taxRate > 100) {
                throw new RuntimeException('Tax rate must be between 0% and 100%.');
            }

            $pdo->beginTransaction();
            $upsert = $pdo->prepare(
                "INSERT INTO store_settings (
                    id, store_name, store_tagline, receipt_prefix, tax_rate_pct, low_stock_threshold, updated_by
                 ) VALUES (
                    1, :store_name, :store_tagline, :receipt_prefix, :tax_rate_pct, :low_stock_threshold, :updated_by
                 )
                 ON DUPLICATE KEY UPDATE
                    store_name = VALUES(store_name),
                    store_tagline = VALUES(store_tagline),
                    receipt_prefix = VALUES(receipt_prefix),
                    tax_rate_pct = VALUES(tax_rate_pct),
                    low_stock_threshold = VALUES(low_stock_threshold),
                    updated_by = VALUES(updated_by)"
            );
            $upsert->execute([
                ':store_name'          => $storeName,
                ':store_tagline'       => mb_substr($storeTagline, 0, 180),
                ':receipt_prefix'      => $receiptPrefix,
                ':tax_rate_pct'        => number_format($taxRate, 2, '.', ''),
                ':low_stock_threshold' => $lowStock,
                ':updated_by'          => $editorId,
            ]);
            $pdo->commit();

            $_SESSION['settings_flash_success'] = 'Store preferences updated.';
        } elseif ($section === 'pos') {
            if (!$canEditCredit) {
                HttpError::render(403);
            }
            $activeTab = 'pos';

            $creditEnabled     = isset($_POST['credit_enabled']) ? 1 : 0;
            $requireCustomer   = isset($_POST['require_customer_name']) ? 1 : 0;
            $defaultCreditDays = max(1, min(365, (int) ($_POST['default_credit_days'] ?? 30)));
            $maxCreditLimit    = round((float) ($_POST['max_credit_limit'] ?? 0), 2);

            if ($maxCreditLimit < 0 || $maxCreditLimit > 10_000_000) {
                throw new RuntimeException('Maximum credit limit must be between ₱0.00 and ₱10,000,000.00.');
            }

            $pdo->beginTransaction();
            $upsert = $pdo->prepare(
                "INSERT INTO store_settings (
                    id, credit_enabled, require_customer_name, default_credit_days, max_credit_limit, updated_by
                 ) VALUES (
                    1, :credit_enabled, :require_customer_name, :default_credit_days, :max_credit_limit, :updated_by
                 )
                 ON DUPLICATE KEY UPDATE
                    credit_enabled = VALUES(credit_enabled),
                    require_customer_name = VALUES(require_customer_name),
                    default_credit_days = VALUES(default_credit_days),
                    max_credit_limit = VALUES(max_credit_limit),
                    updated_by = VALUES(updated_by)"
            );
            $upsert->execute([
                ':credit_enabled'        => $creditEnabled,
                ':require_customer_name' => $requireCustomer,
                ':default_credit_days'   => $defaultCreditDays,
                ':max_credit_limit'      => number_format($maxCreditLimit, 2, '.', ''),
                ':updated_by'          => $editorId,
            ]);
            $pdo->commit();

            $_SESSION['settings_flash_success'] = 'POS & credit ledger rules saved.';
        } elseif ($section === 'account') {
            $activeTab = 'account';

            $name            = trim((string) ($_POST['name'] ?? ''));
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword     = (string) ($_POST['new_password'] ?? '');
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

            if ($name === '' || mb_strlen($name) > 150) {
                throw new RuntimeException('Display name must be between 1 and 150 characters.');
            }
            if ($userId <= 0) {
                throw new RuntimeException('Account session is missing a valid user ID.');
            }

            $passwordSql  = '';
            $passwordHash = null;

            if ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '') {
                if ($currentPassword === '') {
                    throw new RuntimeException('Enter your current password to change it.');
                }
                if (strlen($newPassword) < 8) {
                    throw new RuntimeException('New password must be at least 8 characters.');
                }
                if (!hash_equals($newPassword, $confirmPassword)) {
                    throw new RuntimeException('New password and confirmation do not match.');
                }

                $checkStmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
                $checkStmt->bindValue(':id', $userId, PDO::PARAM_INT);
                $checkStmt->execute();
                $storedHash = (string) ($checkStmt->fetchColumn() ?? '');

                if ($storedHash === '' || !password_verify($currentPassword, $storedHash)) {
                    throw new RuntimeException('Current password is incorrect.');
                }

                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $passwordSql  = ', password_hash = :password_hash';
            }

            $updateSql = "UPDATE users SET full_name = :full_name{$passwordSql} WHERE id = :id";
            $stmt = $pdo->prepare($updateSql);
            $params = [':full_name' => $name, ':id' => $userId];
            if ($passwordHash !== null) {
                $params[':password_hash'] = $passwordHash;
            }
            $stmt->execute($params);

            $_SESSION['user_name'] = $name;
            $_SESSION['name']      = $name;
            $_SESSION['settings_flash_success'] = $passwordHash !== null
                ? 'Profile and password updated.'
                : 'Profile details updated.';
        } else {
            throw new RuntimeException('Unknown settings section.');
        }
    } catch (RuntimeException $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['settings_flash_error'] = $e->getMessage();
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $refId = $makeErrorRef();
        error_log("SettingsController save error [{$refId}]: " . $e->getMessage());
        $_SESSION['settings_flash_error'] = "Unable to save settings right now (Ref: {$refId}).";
    }

    header('Location: /settings?tab=' . urlencode($activeTab));
    exit();
}

$storeName = trim((string) ($settings['store_name'] ?? ''));
$pageTitle = 'Settings - ' . ($storeName !== '' ? $storeName : 'Store Portal');
$contentView = realpath(__DIR__ . '/../../resources/views/pages/settings/index.php');

if ($contentView === false || !is_file($contentView)) {
    $refId = $makeErrorRef();
    error_log("Settings view missing [{$refId}]");
    HttpError::render(500, 'Settings view could not be loaded.', $refId);
}

require_once __DIR__ . '/../../resources/views/layouts/app.php';

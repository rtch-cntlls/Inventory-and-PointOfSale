<?php
declare(strict_types=1);

$errorCode        = (int) ($errorCode ?? 500);
$codeLabel        = (string) ($codeLabel ?? (string) $errorCode);
$errorStatus      = (string) ($errorStatus ?? 'Error');
$errorTitle       = (string) ($errorTitle ?? 'Error');
$errorHeadline    = (string) ($errorHeadline ?? 'The request could not be completed.');
$errorDescription = (string) ($errorDescription ?? 'Please try again.');
$primaryUrl       = (string) ($primaryUrl ?? '/dashboard');
$primaryLabel     = (string) ($primaryLabel ?? 'Back to dashboard');
$errorAccent      = (string) ($errorAccent ?? '#0f172a');
$errorRef         = isset($errorRef) && $errorRef !== '' ? (string) $errorRef : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($codeLabel . ' · ' . $errorTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="/public/style/errors/http.css">
</head>
<body style="--accent: <?php echo htmlspecialchars($errorAccent, ENT_QUOTES, 'UTF-8'); ?>;">
    <main>
        <img src="/public/img/logo.png" alt="Store Portal logo" class="logo">
        <div class="code-row">
            <span class="code"><?php echo htmlspecialchars($codeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="status"><?php echo htmlspecialchars($errorStatus, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <h1><?php echo htmlspecialchars($errorHeadline, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($errorDescription, ENT_QUOTES, 'UTF-8'); ?></p>

        <div class="actions">
            <a href="<?php echo htmlspecialchars($primaryUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($primaryLabel, ENT_QUOTES, 'UTF-8'); ?>
            </a>
            <button type="button" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '/'; }">
                Go back
            </button>
        </div>

        <?php if ($errorRef !== null): ?>
            <div class="meta">
                <span>ref: <?php echo htmlspecialchars($errorRef, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>

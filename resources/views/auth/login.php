<?php
require_once __DIR__ . '/../../../app/Controllers/AuthController.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="/assets/images/logo.png" type="image/x-icon">  
    <link rel="stylesheet" href="/../../../public/style/auth/login.css">
    <title>Store Portal - Login</title>
</head>
<body class="min-vh-100 d-flex flex-column justify-content-center p-0 m-0">

    <div class="container-fluid min-vh-100 d-flex p-0">
        <div class="col-lg-7 brand-panel d-none d-lg-flex flex-column justify-content-between p-5 text-white">
            <div class="d-flex align-items-center gap-2">
                <img src="/public/img/logo.png" alt="logo" width="36" class="rounded">
                <span class="fs-5 fw-bold tracking-tight">Store Portal</span>
            </div>
            <div class="my-auto py-5" style="max-width: 500px;">
                <h1 class="display-5 fw-bold mb-3 lh-tight">Manage your store operations with absolute precision.</h1>
                <p class="text-secondary lead fs-6 mb-4">Streamline inventory, track real-time analytics, and manage multi-location workflows effortlessly from a single secure control center.</p>
            </div>
        </div>

        <div class="col-12 col-lg-5 d-flex align-items-center justify-content-center bg-white p-4 p-sm-5">
            <main class="w-100" style="max-width: 400px;">
                
                <div class="text-center text-lg-start mb-4">
                    <img src="/public/img/logo.png" alt="logo" width="48" class="d-lg-none mb-3 rounded">
                    <h2 class="fw-bold text-dark fs-3 mb-1">Welcome back</h2>
                    <p class="text-muted small">Please enter your credentials to access your account.</p>
                </div>
                
                <form action="" method="post" id="manual" novalidate>
                    <?php if (!empty($error['general'])): ?>
                        <div class="alert alert-danger d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 border-0 bg-danger bg-opacity-10 text-danger" role="alert">
                            <span class="small"><?php echo htmlspecialchars($error['general']); ?></span>
                            <a href="" class="btn-close text-decoration-none small"></a>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="username" class="form-label text-dark fw-semibold small">Username or Email</label>
                        <input type="text" id="username" name="username" class="form-control bg-light <?php echo !empty($error['username']) ? 'is-invalid' : ''; ?>" placeholder="Enter your username or email" value="<?php echo htmlspecialchars($oldUsername ?? ''); ?>" autofocus>
                        <?php if (!empty($error['username'])): ?>
                            <div class="invalid-feedback d-block"><?php echo htmlspecialchars($error['username']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label text-dark fw-semibold small mb-0">Password</label>
                            <a href="#" class="text-decoration-none small text-muted forgot-password">Forgot password?</a>
                        </div>
                        <input type="password" id="password" name="password" class="form-control bg-light <?php echo !empty($error['password']) ? 'is-invalid' : ''; ?>" placeholder="••••••••">
                        <?php if (!empty($error['password'])): ?>
                            <div class="invalid-feedback d-block"><?php echo htmlspecialchars($error['password']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input" id="remember">
                        <label class="form-check-label text-muted small" for="remember">Remember me for 30 days</label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" name="login" class="btn btn-dark text-white fw-semibold py-2 rounded-3 shadow-sm">Sign In to Portal</button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <p class="text-muted small mb-0">Need assistance? <a href="#" class="text-decoration-none fw-semibold" style="color: #33b1d8;">Contact IT Support</a></p>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
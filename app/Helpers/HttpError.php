<?php

declare(strict_types=1);

final class HttpError
{
    private const CATALOG = [
        403 => [
            'code_label'  => '403',
            'status'      => 'Forbidden',
            'title'       => 'Access Restricted',
            'badge'       => '403 Forbidden',
            'headline'    => 'You do not have permission to open this page.',
            'description' => 'Your current account role does not have access to this module. Contact your store manager or administrator if you need access.',
            'primary_url' => '/dashboard',
            'primary_txt' => 'Back to Dashboard',
            'accent'      => '#b45309',
            'icon'        => 'bi-shield-lock',
            'hint'        => 'Role-based access control blocked this route.',
        ],
        404 => [
            'code_label'  => '404',
            'status'      => 'Not Found',
            'title'       => 'Page Not Found',
            'badge'       => '404 Not Found',
            'headline'    => 'We could not find that page.',
            'description' => 'The link may be outdated, the route may have moved, or the address may have a typo.',
            'primary_url' => '/dashboard',
            'primary_txt' => 'Go to Dashboard',
            'accent'      => '#0f172a',
            'icon'        => 'bi-compass',
            'hint'        => 'Verify the URL or use the navigation menu.',
        ],
        500 => [
            'code_label'  => '500',
            'status'      => 'Internal Error',
            'title'       => 'Something Went Wrong',
            'badge'       => '500 Server Error',
            'headline'    => 'We hit an unexpected snag on our end.',
            'description' => 'The request could not be completed right now. Please try again in a moment, or share the reference ID with IT support.',
            'primary_url' => '/',
            'primary_txt' => 'Return to Sign In',
            'accent'      => '#b91c1c',
            'icon'        => 'bi-exclamation-octagon',
            'hint'        => 'Unhandled application exception captured.',
        ],
        503 => [
            'code_label'  => '503',
            'status'      => 'Unavailable',
            'title'       => 'Service Unavailable',
            'badge'       => '503 Unavailable',
            'headline'    => 'The database or portal service is temporarily offline.',
            'description' => 'Please wait a few seconds and retry. If you are running Laragon locally, verify that MySQL is started.',
            'primary_url' => '/',
            'primary_txt' => 'Try Sign In Again',
            'accent'      => '#6b7280',
            'icon'        => 'bi-hdd-network',
            'hint'        => 'Check MySQL / database connectivity.',
        ],
    ];

    public static function render(int $code, ?string $customDescription = null, ?string $referenceId = null): never
    {
        $meta = self::CATALOG[$code] ?? self::CATALOG[500];

        http_response_code($code);

        $errorCode        = $code;
        $codeLabel        = $meta['code_label'];
        $errorStatus      = $meta['status'];
        $errorBadge       = $meta['badge'];
        $errorTitle       = $meta['title'];
        $errorHeadline    = $meta['headline'];
        $errorDescription = $customDescription ?? $meta['description'];
        $primaryUrl       = $meta['primary_url'];
        $primaryLabel     = $meta['primary_txt'];
        $errorAccent      = $meta['accent'];
        $errorIcon        = $meta['icon'];
        $errorHint        = $meta['hint'];
        $errorRef         = ($referenceId !== null && $referenceId !== '') ? $referenceId : null;

        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $viewPath = $basePath . '/resources/views/errors/http.php';

        if (is_file($viewPath)) {
            require $viewPath;
            exit();
        }

        echo '<h1>' . htmlspecialchars($errorBadge, ENT_QUOTES, 'UTF-8') . '</h1>';
        echo '<p>' . htmlspecialchars($errorDescription, ENT_QUOTES, 'UTF-8') . '</p>';
        exit();
    }
}

<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $requestedPath
 * @var array<string, mixed> $appConfig
 */

render_site_header($pageTitle, '', $appConfig);
?>

<section class="error-state card">
    <p class="error-code">404</p>
    <h1>Page not found</h1>
    <p class="lead">
        We couldn't find a route matching <code><?= e($requestedPath ?? '') ?></code>.
    </p>
    <a class="btn-primary" href="<?= e(rtrim((string) ($appConfig['base_url'] ?? ''), '/')) ?>/">Back to Dashboard</a>
</section>

<?php render_site_footer($appConfig); ?>

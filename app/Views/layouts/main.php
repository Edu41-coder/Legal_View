<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e(isset($title) ? "$title - Legal View" : 'Legal View') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= View::e(View::asset('css/app.css')) ?>">
</head>
<body>
<?php if ($showNav ?? true): ?>
    <?= View::partial('partials/navbar', ['active' => $active ?? '']) ?>
<?php endif; ?>
<main class="container py-4">
    <?= isset($breadcrumb) ? View::partial('partials/breadcrumb', ['breadcrumb' => $breadcrumb]) : '' ?>
    <?= View::partial('partials/flash') ?>
    <?= $content ?>
</main>
<footer class="border-top py-3">
    <div class="container small text-body-secondary">Legal View · Copyright © 2026 · Todos los derechos reservados.</div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= View::e(View::asset('js/app.js')) ?>"></script>
<?php foreach ($externalScripts ?? [] as $script): ?>
    <script src="<?= View::e($script) ?>" referrerpolicy="origin"></script>
<?php endforeach; ?>
<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= View::e(View::asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>

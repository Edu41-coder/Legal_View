<?php

use App\Core\View;

$items = static fn (array $rows, string $text, string $date): array => array_map(
    static fn (array $row): array => [
        'text' => $row[$text],
        'date' => $row[$date],
        // Solo enlaces web: nunca javascript: u otros esquemas.
        'url' => preg_match('#\Ahttps?://#i', $row['url'] ?? '') ? $row['url'] : null,
    ],
    $rows
);
?>
<h1 class="h3">Hola, <?= View::e($user['name']) ?></h1>
<p class="text-body-secondary">Asistente jurídico con IA para el derecho boliviano.</p>

<h2 class="h5">Mi espacio</h2>
<?= View::partial('partials/counters', ['counters' => $counters]) ?>

<?php if ($userCounters !== null): ?>
    <h2 class="h5">Investigadores</h2>
    <?= View::partial('partials/counters', ['counters' => $userCounters]) ?>
<?php endif; ?>

<h2 class="h5">Actividad reciente</h2>
<div class="row g-3">
    <?= View::partial('partials/recent', [
        'title' => 'Documentos', 'empty' => 'Todavía no tienes documentos.',
        'items' => array_map(
            static fn (array $d): array => [
                'text' => $d['name'], 'date' => $d['updated_at'], 'url' => View::url('documents/' . $d['id']), 'internal' => true,
            ],
            $documents
        ),
    ]) ?>
    <?= View::partial('partials/recent', [
        'title' => 'Favoritos', 'empty' => 'Todavía no tienes favoritos.',
        'items' => $items($favorites, 'title', 'created_at'),
    ]) ?>
    <?= View::partial('partials/recent', [
        'title' => 'Conversaciones', 'empty' => 'Todavía no tienes conversaciones.',
        'items' => array_map(
            static fn (array $t): array => [
                'text' => $t['title'], 'date' => $t['updated_at'], 'url' => View::url('chat/' . $t['id']), 'internal' => true,
            ],
            $threads
        ),
    ]) ?>
</div>

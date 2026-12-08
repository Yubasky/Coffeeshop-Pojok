<?php
/**
 * Komponen pagination 10 item per halaman yang konsisten.
 *
 * Variabel yang diterima:
 * - array  $pagination : ['page', 'perPage', 'total', 'totalPages', 'from', 'to']
 * - string $basePath   : path relatif, mis. 'owner/menu'
 * - array  $query      : parameter query aktif (tanpa 'page')
 * - string $pageParam  : nama param halaman (default 'page')
 */
$pagination = $pagination ?? null;
if (! is_array($pagination) || ($pagination['total'] ?? 0) <= 0) {
    return;
}

$page       = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['totalPages'] ?? 1);
$total      = (int) ($pagination['total'] ?? 0);
$from       = (int) ($pagination['from'] ?? 0);
$to         = (int) ($pagination['to'] ?? 0);
$basePath   = (string) ($basePath ?? '');
$query      = is_array($query ?? null) ? $query : [];
$pageParam  = (string) ($pageParam ?? 'page');

$buildPageUrl = static function (int $targetPage) use ($basePath, $query, $pageParam): string {
    $params = [];
    foreach ($query as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        $params[$k] = $v;
    }
    if ($targetPage > 1) {
        $params[$pageParam] = $targetPage;
    } else {
        unset($params[$pageParam]);
    }
    return site_url($basePath) . (! empty($params) ? '?' . http_build_query($params) : '');
};

// Susun daftar nomor halaman ringkas dengan ellipsis
$pagesToShow = [];
if ($totalPages <= 7) {
    for ($i = 1; $i <= $totalPages; $i++) {
        $pagesToShow[] = $i;
    }
} else {
    $pagesToShow[] = 1;
    $start = max(2, $page - 1);
    $end   = min($totalPages - 1, $page + 1);
    if ($start > 2) {
        $pagesToShow[] = '...';
    }
    for ($i = $start; $i <= $end; $i++) {
        $pagesToShow[] = $i;
    }
    if ($end < $totalPages - 1) {
        $pagesToShow[] = '...';
    }
    $pagesToShow[] = $totalPages;
}
?>
<div class="pagination-bar" role="navigation" aria-label="Navigasi halaman">
    <div class="pagination-info">
        Menampilkan <strong><?= $from ?>–<?= $to ?></strong> dari <strong><?= $total ?></strong> data
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="pagination-controls">
            <?php if ($page > 1): ?>
                <a href="<?= esc($buildPageUrl($page - 1)) ?>" class="pagination-btn" aria-label="Halaman sebelumnya">‹ Sebelumnya</a>
            <?php else: ?>
                <span class="pagination-btn is-disabled" aria-disabled="true">‹ Sebelumnya</span>
            <?php endif; ?>

            <?php foreach ($pagesToShow as $item): ?>
                <?php if ($item === '...'): ?>
                    <span class="pagination-ellipsis" aria-hidden="true">…</span>
                <?php elseif ((int) $item === $page): ?>
                    <span class="pagination-btn is-active" aria-current="page"><?= (int) $item ?></span>
                <?php else: ?>
                    <a href="<?= esc($buildPageUrl((int) $item)) ?>" class="pagination-btn"><?= (int) $item ?></a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= esc($buildPageUrl($page + 1)) ?>" class="pagination-btn" aria-label="Halaman berikutnya">Berikutnya ›</a>
            <?php else: ?>
                <span class="pagination-btn is-disabled" aria-disabled="true">Berikutnya ›</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

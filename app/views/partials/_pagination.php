<?php if (!empty($pagination) && $pagination['total_pages'] > 1): ?>
<nav class="p-3 border-top border-secondary">
    <ul class="pagination pagination-sm justify-content-center mb-0">
        <?php
        $qs = http_build_query(array_filter($filters ?? [], fn($v) => $v !== '' && $v !== null));
        $sep = $qs ? '&' : '';
        for ($i = 1; $i <= $pagination['total_pages']; $i++):
        ?>
        <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?><?= $qs ? '&' . $qs : '' ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

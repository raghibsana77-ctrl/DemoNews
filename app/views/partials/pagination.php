<?php if (($pager['pages'] ?? 1) > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if ($pager['page'] > 1): ?>
            <a class="page-prev" href="<?= e(page_url($pager['page'] - 1, $query ?? [])) ?>"><?= bp_icon('back') ?> Previous</a>
        <?php endif; ?>
        <div class="page-numbers">
            <?php
            $start = max(1, $pager['page'] - 2);
            $end = min($pager['pages'], $pager['page'] + 2);
            if ($start > 1): ?>
                <a href="<?= e(page_url(1, $query ?? [])) ?>">1</a>
                <?php if ($start > 2): ?><span>…</span><?php endif; ?>
            <?php endif; ?>
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $pager['page']): ?>
                    <span class="current" aria-current="page"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e(page_url($i, $query ?? [])) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($end < $pager['pages']): ?>
                <?php if ($end < $pager['pages'] - 1): ?><span>…</span><?php endif; ?>
                <a href="<?= e(page_url($pager['pages'], $query ?? [])) ?>"><?= $pager['pages'] ?></a>
            <?php endif; ?>
        </div>
        <?php if ($pager['page'] < $pager['pages']): ?>
            <a class="page-next" href="<?= e(page_url($pager['page'] + 1, $query ?? [])) ?>">Next <?= bp_icon('arrow') ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

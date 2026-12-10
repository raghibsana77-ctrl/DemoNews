<?php /** @var array $page */ ?>
<div class="container page-wrap">
    <div class="page-head">
        <span class="kicker"><?= e(site_name()) ?></span>
        <h1><?= e($page['title']) ?></h1>
    </div>
    <div class="page-layout">
        <article class="article-body page-body">
            <?= $page['content'] ?>
        </article>
        <aside class="page-aside">
            <div class="sidebar-block sidebar-brief">
                <span class="kicker">Talk to us</span>
                <h3>News tips & corrections</h3>
                <p>We read every message. Sensitive tips can be sent anonymously.</p>
                <a class="button button-primary button-block" href="<?= e(url('contact')) ?>">Contact the newsroom <?= bp_icon('arrow') ?></a>
                <a class="text-link" href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
            </div>
            <div class="sidebar-block">
                <span class="kicker">More</span>
                <?php foreach (\App\Models\Page::footerPages() as $fpage): ?>
                    <?php if ($fpage['slug'] !== $page['slug']): ?>
                        <a class="side-link" href="<?= e(url('page/' . $fpage['slug'])) ?>"><?= e($fpage['title']) ?> <?= bp_icon('arrow') ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>
</div>

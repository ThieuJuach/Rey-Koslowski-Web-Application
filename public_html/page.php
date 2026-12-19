<?php
/**
 * Renderer for admin-built pages.
 *
 * One template serves every page the admin creates. It follows the same shape
 * as the hand-written inner pages - one .section wrapper, a divider at the
 * top, headings spaced with margin-top - so a built page is indistinguishable
 * from a coded one.
 *
 * Reached as /page.php?slug=x, or /p/x where mod_rewrite is available.
 */
require_once 'config.php';
require_once 'includes/auth.php';

$slug = sanitizeInput($_GET['slug'] ?? '', 80);
$page = $slug !== '' ? getCustomPage($slug) : null;

if (!$page) {
    /*
     * A missing or hidden page is a 404, not an empty shell. Answering 200
     * here would let a crawler index a blank page under a URL that may later
     * hold real content.
     */
    http_response_code(404);
    $pageTitle = 'Page not found';
    $robotsOverride = 'noindex, follow';
    include 'includes/header.php';
    include 'includes/nav.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="content-max">
                <div class="section__divider"></div>
                <h1 class="page-header__title">Page not found</h1>
                <p>That page does not exist, or is not published yet.</p>
                <p><a href="<?= SITE_URL ?>/">Return to the home page</a></p>
            </div>
        </div>
    </section>
    <?php
    include 'includes/footer.php';
    exit;
}

$pageId = (int) $page['id'];

// Read by includes/nav.php to light up the right menu entry.
$currentCustomSlug = $page['slug'];

// One address per page, so the ?slug= and /p/ forms cannot compete as duplicates.
$canonicalOverride = customPageHref($page['slug']);

$pageTitle       = $page['title'];
$metaDescription = $page['meta_description'] ?: ($page['subtitle'] ?: $page['title']);

$sections = getCustomPageSections($pageId);
$people   = getCustomPageItems($pageId, 'person');
$reading  = getCustomPageItems($pageId, 'reading');
$pagePdfs = getCustomPageItems($pageId, 'pdf');

// Featured block and header image use the same per-page namespacing as the
// hand-written pages, prefixed so a built page can never collide with one.
$blockKey      = 'custom-' . $page['slug'];
$featuredImage = getPageFeaturedImage($blockKey);

include 'includes/header.php';
include 'includes/nav.php';
?>

<div class="page-header <?= $featuredImage ? 'page-header--has-bg' : '' ?>"
     <?php if ($featuredImage): ?>
         style="background-image: url('<?= SITE_URL . '/' . e($featuredImage['image_path']) ?>');"
     <?php endif; ?>
>
    <?php if ($featuredImage): ?>
        <div class="page-header__overlay"></div>
    <?php endif; ?>

    <div class="container">
        <div class="page-header__divider"></div>
        <h1 class="page-header__title"><?= e($page['title']) ?></h1>
        <?php if (!empty($page['subtitle'])): ?>
        <p class="page-header__subtitle"><?= e($page['subtitle']) ?></p>
        <?php endif; ?>
        <?php if ($featuredImage && !empty($featuredImage['caption'])): ?>
            <p class="page-header__caption"><?= e($featuredImage['caption']) ?></p>
        <?php endif; ?>
    </div>
</div>

<?= renderFeaturedBlock($blockKey) ?>

<?php
/*
 * Headings after the first are spaced with margin-top, matching the other
 * inner pages. Captured by reference: an arrow function would freeze the flag
 * at its starting value and every heading but the first would lose its gap.
 */
$firstHeading = true;
$gap = function () use (&$firstHeading) {
    if ($firstHeading) { $firstHeading = false; return ''; }
    return ' style="margin-top: 4rem;"';
};
?>
<section class="section">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>

            <?php if (!empty($page['intro'])): ?>
            <div class="prose"><?= formatText($page['intro']) ?></div>
            <?php endif; ?>

            <?php foreach ($sections as $section): ?>
                <?php
                $sectionId   = (int) $section['id'];
                $links       = getCustomPageItems($pageId, 'link',  $sectionId);
                $pdfs        = getCustomPageItems($pageId, 'pdf',   $sectionId);
                $videos      = getCustomPageItems($pageId, 'video', $sectionId);
                $hasAnything = !empty($section['heading']) || !empty($section['body'])
                             || $links || $pdfs || $videos;
                ?>
                <?php if (!$hasAnything) continue; ?>

                <?php if (!empty($section['heading'])): ?>
                <h2 class="section__title"<?= $gap() ?>><?= e($section['heading']) ?></h2>
                <?php endif; ?>

                <?php if (!empty($section['body'])): ?>
                <div class="prose"><?= formatText($section['body']) ?></div>
                <?php endif; ?>

                <?php foreach ($videos as $v): ?>
                    <?php /* renderVideoEmbed returns a click-to-play facade, so the
                              video plays on this page and nothing is requested from
                              YouTube or Vimeo until the visitor presses play. */ ?>
                    <?= renderVideoEmbed($v['url'] ?? '') ?>
                    <?php if (!empty($v['title'])): ?>
                    <p class="text-muted" style="font-size:0.8125rem;margin-top:-0.5rem;"><?= e($v['title']) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($links): ?>
                <ul class="resource-list" style="margin-top:1rem;">
                    <?php foreach ($links as $l): ?>
                        <?php $url = safeUrl($l['url'] ?? ''); ?>
                        <?php if (!$url) continue; ?>
                        <li class="resource-list__item">
                            <a class="resource-list__link" href="<?= $url ?>" target="_blank" rel="noopener">
                                <span class="resource-list__title"><?= e($l['title']) ?></span>
                                <svg class="resource-list__icon" width="16" height="16" viewBox="0 0 24 24"
                                     fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                    <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                                </svg>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

                <?php foreach ($pdfs as $doc): ?>
                    <div class="pdf-inline">
                        <?= renderPdfLink($doc['file_path'] ?: ($doc['url'] ?? ''), $doc['title'] ?: 'View PDF') ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <?php if ($people): ?>
            <h2 class="section__title"<?= $gap() ?>>People</h2>
            <div class="faculty-grid">
                <?php foreach ($people as $p): ?>
                    <?php $profile = safeUrl($p['url'] ?? ''); ?>
                    <?php if ($profile): ?>
                    <a href="<?= $profile ?>" target="_blank" rel="noopener" class="faculty-card">
                        <h3 class="faculty-card__name"><?= e($p['title']) ?></h3>
                        <p class="faculty-card__dept"><?= e($p['subtitle'] ?? '') ?></p>
                    </a>
                    <?php else: ?>
                    <div class="faculty-card">
                        <h3 class="faculty-card__name"><?= e($p['title']) ?></h3>
                        <p class="faculty-card__dept"><?= e($p['subtitle'] ?? '') ?></p>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($pagePdfs): ?>
            <h2 class="section__title"<?= $gap() ?>>Documents</h2>
            <?php foreach ($pagePdfs as $doc): ?>
                <div class="pdf-inline">
                    <?= renderPdfLink($doc['file_path'] ?: ($doc['url'] ?? ''), $doc['title'] ?: 'View PDF') ?>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($reading): ?>
            <h2 class="section__title"<?= $gap() ?>>Further reading</h2>
            <p class="text-muted" style="margin-bottom: 1.5rem;">These open in a new tab.</p>
            <ul class="resource-list">
                <?php foreach ($reading as $r): ?>
                    <?php $url = safeUrl($r['url'] ?? ''); ?>
                    <?php if (!$url) continue; ?>
                    <li class="resource-list__item">
                        <a class="resource-list__link" href="<?= $url ?>" target="_blank" rel="noopener">
                            <span class="resource-list__title"><?= e($r['title']) ?></span>
                            <svg class="resource-list__icon" width="16" height="16" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                            </svg>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

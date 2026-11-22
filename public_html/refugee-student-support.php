<?php
/**
 * Refugee Student Support Program.
 *
 * Every part of this page is editable from the admin: the three prose blocks
 * live in `pages` under refugee-support-* slugs, and the two lists have their
 * own tables. Nothing here is hardcoded content, because the support group
 * changes with staff turnover and the external links rot.
 */
$pageTitle = 'Refugee Student Support Program';
$metaDescription = 'Support for refugee, SIV holder and asylee students at the University at Albany: '
                 . 'admissions and financial aid guidance, advising referrals, and academic help.';
require_once 'config.php';
require_once 'includes/auth.php';
include 'includes/header.php';
include 'includes/nav.php';

$intro     = getPageContent('refugee-student-support');
$barriers  = getPageContent('refugee-support-barriers');
$programme = getPageContent('refugee-support-program');
$members   = getRefugeeSupportMembers();
$resources = getRefugeeSupportResources();

// The programme contact is the site's own address, so it stays correct when the
// Contact page is updated rather than drifting out of step with it.
$contactEmail  = getSetting('contact_email', 'rkoslowski@albany.edu');
$featuredImage = getPageFeaturedImage('refugee-student-support');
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
        <h1 class="page-header__title">Refugee Student Support Program</h1>
        <p class="page-header__subtitle">
            Helping refugee, SIV holder and asylee students in New York State reach
            and finish a degree at the University at Albany.
        </p>

        <?php if ($featuredImage && !empty($featuredImage['caption'])): ?>
            <p class="page-header__caption"><?= e($featuredImage['caption']) ?></p>
        <?php endif; ?>
    </div>
</div>

<?php // Optional highlighted panel, shared with every other public page. ?>
<?= renderFeaturedBlock('refugee-student-support') ?>

<!-- Who the programme is for -->
<?php if (!empty($intro['content'])): ?>
<section class="section">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">Who the program is for</h2>
            <div class="prose"><?= formatText($intro['content']) ?></div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Barriers -->
<?php if (!empty($barriers['content'])): ?>
<section class="section section--alt">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">Barriers to higher education</h2>
            <div class="prose"><?= formatText($barriers['content']) ?></div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- What the programme does -->
<?php if (!empty($programme['content'])): ?>
<section class="section">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">What the program does</h2>
            <div class="prose"><?= formatText($programme['content']) ?></div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Campus Support Group -->
<?php if (!empty($members)): ?>
<section class="section section--alt">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">Campus Support Group</h2>
            <p class="text-muted" style="margin-bottom: 1.5rem;">
                Staff and faculty across the university who coordinate outreach, admissions
                and financial aid navigation, and referrals to other services.
            </p>
            <div class="faculty-grid">
                <?php foreach ($members as $m): ?>
                    <?php $profile = safeUrl($m['profile_url'] ?? ''); ?>
                    <?php if ($profile): ?>
                    <a href="<?= $profile ?>" target="_blank" rel="noopener" class="faculty-card">
                        <h3 class="faculty-card__name"><?= e($m['name']) ?></h3>
                        <p class="faculty-card__dept"><?= e($m['role'] ?? '') ?></p>
                    </a>
                    <?php else: ?>
                    <?php // No profile page, so this is not a link - a card with an
                          // empty href would look clickable and go nowhere. ?>
                    <div class="faculty-card">
                        <h3 class="faculty-card__name"><?= e($m['name']) ?></h3>
                        <p class="faculty-card__dept"><?= e($m['role'] ?? '') ?></p>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Getting in touch -->
<section class="section">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">Interested in the program?</h2>
            <p>
                Refugee students who would like to know what the program offers should contact
                Rey Koslowski at
                <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>.
            </p>
        </div>
    </div>
</section>

<!-- Helpful information -->
<?php if (!empty($resources)): ?>
<section class="section section--alt">
    <div class="container">
        <div class="content-max">
            <div class="section__divider"></div>
            <h2 class="section__title">Helpful information</h2>
            <p class="text-muted" style="margin-bottom: 1.5rem;">
                Admissions, financial aid and credential-evaluation services that refugee
                students most often need. These open in a new tab.
            </p>
            <ul class="resource-list">
                <?php foreach ($resources as $r): ?>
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
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<?php
/*
 * The menu is rendered from navigationItems(), which also feeds the admin's
 * parent picker - so a page filed under "Research" appears under Research
 * here without anyone editing this file.
 *
 * An entry becomes a dropdown as soon as it has children. When it also has a
 * page of its own, that page is the first item in the dropdown, so the parent
 * stays reachable: on a touch screen the trigger opens the menu rather than
 * following the link, and without this its own page would be unreachable.
 */
$navItems = navigationItems();

// page.php sets $currentCustomSlug; everything else is identified by filename.
$current   = currentPage();
$activeSlug = isset($currentCustomSlug) && $currentCustomSlug !== ''
    ? 'custom:' . $currentCustomSlug
    : $current;

$isActive = function (array $item) use ($activeSlug): bool {
    if (in_array($activeSlug, $item['match'] ?? [], true)) return true;
    foreach ($item['children'] ?? [] as $child) {
        if (($child['slug'] ?? null) === $activeSlug) return true;
    }
    return false;
};
?>
<nav class="nav" id="mainNav">
    <div class="nav__container">
        <a href="<?= SITE_URL ?>/" class="nav__brand">Rey Koslowski</a>
        <button class="nav__toggle" id="navToggle" aria-label="Toggle menu">
            <span class="nav__toggle-bar"></span>
            <span class="nav__toggle-bar"></span>
            <span class="nav__toggle-bar"></span>
        </button>
        <div class="nav__menu" id="navMenu">
            <?php foreach ($navItems as $item): ?>
                <?php $active = $isActive($item) ? ' nav__link--active' : ''; ?>

                <?php if (empty($item['children'])): ?>
                    <a href="<?= SITE_URL . e($item['href'] ?? '/') ?>"
                       class="nav__link<?= $active ?>"><?= e($item['label']) ?></a>

                <?php else: ?>
                    <div class="nav__item nav__item--dropdown">
                        <button class="nav__link nav__link--dropdown-trigger<?= $active ?>"
                                aria-expanded="false" aria-haspopup="true" type="button">
                            <?= e($item['label']) ?> &#9662;
                        </button>
                        <div class="nav__dropdown" role="menu">
                            <?php if (!empty($item['href'])): ?>
                            <a href="<?= SITE_URL . e($item['href']) ?>" class="nav__dropdown-link"
                               role="menuitem"><?= e($item['label']) ?> overview</a>
                            <?php endif; ?>
                            <?php foreach ($item['children'] as $child): ?>
                            <a href="<?= SITE_URL . e($child['href']) ?>" class="nav__dropdown-link"
                               role="menuitem"><?= e($child['label']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php /*
                Site search. A real GET form, so it works with scripting
                disabled - the magnifier is then simply a submit button and the
                field is reachable by tab. main.js only adds the expand/collapse
                behaviour on top of that.
            */ ?>
            <form class="nav__search" id="navSearch" method="GET"
                  action="<?= SITE_URL ?>/search.php" role="search">
                <label class="sr-only" for="navSearchField">Search this site</label>
                <input class="nav__search-field" type="search" id="navSearchField"
                       name="q" maxlength="100" placeholder="Search…"
                       value="<?= e($_GET['q'] ?? '') ?>">
                <button class="nav__search-toggle" type="submit" id="navSearchToggle"
                        aria-label="Search" aria-expanded="false">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</nav>
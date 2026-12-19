<?php
/**
 * Admin: edit one admin-built page.
 *
 * Four things live here: the page's own settings, its content blocks, the
 * people credited on it, and its further-reading links. Blocks can carry
 * their own links, PDFs and videos, which is why the item forms ask which
 * block an item belongs to.
 *
 * SECURITY: login required, CSRF on every form, input sanitised, every URL
 * through sanitizeUrl() on the way in and safeUrl() on the way out, uploads
 * through handleFileUpload() which re-encodes and checks real file type.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$adminPage = 'pages';

$pageId = sanitizeInt($_GET['id'] ?? 0, 1);
if (!$pageId) { header('Location: pages.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM custom_pages WHERE id = ?");
$stmt->execute([$pageId]);
$page = $stmt->fetch();
if (!$page) { header('Location: pages.php'); exit; }

$success = !empty($_GET['created']) ? 'Page created. Add its content below.' : '';
$error   = '';

$parentChoices = ['' => 'Top level (its own menu entry)'];
foreach (navigationItems(false) as $item) {
    if ($item['key'] === 'home') continue;
    $parentChoices[$item['key']] = $item['label'];
}

$featuredMsg = handleFeaturedBlockSave('custom-' . $page['slug'], $page['title']);
if ($featuredMsg) $success = $featuredMsg;

/** Re-read the page row after a change, so the form shows what was stored. */
$reloadPage = function () use ($pdo, $pageId) {
    $s = $pdo->prepare("SELECT * FROM custom_pages WHERE id = ?");
    $s->execute([$pageId]);
    return $s->fetch();
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCsrf();
    $action = $_POST['action'];

    // ── page settings ──────────────────────────────────────────────────────
    if ($action === 'save_page') {
        $title  = sanitizeInput($_POST['title'] ?? '', 200);
        $parent = (string) ($_POST['parent_key'] ?? '');
        $sub    = sanitizeInput($_POST['subtitle'] ?? '', 300);
        $meta   = sanitizeInput($_POST['meta_description'] ?? '', 300);
        $intro  = sanitizeInput($_POST['intro'] ?? '', MAX_TEXTAREA_LENGTH);
        $order  = sanitizeInt($_POST['display_order'] ?? 0, 0, 9999) ?? 0;
        $vis    = isset($_POST['is_visible']) ? 1 : 0;

        if ($title === '') {
            $error = 'The page needs a title.';
        } elseif (!array_key_exists($parent, $parentChoices)) {
            $error = 'Choose where the page should appear in the menu.';
        } else {
            /*
             * The slug follows the title, but only while the page is still
             * hidden. Changing it on a published page would break every link
             * anyone has already shared, so once it is live the address stays.
             */
            $slug = $page['slug'];
            if (!$page['is_visible']) {
                $slug = customPageSlug($title, $pageId);
            }
            $stmt = $pdo->prepare(
                "UPDATE custom_pages
                    SET slug = ?, title = ?, parent_key = ?, subtitle = ?, meta_description = ?,
                        intro = ?, display_order = ?, is_visible = ?, updated_at = NOW()
                  WHERE id = ?"
            );
            $stmt->execute([$slug, $title, $parent, $sub, $meta, $intro, $order, $vis, $pageId]);
            $page = $reloadPage();
            $success = 'Page settings saved.';
        }

    // ── content blocks ─────────────────────────────────────────────────────
    } elseif ($action === 'add_section' || $action === 'edit_section') {
        $heading = sanitizeInput($_POST['heading'] ?? '', 200);
        $body    = sanitizeInput($_POST['body'] ?? '', MAX_TEXTAREA_LENGTH);
        $order   = sanitizeInt($_POST['display_order'] ?? 0, 0, 9999) ?? 0;

        if ($heading === '' && $body === '') {
            $error = 'A content block needs a heading or some text.';
        } elseif ($action === 'add_section') {
            $pdo->prepare(
                "INSERT INTO custom_page_sections (page_id, heading, body, display_order)
                 VALUES (?, ?, ?, ?)"
            )->execute([$pageId, $heading, $body, $order]);
            $success = 'Content block added.';
        } else {
            $sid = sanitizeInt($_POST['id'] ?? 0, 1);
            if ($sid) {
                $pdo->prepare(
                    "UPDATE custom_page_sections
                        SET heading = ?, body = ?, display_order = ?, updated_at = NOW()
                      WHERE id = ? AND page_id = ?"
                )->execute([$heading, $body, $order, $sid, $pageId]);
                $success = 'Content block saved.';
            }
        }

    } elseif ($action === 'delete_section') {
        $sid = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($sid) {
            // Items attached to it go too, through ON DELETE CASCADE.
            $pdo->prepare("DELETE FROM custom_page_sections WHERE id = ? AND page_id = ?")
                ->execute([$sid, $pageId]);
            $success = 'Content block removed.';
        }

    // ── items: people, reading, links, PDFs, videos ────────────────────────
    } elseif ($action === 'add_item' || $action === 'edit_item') {
        $type  = (string) ($_POST['item_type'] ?? '');
        $title = sanitizeInput($_POST['title'] ?? '', 300);
        $sub   = sanitizeInput($_POST['subtitle'] ?? '', 300);
        $order = sanitizeInt($_POST['display_order'] ?? 0, 0, 9999) ?? 0;
        $url   = sanitizeUrl($_POST['url'] ?? '');

        // Only link/pdf/video may hang off a block; people and reading are
        // page-level, so a stray section_id on those is dropped.
        $sectionId = null;
        if (in_array($type, ['link', 'pdf', 'video'], true)) {
            $candidate = sanitizeInt($_POST['section_id'] ?? 0, 1);
            if ($candidate) {
                $check = $pdo->prepare("SELECT COUNT(*) FROM custom_page_sections WHERE id = ? AND page_id = ?");
                $check->execute([$candidate, $pageId]);
                if ((int) $check->fetchColumn() === 1) $sectionId = $candidate;
            }
        }

        $filePath = sanitizeInput($_POST['existing_file_path'] ?? '', 500);
        if ($type === 'pdf' && !empty($_FILES['pdf_file']['name'])) {
            $uploaded = handleFileUpload($_FILES['pdf_file'], 'pdfs');
            if ($uploaded) {
                $filePath = $uploaded;
            } else {
                $error = 'That file was rejected. Upload a PDF under the size limit.';
            }
        }

        if ($error !== '') {
            // keep the message from the upload failure
        } elseif (!in_array($type, customPageItemTypes(), true)) {
            $error = 'Unknown item type.';
        } elseif ($title === '') {
            $error = 'Give the item a title or name.';
        } elseif ($url === false) {
            $error = 'That link is not a valid web address.';
        } elseif ($type === 'video' && !$url) {
            $error = 'A video needs a YouTube or Vimeo address.';
        } elseif (in_array($type, ['reading', 'link'], true) && !$url) {
            $error = 'A link needs a web address.';
        } elseif ($type === 'pdf' && $filePath === '' && !$url) {
            $error = 'Upload a PDF, or give a link to one.';
        } elseif ($action === 'add_item') {
            $pdo->prepare(
                "INSERT INTO custom_page_items
                    (page_id, section_id, item_type, title, subtitle, url, file_path, display_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([$pageId, $sectionId, $type, $title, $sub, $url ?: '', $filePath, $order]);
            $success = 'Item added.';
        } else {
            $iid = sanitizeInt($_POST['id'] ?? 0, 1);
            if ($iid) {
                $pdo->prepare(
                    "UPDATE custom_page_items
                        SET section_id = ?, item_type = ?, title = ?, subtitle = ?, url = ?,
                            file_path = ?, display_order = ?, updated_at = NOW()
                      WHERE id = ? AND page_id = ?"
                )->execute([$sectionId, $type, $title, $sub, $url ?: '', $filePath, $order, $iid, $pageId]);
                $success = 'Item saved.';
            }
        }

    } elseif ($action === 'delete_item') {
        $iid = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($iid) {
            $pdo->prepare("DELETE FROM custom_page_items WHERE id = ? AND page_id = ?")
                ->execute([$iid, $pageId]);
            $success = 'Item removed.';
        }
    }
}

$page     = $reloadPage();
$sections = $pdo->prepare("SELECT * FROM custom_page_sections WHERE page_id = ? ORDER BY display_order ASC, id ASC");
$sections->execute([$pageId]);
$sections = $sections->fetchAll();

$itemsStmt = $pdo->prepare("SELECT * FROM custom_page_items WHERE page_id = ? ORDER BY display_order ASC, id ASC");
$itemsStmt->execute([$pageId]);
$allItems = $itemsStmt->fetchAll();

$itemsByType = ['person' => [], 'reading' => [], 'link' => [], 'pdf' => [], 'video' => []];
foreach ($allItems as $it) {
    if (isset($itemsByType[$it['item_type']])) $itemsByType[$it['item_type']][] = $it;
}

$sectionName = function (?int $id) use ($sections): string {
    if (!$id) return 'Page level';
    foreach ($sections as $s) {
        if ((int) $s['id'] === $id) return $s['heading'] !== '' ? $s['heading'] : 'Untitled block';
    }
    return 'Page level';
};

$editItem = null;
if (isset($_GET['edit_item'])) {
    $iid = sanitizeInt($_GET['edit_item'], 1);
    if ($iid) {
        $s = $pdo->prepare("SELECT * FROM custom_page_items WHERE id = ? AND page_id = ?");
        $s->execute([$iid, $pageId]);
        $editItem = $s->fetch() ?: null;
    }
}
$editSection = null;
if (isset($_GET['edit_section'])) {
    $sid = sanitizeInt($_GET['edit_section'], 1);
    if ($sid) {
        $s = $pdo->prepare("SELECT * FROM custom_page_sections WHERE id = ? AND page_id = ?");
        $s->execute([$sid, $pageId]);
        $editSection = $s->fetch() ?: null;
    }
}

/** One add/edit form, reused for each item kind. */
function itemForm(string $type, string $legend, string $titleLabel, array $sections,
                  ?array $editItem, int $count, string $help = '', bool $wantsSection = false,
                  bool $wantsSubtitle = false, bool $wantsUpload = false): void {
    $editing = $editItem && $editItem['item_type'] === $type;
    ?>
    <div class="admin-card">
        <div class="admin-card__header">
            <h2 class="admin-card__title"><?= $editing ? 'Edit' : 'Add' ?> <?= e($legend) ?></h2>
            <?php if ($editing): ?>
            <a href="?id=<?= (int) $_GET['id'] ?>" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">&larr; Cancel Edit</a>
            <?php endif; ?>
        </div>
        <?php if ($help): ?>
        <p style="color:var(--color-muted);font-size:0.8125rem;margin-bottom:1rem;"><?= $help ?></p>
        <?php endif; ?>
        <form method="POST"<?= $wantsUpload ? ' enctype="multipart/form-data"' : '' ?>>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'edit_item' : 'add_item' ?>">
            <input type="hidden" name="item_type" value="<?= e($type) ?>">
            <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editItem['id'] ?>">
            <input type="hidden" name="existing_file_path" value="<?= e($editItem['file_path'] ?? '') ?>">
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:<?= $wantsSubtitle ? '1fr 1fr' : '1fr' ?>;gap:1rem;">
                <div class="form-group">
                    <label class="form-label"><?= e($titleLabel) ?> *</label>
                    <input class="form-input" type="text" name="title" required maxlength="300"
                           value="<?= e($editing ? $editItem['title'] : '') ?>">
                </div>
                <?php if ($wantsSubtitle): ?>
                <div class="form-group">
                    <label class="form-label">Role / description</label>
                    <input class="form-input" type="text" name="subtitle" maxlength="300"
                           value="<?= e($editing ? ($editItem['subtitle'] ?? '') : '') ?>">
                </div>
                <?php endif; ?>
            </div>

            <div style="display:grid;grid-template-columns:<?= $wantsSection ? '2fr 1fr 1fr' : '3fr 1fr' ?>;gap:1rem;">
                <div class="form-group">
                    <label class="form-label">
                        Web address <?= $type === 'pdf' ? '(or upload below)' : '*' ?>
                    </label>
                    <input class="form-input" type="url" name="url" maxlength="500"
                           placeholder="<?= $type === 'video' ? 'https://www.youtube.com/watch?v=...' : 'https://...' ?>"
                           value="<?= e($editing ? ($editItem['url'] ?? '') : '') ?>">
                </div>
                <?php if ($wantsSection): ?>
                <div class="form-group">
                    <label class="form-label">Show in</label>
                    <select class="form-select" name="section_id">
                        <option value="0">Page level</option>
                        <?php foreach ($sections as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"
                            <?= $editing && (int) ($editItem['section_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>>
                            <?= e($s['heading'] !== '' ? $s['heading'] : 'Untitled block') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Order</label>
                    <input class="form-input" type="number" name="display_order" min="0" max="9999"
                           value="<?= (int) ($editing ? $editItem['display_order'] : $count) ?>">
                </div>
            </div>

            <?php if ($wantsUpload): ?>
            <div class="form-group">
                <label class="form-label">PDF file</label>
                <?php if ($editing && !empty($editItem['file_path'])): ?>
                <p style="font-size:0.8125rem;margin-bottom:0.5rem;">
                    Current: <a href="<?= SITE_URL . '/' . e($editItem['file_path']) ?>" target="_blank" rel="noopener"><?= e(basename($editItem['file_path'])) ?></a>
                </p>
                <?php endif; ?>
                <input class="form-input" type="file" name="pdf_file" accept="application/pdf">
            </div>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary"><?= $editing ? 'Save' : 'Add' ?></button>
        </form>
    </div>
    <?php
}

/** The list under each item form. */
function itemList(string $heading, array $rows, callable $sectionName, bool $showSection = false): void {
    if (!$rows) return;
    ?>
    <div class="admin-card">
        <div class="admin-card__header">
            <h2 class="admin-card__title"><?= e($heading) ?> (<?= count($rows) ?>)</h2>
        </div>
        <?php foreach ($rows as $r): ?>
        <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem 0;border-bottom:1px solid var(--admin-border);">
            <span style="font-size:0.75rem;color:var(--color-muted);min-width:1.5rem;"><?= (int) $r['display_order'] ?></span>
            <div style="flex:1;min-width:0;">
                <strong><?= e($r['title']) ?></strong>
                <?php if (!empty($r['subtitle'])): ?>
                <span style="color:var(--color-muted);font-size:0.8125rem;"> &middot; <?= e($r['subtitle']) ?></span>
                <?php endif; ?>
                <?php if ($showSection): ?>
                <span class="badge" style="margin-left:0.5rem;"><?= e($sectionName($r['section_id'] ? (int) $r['section_id'] : null)) ?></span>
                <?php endif; ?>
                <?php if (!empty($r['url'])): ?>
                <br><a href="<?= safeUrl($r['url']) ?>" target="_blank" rel="noopener"
                       style="font-size:0.75rem;color:var(--admin-accent);word-break:break-all;"><?= e($r['url']) ?></a>
                <?php elseif (!empty($r['file_path'])): ?>
                <br><a href="<?= SITE_URL . '/' . e($r['file_path']) ?>" target="_blank" rel="noopener"
                       style="font-size:0.75rem;color:var(--admin-accent);"><?= e(basename($r['file_path'])) ?></a>
                <?php endif; ?>
            </div>
            <a href="?id=<?= (int) $_GET['id'] ?>&edit_item=<?= (int) $r['id'] ?>" class="btn btn--outline"
               style="padding:0.25rem 0.75rem;font-size:0.75rem;">Edit</a>
            <form method="POST" style="display:inline" data-confirm="Remove this item?">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_item">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button type="submit" class="btn btn--danger" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Delete</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Edit <?= e($page['title']) ?> | <?= SITE_TITLE ?> Admin</title>
        <link rel="stylesheet" href="<?= asset('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title"><?= e($page['title']) ?></h1>
            <div>
                <a href="pages.php" class="btn btn--outline">&larr; All pages</a>
                <a href="<?= SITE_URL . e(customPageHref($page['slug'])) ?>" target="_blank" rel="noopener"
                   class="btn btn--outline">Preview &#8599;</a>
            </div>
        </div>

        <?php if ($success): ?><div class="alert alert--success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>

        <?php // ── page settings ──────────────────────────────────────── ?>
        <div class="admin-card">
            <div class="admin-card__header"><h2 class="admin-card__title">Page settings</h2></div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save_page">
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label" for="p_title">Title *</label>
                        <input class="form-input" type="text" id="p_title" name="title" required maxlength="200"
                               value="<?= e($page['title']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="p_parent">Appears under</label>
                        <select class="form-select" id="p_parent" name="parent_key">
                            <?php foreach ($parentChoices as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $page['parent_key'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_sub">Subtitle</label>
                    <input class="form-input" type="text" id="p_sub" name="subtitle" maxlength="300"
                           placeholder="One line under the page title"
                           value="<?= e($page['subtitle'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_meta">Search-result description</label>
                    <input class="form-input" type="text" id="p_meta" name="meta_description" maxlength="300"
                           placeholder="Shown by Google. Aim for 120-155 characters."
                           value="<?= e($page['meta_description'] ?? '') ?>">
                    <small style="color:var(--color-muted);">
                        Currently <?= mb_strlen((string) ($page['meta_description'] ?? '')) ?> characters.
                        Left blank, the subtitle is used.
                    </small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_intro">Opening text</label>
                    <textarea class="form-textarea" id="p_intro" name="intro" rows="6"
                              placeholder="Appears before the first content block. Blank lines separate paragraphs."><?= e($page['intro'] ?? '') ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:1rem;align-items:center;">
                    <div class="form-group">
                        <label class="form-label" for="p_order">Menu order</label>
                        <input class="form-input" type="number" id="p_order" name="display_order" min="0" max="9999"
                               value="<?= (int) $page['display_order'] ?>">
                    </div>
                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:0.5rem;">
                            <input type="checkbox" name="is_visible" value="1" <?= $page['is_visible'] ? 'checked' : '' ?>>
                            <span class="form-label" style="margin:0;">Published (visible in the menu and to visitors)</span>
                        </label>
                        <small style="color:var(--color-muted);">
                            Address: <code><?= e(customPageHref($page['slug'])) ?></code>.
                            <?= $page['is_visible']
                                ? 'Fixed now the page is published, so shared links keep working.'
                                : 'Follows the title until the page is published.' ?>
                        </small>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary">Save Page Settings</button>
            </form>
        </div>

        <?= renderFeaturedBlockCard('custom-' . $page['slug'], $page['title']) ?>

        <?php // ── content blocks ─────────────────────────────────────── ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $editSection ? 'Edit Content Block' : 'Add Content Block' ?></h2>
                <?php if ($editSection): ?>
                <a href="?id=<?= $pageId ?>" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">&larr; Cancel Edit</a>
                <?php endif; ?>
            </div>
            <p style="color:var(--color-muted);font-size:0.8125rem;margin-bottom:1rem;">
                A heading and its text. Blank lines separate paragraphs; links and simple lists
                are allowed, for example <code>&lt;a href="https://example.com"&gt;link text&lt;/a&gt;</code>
                or <code>&lt;ul&gt;&lt;li&gt;point&lt;/li&gt;&lt;/ul&gt;</code>.
            </p>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editSection ? 'edit_section' : 'add_section' ?>">
                <?php if ($editSection): ?><input type="hidden" name="id" value="<?= (int) $editSection['id'] ?>"><?php endif; ?>
                <div style="display:grid;grid-template-columns:3fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Heading</label>
                        <input class="form-input" type="text" name="heading" maxlength="200"
                               value="<?= e($editSection['heading'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Order</label>
                        <input class="form-input" type="number" name="display_order" min="0" max="9999"
                               value="<?= (int) ($editSection['display_order'] ?? count($sections)) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Text</label>
                    <textarea class="form-textarea" name="body" rows="8"><?= e($editSection['body'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn--primary"><?= $editSection ? 'Save Block' : 'Add Block' ?></button>
            </form>
        </div>

        <?php if ($sections): ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title">Content Blocks (<?= count($sections) ?>)</h2>
            </div>
            <?php foreach ($sections as $s): ?>
            <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem 0;border-bottom:1px solid var(--admin-border);">
                <span style="font-size:0.75rem;color:var(--color-muted);min-width:1.5rem;"><?= (int) $s['display_order'] ?></span>
                <div style="flex:1;min-width:0;">
                    <strong><?= e($s['heading'] !== '' ? $s['heading'] : 'Untitled block') ?></strong>
                    <br><span style="color:var(--color-muted);font-size:0.8125rem;">
                        <?= e(mb_substr(trim(strip_tags((string) $s['body'])), 0, 90)) ?><?= mb_strlen(trim(strip_tags((string) $s['body']))) > 90 ? '...' : '' ?>
                    </span>
                </div>
                <a href="?id=<?= $pageId ?>&edit_section=<?= (int) $s['id'] ?>" class="btn btn--outline"
                   style="padding:0.25rem 0.75rem;font-size:0.75rem;">Edit</a>
                <form method="POST" style="display:inline" data-confirm="Remove this block and anything attached to it?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_section">
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <button type="submit" class="btn btn--danger" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Delete</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php
        itemForm('video', 'Video', 'Caption', $sections, $editItem, count($itemsByType['video']),
            'Paste a YouTube or Vimeo address. The video plays on this page - visitors press play here '
          . 'rather than being sent to YouTube. Nothing is requested from YouTube until they do.',
            true, false, false);
        itemList('Videos', $itemsByType['video'], $sectionName, true);

        itemForm('link', 'Link', 'Link text', $sections, $editItem, count($itemsByType['link']),
            'A link shown inside one of the content blocks. Opens in a new tab.',
            true, false, false);
        itemList('Links', $itemsByType['link'], $sectionName, true);

        itemForm('pdf', 'PDF', 'Document title', $sections, $editItem, count($itemsByType['pdf']),
            'Upload a PDF, or link to one elsewhere. It opens in the browser viewer in a new tab.',
            true, false, true);
        itemList('PDFs', $itemsByType['pdf'], $sectionName, true);

        itemForm('person', 'Person', 'Name', $sections, $editItem, count($itemsByType['person']),
            'People credited on this page. Each becomes a card linking to their profile.',
            false, true, false);
        itemList('People', $itemsByType['person'], $sectionName, false);

        itemForm('reading', 'Further Reading Link', 'Title', $sections, $editItem, count($itemsByType['reading']),
            'Additional reading, listed at the end of the page. Opens in a new tab.',
            false, false, false);
        itemList('Further Reading', $itemsByType['reading'], $sectionName, false);
        ?>
    </div>
</div>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>

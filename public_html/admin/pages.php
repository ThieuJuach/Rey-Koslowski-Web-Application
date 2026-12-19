<?php
/**
 * Admin: the list of admin-built pages, and where new ones are created.
 *
 * Creating a page asks only for a title and where it belongs in the menu;
 * everything else is filled in on the editor afterwards, so the first step
 * cannot stall on a form with a dozen empty boxes.
 *
 * SECURITY: login required, CSRF on every form, input sanitised, the parent
 * menu key checked against navigationItems() rather than trusted.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$adminPage = 'pages';
$success = '';
$error   = '';

/*
 * Valid parents are the built-in menu entries only. A page cannot be filed
 * under another built page: that would allow a menu nested two deep, which
 * the nav does not render and which nobody can use on a phone.
 */
$parentChoices = ['' => 'Top level (its own menu entry)'];
foreach (navigationItems(false) as $item) {
    if ($item['key'] === 'home') continue;   // nothing sensibly lives under Home
    $parentChoices[$item['key']] = $item['label'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCsrf();

    if ($_POST['action'] === 'create') {
        $title  = sanitizeInput($_POST['title'] ?? '', 200);
        $parent = (string) ($_POST['parent_key'] ?? '');

        if ($title === '') {
            $error = 'Give the page a title.';
        } elseif (!array_key_exists($parent, $parentChoices)) {
            $error = 'Choose where the page should appear in the menu.';
        } else {
            $slug = customPageSlug($title);
            $stmt = $pdo->prepare(
                "INSERT INTO custom_pages (slug, title, parent_key, display_order)
                 VALUES (?, ?, ?, ?)"
            );
            $order = (int) $pdo->query("SELECT COALESCE(MAX(display_order), 0) + 1 FROM custom_pages")->fetchColumn();
            $stmt->execute([$slug, $title, $parent, $order]);
            $newId = (int) $pdo->lastInsertId();

            // Straight into the editor: a freshly created page is empty and the
            // next thing anyone wants is to put something on it.
            header('Location: edit-page.php?id=' . $newId . '&created=1');
            exit;
        }

    } elseif ($_POST['action'] === 'delete') {
        $id = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($id) {
            // Sections and items go with it through ON DELETE CASCADE.
            $pdo->prepare("DELETE FROM custom_pages WHERE id = ?")->execute([$id]);
            $success = 'Page deleted.';
        }

    } elseif ($_POST['action'] === 'toggle') {
        $id = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($id) {
            $pdo->prepare(
                "UPDATE custom_pages SET is_visible = 1 - is_visible, updated_at = NOW() WHERE id = ?"
            )->execute([$id]);
            $success = 'Page visibility changed.';
        }
    }
}

$pages = $pdo->query(
    "SELECT p.*,
            (SELECT COUNT(*) FROM custom_page_sections s WHERE s.page_id = p.id) AS section_count,
            (SELECT COUNT(*) FROM custom_page_items i WHERE i.page_id = p.id)    AS item_count
       FROM custom_pages p
      ORDER BY p.display_order ASC, p.title ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Pages | <?= SITE_TITLE ?> Admin</title>
        <?php // Self-hosted: see assets/css/fonts.css. ?>
        <link rel="stylesheet" href="<?= asset('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title">Pages</h1>
            <a href="<?= SITE_URL ?>/" target="_blank" class="btn btn--outline">View Site &#8599;</a>
        </div>

        <?php if ($success): ?><div class="alert alert--success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title">Create a page</h2>
            </div>
            <p style="color:var(--color-muted);font-size:0.8125rem;margin-bottom:1rem;">
                Choose a title and where it should appear in the site menu. You will be taken
                straight to the editor to add content, people, links, PDFs and videos.
            </p>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label" for="new_title">Page title *</label>
                        <input class="form-input" type="text" id="new_title" name="title" required maxlength="200"
                               placeholder="e.g. Visiting Fellows Program">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="new_parent">Appears under</label>
                        <select class="form-select" id="new_parent" name="parent_key">
                            <?php foreach ($parentChoices as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $key === 'service' ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color:var(--color-muted);">
                            The menu entry turns into a drop-down if it is not one already.
                        </small>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary">Create Page</button>
            </form>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title">Your pages (<?= count($pages) ?>)</h2>
            </div>
            <?php if (empty($pages)): ?>
            <p style="color:var(--color-muted);font-size:0.875rem;">
                No pages yet. Create one above and it will appear in the site menu.
            </p>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Page</th><th>Appears under</th><th>Content</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pages as $p): ?>
                    <tr>
                        <td>
                            <strong><?= e($p['title']) ?></strong><br>
                            <a href="<?= SITE_URL . e(customPageHref($p['slug'])) ?>" target="_blank" rel="noopener"
                               style="font-size:0.75rem;color:var(--admin-accent);">/<?= e($p['slug']) ?> &#8599;</a>
                        </td>
                        <td style="font-size:0.875rem;">
                            <?= e($parentChoices[$p['parent_key']] ?? $p['parent_key'] ?: 'Top level') ?>
                        </td>
                        <td style="font-size:0.8125rem;color:var(--color-muted);">
                            <?= (int) $p['section_count'] ?> section<?= (int) $p['section_count'] === 1 ? '' : 's' ?>,
                            <?= (int) $p['item_count'] ?> item<?= (int) $p['item_count'] === 1 ? '' : 's' ?>
                        </td>
                        <td>
                            <?php if ($p['is_visible']): ?>
                                <span class="badge badge--success">Published</span>
                            <?php else: ?>
                                <span class="badge badge--warning">Hidden</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a href="edit-page.php?id=<?= (int) $p['id'] ?>" class="btn btn--outline"
                               style="padding:0.25rem 0.75rem;font-size:0.75rem;">Edit</a>
                            <form method="POST" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">
                                    <?= $p['is_visible'] ? 'Hide' : 'Publish' ?>
                                </button>
                            </form>
                            <form method="POST" style="display:inline"
                                  data-confirm="Delete &quot;<?= e($p['title']) ?>&quot; and everything on it? This cannot be undone.">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn--danger" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>

<?php
/**
 * Admin: Refugee Student Support Program.
 *
 * Three editable prose blocks plus two lists - the Campus Support Group and the
 * helpful-information links. The prose lives in `pages` under refugee-support-*
 * slugs, which reuses getPageContent() and the existing upsert rather than
 * adding a table for three text fields.
 *
 * SECURITY: login required, CSRF on every form, all input sanitised, every URL
 * through sanitizeUrl() on the way in and safeUrl() on the way out.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$adminPage = 'edit-refugee-support';

// Optional featured panel for the public page (shared helper).
$featuredMsg = handleFeaturedBlockSave('refugee-student-support', 'Refugee Student Support');

$success = '';
$error   = '';
$editMember   = null;
$editResource = null;

/*
 * The three prose blocks, keyed by the slug each is stored under. Declared
 * here so the save handler and the form below cannot disagree about which
 * slugs exist - an unknown slug is rejected rather than silently creating a
 * stray row in `pages`.
 */
$PROSE = [
    'refugee-student-support'  => ['Who the program is for', 'Refugee Student Support Program'],
    'refugee-support-barriers' => ['Barriers to higher education', 'Barriers refugee students face'],
    'refugee-support-program'  => ['What the program does', 'What the program does'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCsrf();
    $action = $_POST['action'];

    if ($action === 'save_prose') {
        $slug = (string) ($_POST['slug'] ?? '');
        if (!isset($PROSE[$slug])) {
            $error = 'Unknown section.';
        } else {
            $body = sanitizeInput($_POST['content'] ?? '', MAX_TEXTAREA_LENGTH);
            $stmt = $pdo->prepare(
                "INSERT INTO pages (slug, title, content) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE content = VALUES(content), updated_at = NOW()"
            );
            $stmt->execute([$slug, $PROSE[$slug][1], $body]);
            $success = $PROSE[$slug][0] . ' saved.';
        }

    } elseif ($action === 'add_member' || ($action === 'edit_member' && isset($_POST['id']))) {
        $name  = sanitizeInput($_POST['name'] ?? '', 200);
        $role  = sanitizeInput($_POST['role'] ?? '', 200);
        $url   = sanitizeUrl($_POST['profile_url'] ?? '');
        $order = sanitizeInt($_POST['display_order'] ?? 0, 0, 9999) ?? 0;

        if ($name === '') {
            $error = 'A name is required.';
        } elseif ($url === false) {
            $error = 'That profile link is not a valid web address.';
        } elseif ($action === 'add_member') {
            $stmt = $pdo->prepare(
                "INSERT INTO refugee_support_members (name, role, profile_url, display_order)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $role, $url ?: '', $order]);
            $success = 'Support group member added.';
        } else {
            $id = sanitizeInt($_POST['id'], 1);
            if ($id) {
                $stmt = $pdo->prepare(
                    "UPDATE refugee_support_members
                        SET name = ?, role = ?, profile_url = ?, display_order = ?, updated_at = NOW()
                      WHERE id = ?"
                );
                $stmt->execute([$name, $role, $url ?: '', $order, $id]);
                $success = 'Support group member updated.';
            }
        }

    } elseif ($action === 'add_resource' || ($action === 'edit_resource' && isset($_POST['id']))) {
        $title = sanitizeInput($_POST['title'] ?? '', 300);
        $url   = sanitizeUrl($_POST['url'] ?? '');
        $order = sanitizeInt($_POST['display_order'] ?? 0, 0, 9999) ?? 0;

        if ($title === '') {
            $error = 'A title is required.';
        } elseif ($url === false || $url === '') {
            $error = 'A valid web address is required for a link.';
        } elseif ($action === 'add_resource') {
            $stmt = $pdo->prepare(
                "INSERT INTO refugee_support_resources (title, url, display_order) VALUES (?, ?, ?)"
            );
            $stmt->execute([$title, $url, $order]);
            $success = 'Link added.';
        } else {
            $id = sanitizeInt($_POST['id'], 1);
            if ($id) {
                $stmt = $pdo->prepare(
                    "UPDATE refugee_support_resources
                        SET title = ?, url = ?, display_order = ?, updated_at = NOW()
                      WHERE id = ?"
                );
                $stmt->execute([$title, $url, $order, $id]);
                $success = 'Link updated.';
            }
        }

    } elseif ($action === 'delete_member') {
        $id = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($id) {
            $pdo->prepare("DELETE FROM refugee_support_members WHERE id = ?")->execute([$id]);
            $success = 'Support group member removed.';
        }

    } elseif ($action === 'delete_resource') {
        $id = sanitizeInt($_POST['id'] ?? 0, 1);
        if ($id) {
            $pdo->prepare("DELETE FROM refugee_support_resources WHERE id = ?")->execute([$id]);
            $success = 'Link removed.';
        }
    }
}

if (isset($_GET['edit_member'])) {
    $id = sanitizeInt($_GET['edit_member'], 1);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM refugee_support_members WHERE id = ?");
        $stmt->execute([$id]);
        $editMember = $stmt->fetch() ?: null;
    }
}
if (isset($_GET['edit_resource'])) {
    $id = sanitizeInt($_GET['edit_resource'], 1);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM refugee_support_resources WHERE id = ?");
        $stmt->execute([$id]);
        $editResource = $stmt->fetch() ?: null;
    }
}

$members   = $pdo->query("SELECT * FROM refugee_support_members ORDER BY display_order ASC, id ASC")->fetchAll();
$resources = $pdo->query("SELECT * FROM refugee_support_resources ORDER BY display_order ASC, id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Edit Refugee Student Support | <?= SITE_TITLE ?> Admin</title>
        <?php // Self-hosted: see assets/css/fonts.css. Loading these from
              // Google sent every visitor's IP there before they had answered
              // the consent banner. ?>
        <link rel="stylesheet" href="<?= asset('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-header__title">Refugee Student Support</h1>
            <a href="<?= SITE_URL ?>/refugee-student-support.php" target="_blank" class="btn btn--outline">Preview &#8599;</a>
        </div>

        <?php if (!empty($featuredMsg)): ?><div class="alert alert--success"><?= e($featuredMsg) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert--success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>

        <?= renderFeaturedBlockCard('refugee-student-support', 'Refugee Student Support') ?>

        <?php // ── The three prose blocks ───────────────────────────────── ?>
        <?php foreach ($PROSE as $slug => [$heading, $storedTitle]): ?>
            <?php $row = getPageContent($slug); ?>
            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title"><?= e($heading) ?></h2>
                </div>
                <p style="color:var(--color-muted);font-size:0.8125rem;margin-bottom:1rem;">
                    Blank lines separate paragraphs. Links and simple lists are allowed, for example
                    <code>&lt;a href="https://example.com"&gt;link text&lt;/a&gt;</code> or
                    <code>&lt;ul&gt;&lt;li&gt;point&lt;/li&gt;&lt;/ul&gt;</code>.
                    Leave the box empty to hide this section from the page.
                </p>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_prose">
                    <input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <div class="form-group">
                        <label class="form-label" for="prose_<?= e($slug) ?>"><?= e($heading) ?></label>
                        <textarea class="form-textarea" id="prose_<?= e($slug) ?>" name="content"
                                  rows="10"><?= e($row['content'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn--primary">Save</button>
                </form>
            </div>
        <?php endforeach; ?>

        <?php // ── Campus Support Group ──────────────────────────────────── ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $editMember ? 'Edit Member' : 'Add Support Group Member' ?></h2>
                <?php if ($editMember): ?>
                <a href="edit-refugee-support.php" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">&larr; Cancel Edit</a>
                <?php endif; ?>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editMember ? 'edit_member' : 'add_member' ?>">
                <?php if ($editMember): ?><input type="hidden" name="id" value="<?= (int) $editMember['id'] ?>"><?php endif; ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label" for="member_name">Name *</label>
                        <input class="form-input" type="text" id="member_name" name="name" required maxlength="200"
                               value="<?= e($editMember['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="member_role">Role / department</label>
                        <input class="form-input" type="text" id="member_role" name="role" maxlength="200"
                               placeholder="e.g. Admissions"
                               value="<?= e($editMember['role'] ?? '') ?>">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:3fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label" for="member_url">Profile link</label>
                        <input class="form-input" type="url" id="member_url" name="profile_url" maxlength="500"
                               placeholder="https://www.albany.edu/..."
                               value="<?= e($editMember['profile_url'] ?? '') ?>">
                        <small style="color:var(--color-muted);">Leave blank and the card is shown without a link.</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="member_order">Order</label>
                        <input class="form-input" type="number" id="member_order" name="display_order" min="0" max="9999"
                               value="<?= (int) ($editMember['display_order'] ?? count($members)) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary"><?= $editMember ? 'Update Member' : 'Add Member' ?></button>
            </form>
        </div>

        <?php if (!empty($members)): ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title">Campus Support Group (<?= count($members) ?>)</h2>
            </div>
            <?php foreach ($members as $m): ?>
            <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem 0;border-bottom:1px solid var(--admin-border);">
                <span style="font-size:0.75rem;color:var(--color-muted);min-width:1.5rem;"><?= (int) $m['display_order'] ?></span>
                <div style="flex:1">
                    <strong><?= e($m['name']) ?></strong>
                    <?php if (!empty($m['role'])): ?>
                    <span style="color:var(--color-muted);font-size:0.8125rem;"> &middot; <?= e($m['role']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($m['profile_url'])): ?>
                    <a href="<?= safeUrl($m['profile_url']) ?>" target="_blank" rel="noopener"
                       style="font-size:0.75rem;color:var(--admin-accent);margin-left:0.5rem;">&#128279;</a>
                    <?php else: ?>
                    <span title="No profile link" style="font-size:0.75rem;color:var(--color-muted);margin-left:0.5rem;">no link</span>
                    <?php endif; ?>
                </div>
                <a href="?edit_member=<?= (int) $m['id'] ?>" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Edit</a>
                <form method="POST" style="display:inline" data-confirm="Remove <?= e($m['name']) ?> from the support group?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_member">
                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <button type="submit" class="btn btn--danger" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Delete</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php // ── Helpful information links ─────────────────────────────── ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $editResource ? 'Edit Link' : 'Add Helpful Link' ?></h2>
                <?php if ($editResource): ?>
                <a href="edit-refugee-support.php" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">&larr; Cancel Edit</a>
                <?php endif; ?>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editResource ? 'edit_resource' : 'add_resource' ?>">
                <?php if ($editResource): ?><input type="hidden" name="id" value="<?= (int) $editResource['id'] ?>"><?php endif; ?>
                <div class="form-group">
                    <label class="form-label" for="resource_title">Title *</label>
                    <input class="form-input" type="text" id="resource_title" name="title" required maxlength="300"
                           placeholder="e.g. FAFSA"
                           value="<?= e($editResource['title'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:3fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label" for="resource_url">Web address *</label>
                        <input class="form-input" type="url" id="resource_url" name="url" required maxlength="500"
                               placeholder="https://..."
                               value="<?= e($editResource['url'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="resource_order">Order</label>
                        <input class="form-input" type="number" id="resource_order" name="display_order" min="0" max="9999"
                               value="<?= (int) ($editResource['display_order'] ?? count($resources)) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary"><?= $editResource ? 'Update Link' : 'Add Link' ?></button>
            </form>
        </div>

        <?php if (!empty($resources)): ?>
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title">Helpful Information (<?= count($resources) ?>)</h2>
            </div>
            <?php foreach ($resources as $r): ?>
            <div style="display:flex;align-items:center;gap:1rem;padding:0.75rem 0;border-bottom:1px solid var(--admin-border);">
                <span style="font-size:0.75rem;color:var(--color-muted);min-width:1.5rem;"><?= (int) $r['display_order'] ?></span>
                <div style="flex:1;min-width:0;">
                    <strong><?= e($r['title']) ?></strong><br>
                    <a href="<?= safeUrl($r['url']) ?>" target="_blank" rel="noopener"
                       style="font-size:0.75rem;color:var(--admin-accent);word-break:break-all;"><?= e($r['url']) ?></a>
                </div>
                <a href="?edit_resource=<?= (int) $r['id'] ?>" class="btn btn--outline" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Edit</a>
                <form method="POST" style="display:inline" data-confirm="Remove this link?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete_resource">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="btn btn--danger" style="padding:0.25rem 0.75rem;font-size:0.75rem;">Delete</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>

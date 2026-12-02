<?php
// app/views/files/index.php — Project Files library (drive-style: folders, type chips, file cards)
//
// Provided by FileController::index():
//   $stats, $files, $total, $page, $pages, $filters, $options, $canUpload, $isClient

$pageTitle = 'Project Files';
$userId    = Auth::id();
$role      = Auth::role();

$filterUrl = function (array $overrides = []) use ($filters): string {
    $params = array_merge($filters, ['page' => null], $overrides);
    if ($params['sort'] === 'newest') {
        unset($params['sort']);
    }
    if (($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, fn($v) => $v !== null && $v !== '' && $v !== 0);
    return 'files' . ($params ? '?' . http_build_query($params) : '');
};
$currentList = $filterUrl(['page' => $page]);

$hasFilters = $filters['search'] !== '' || $filters['project_id'] || $filters['category'] !== ''
    || $filters['type'] !== '' || $filters['visibility'] !== '' || $filters['uploaded_by'];
$date = fn(string $d): string => date('M j, Y', strtotime($d));

$typeChips = ['pdf' => 'PDFs', 'document' => 'Docs', 'spreadsheet' => 'Sheets',
              'presentation' => 'Slides', 'image' => 'Images', 'archive' => 'ZIPs'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/_head.php'; ?>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <section class="fl-hero">
                <div class="fl-hero-text">
                    <h1>Project Files</h1>
                    <p>Manage, organize, and share your project documents in one place.</p>
                </div>
                <?php if ($canUpload): ?>
                    <a href="<?= Auth::base('files/upload' . ($filters['project_id'] ? '?project_id=' . $filters['project_id'] : '')) ?>" class="btn-action-primary fl-hero-btn">
                        <i class="bi bi-cloud-arrow-up"></i> <span>Upload File</span>
                    </a>
                <?php endif; ?>

                <div class="fl-stats">
                    <div class="fl-stat">
                        <span class="fl-stat-icon fl-icon-total"><i class="bi bi-folder2-open"></i></span>
                        <span><span class="stat-label">Total Files</span><strong class="stat-value"><?= number_format($stats['total']) ?></strong></span>
                    </div>
                    <div class="fl-stat">
                        <span class="fl-stat-icon fl-icon-storage"><i class="bi bi-hdd"></i></span>
                        <span><span class="stat-label">Total Storage Used</span><strong class="stat-value"><?= ProjectFile::formatSize($stats['bytes']) ?></strong></span>
                    </div>
                    <a class="fl-stat" href="<?= Auth::base($filterUrl(['uploaded_by' => $userId])) ?>">
                        <span class="fl-stat-icon fl-icon-mine"><i class="bi bi-person-up"></i></span>
                        <span><span class="stat-label">Files Uploaded by Me</span><strong class="stat-value"><?= number_format($stats['mine']) ?></strong></span>
                    </a>
                    <a class="fl-stat" href="<?= Auth::base($filterUrl(['visibility' => 'shared'])) ?>">
                        <span class="fl-stat-icon fl-icon-shared"><i class="bi bi-people"></i></span>
                        <span><span class="stat-label">Shared Files</span><strong class="stat-value"><?= number_format($stats['shared']) ?></strong></span>
                    </a>
                </div>
            </section>

            <?php if ($options['projects']): ?>
                <section aria-label="Projects">
                    <h2 class="fl-section-title">Projects</h2>
                    <div class="fl-folders">
                        <a href="<?= Auth::base($filterUrl(['project_id' => 0])) ?>" class="fl-folder <?= $filters['project_id'] ? '' : 'active' ?>">
                            <i class="bi bi-grid-fill" aria-hidden="true"></i>
                            <span><strong>All projects</strong><span class="inv-muted"><?= number_format($stats['total']) ?> files</span></span>
                        </a>
                        <?php foreach ($options['projects'] as $p): ?>
                            <?php $active = $filters['project_id'] === (int)$p['id']; ?>
                            <a href="<?= Auth::base($filterUrl(['project_id' => (int)$p['id']])) ?>" class="fl-folder <?= $active ? 'active' : '' ?>"
                               <?= $active ? 'aria-current="true"' : '' ?>>
                                <i class="bi <?= $active ? 'bi-folder2-open' : 'bi-folder-fill' ?>" aria-hidden="true"></i>
                                <span>
                                    <strong title="<?= htmlspecialchars($p['title']) ?>"><?= htmlspecialchars($p['title']) ?></strong>
                                    <span class="inv-muted"><?= (int)$p['files'] ?> file<?= (int)$p['files'] === 1 ? '' : 's' ?> · <?= ProjectFile::formatSize((int)$p['bytes']) ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <div class="inv-toolbar fl-toolbar">
                <nav class="fl-chips" aria-label="Filter by file type">
                    <a href="<?= Auth::base($filterUrl(['type' => ''])) ?>" class="fl-chip-link <?= $filters['type'] === '' ? 'active' : '' ?>">All</a>
                    <?php foreach ($typeChips as $key => $label): ?>
                        <a href="<?= Auth::base($filterUrl(['type' => $key])) ?>" class="fl-chip-link fl-t-<?= $key ?> <?= $filters['type'] === $key ? 'active' : '' ?>">
                            <i class="bi <?= ProjectFile::TYPES[$key][2] ?>" aria-hidden="true"></i> <?= $label ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form method="GET" action="<?= Auth::base('files') ?>" class="fl-filter-form">
                    <?php if ($filters['project_id']): ?><input type="hidden" name="project_id" value="<?= (int)$filters['project_id'] ?>"><?php endif; ?>
                    <?php if ($filters['type'] !== ''): ?><input type="hidden" name="type" value="<?= htmlspecialchars($filters['type']) ?>"><?php endif; ?>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" aria-label="Search files" maxlength="100"
                               placeholder="Search filename, project or description..." value="<?= htmlspecialchars($filters['search']) ?>">
                    </div>
                    <select name="category" class="form-select" aria-label="Filter by category" data-autosubmit>
                        <option value="">All categories</option>
                        <?php foreach (ProjectFile::CATEGORIES as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="visibility" class="form-select" aria-label="Filter by visibility" data-autosubmit>
                        <option value="">Any visibility</option>
                        <?php foreach (ProjectFile::VISIBILITY as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['visibility'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="uploaded_by" class="form-select" aria-label="Filter by uploader" data-autosubmit>
                        <option value="">Anyone</option>
                        <?php foreach ($options['uploaders'] as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= $filters['uploaded_by'] === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= (int)$u['id'] === $userId ? 'Me' : htmlspecialchars($u['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="sort" class="form-select" aria-label="Sort" data-autosubmit>
                        <?php foreach (ProjectFile::SORTS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="fl-icon-btn" title="Search" aria-label="Search"><i class="bi bi-search"></i></button>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('files') ?>" class="fl-icon-btn" title="Reset filters" aria-label="Reset filters"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
            </div>

            <h2 class="fl-section-title">
                Files <span class="inv-muted"><?= number_format($total) ?></span>
            </h2>

            <?php if (!$files): ?>
                <div class="inv-empty">
                    <div class="inv-empty-icon"><i class="bi bi-folder2"></i></div>
                    <h3><?= $hasFilters ? 'No matching files' : 'No files yet' ?></h3>
                    <p>
                        <?php if ($hasFilters): ?>
                            No files match your search or filters.
                        <?php elseif ($canUpload): ?>
                            Upload requirements, designs and deliverables so everyone works from the same documents.
                        <?php else: ?>
                            Files will appear here once they are shared with you.
                        <?php endif; ?>
                    </p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('files') ?>" class="btn-secondary">Clear Filters</a>
                    <?php elseif ($canUpload): ?>
                        <a href="<?= Auth::base('files/upload') ?>" class="btn-action-primary"><i class="bi bi-cloud-arrow-up"></i> <span>Upload File</span></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="fl-grid">
                    <?php foreach ($files as $f): ?>
                        <?php
                            $id        = (int)$f['id'];
                            $viewUrl   = Auth::base('files/view?id=' . $id);
                            [$typeLabel, $icon, $typeKey] = ProjectFile::typeInfo($f['stored_filename']);
                            $canShare  = ProjectFile::canShare($f, $userId, $role);
                            $canDelete = ProjectFile::canDelete($f, $userId, $role);
                            $shared    = $f['visibility'] === 'shared';
                            $ext       = strtoupper(pathinfo($f['stored_filename'], PATHINFO_EXTENSION));
                        ?>
                        <article class="fl-card fl-t-<?= $typeKey ?>">
                            <a href="<?= $viewUrl ?>" class="fl-card-thumb" tabindex="-1" aria-hidden="true">
                                <?php if (ProjectFile::previewKind($f['file_type']) === 'image'): ?>
                                    <img src="<?= Auth::base('files/preview?id=' . $id) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <i class="bi <?= $icon ?>"></i>
                                <?php endif; ?>
                                <span class="fl-ext"><?= htmlspecialchars($ext) ?></span>
                                <span class="fl-vis fl-vis-<?= $shared ? 'shared' : 'private' ?>">
                                    <i class="bi <?= $shared ? 'bi-people' : 'bi-lock' ?>"></i>
                                    <?= ProjectFile::VISIBILITY[$f['visibility']] ?? 'Private' ?>
                                </span>
                            </a>
                            <div class="fl-card-body">
                                <a href="<?= $viewUrl ?>" class="fl-card-name" title="<?= htmlspecialchars($f['original_filename']) ?>">
                                    <strong><?= htmlspecialchars($f['original_filename']) ?></strong>
                                </a>
                                <span class="inv-muted fl-card-project"><i class="bi bi-folder"></i> <?= htmlspecialchars($f['project_title']) ?></span>
                                <div class="fl-card-meta">
                                    <span class="fl-chip"><?= ProjectFile::CATEGORIES[$f['category']] ?? 'Other' ?></span>
                                    <span><?= ProjectFile::formatSize((int)$f['file_size']) ?></span>
                                </div>
                                <span class="inv-muted">
                                    <?= (int)$f['uploaded_by'] === $userId ? 'Me' : htmlspecialchars($f['uploader_name']) ?> · <?= $date($f['created_at']) ?>
                                </span>
                            </div>
                            <div class="fl-actions">
                                <a href="<?= $viewUrl ?>" class="fl-icon-btn" title="Preview &amp; details" aria-label="Preview <?= htmlspecialchars($f['original_filename']) ?>"><i class="bi bi-eye"></i></a>
                                <a href="<?= Auth::base('files/download?id=' . $id) ?>" class="fl-icon-btn" title="Download" aria-label="Download <?= htmlspecialchars($f['original_filename']) ?>"><i class="bi bi-download"></i></a>
                                <?php if ($canShare): ?>
                                    <?php $sharing = !$shared; ?>
                                    <form method="POST" action="<?= Auth::base('files/visibility') ?>" data-async
                                          data-confirm="<?= $sharing ? 'Share this file with the project client?' : 'Make this file private? The client will lose access immediately.' ?>"
                                          data-confirm-label="<?= $sharing ? 'Share' : 'Make Private' ?>">
                                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="visibility" value="<?= $sharing ? 'shared' : 'private' ?>">
                                        <input type="hidden" name="return" value="<?= htmlspecialchars($currentList) ?>">
                                        <button type="submit" class="fl-icon-btn" title="<?= $sharing ? 'Share with client' : 'Make private' ?>">
                                            <i class="bi <?= $sharing ? 'bi-share' : 'bi-lock' ?>"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= Auth::base('files/delete') ?>" data-async
                                          data-confirm="Delete “<?= htmlspecialchars($f['original_filename']) ?>”? This cannot be undone."
                                          data-confirm-label="Delete" data-confirm-tone="danger">
                                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                        <input type="hidden" name="id" value="<?= $id ?>">
                                        <input type="hidden" name="return" value="<?= htmlspecialchars($currentList) ?>">
                                        <button type="submit" class="fl-icon-btn fl-icon-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <nav class="inv-pagination" aria-label="Pagination">
                    <span class="inv-muted">
                        Showing <?= ($page - 1) * ProjectFile::PER_PAGE + 1 ?>–<?= min($page * ProjectFile::PER_PAGE, $total) ?> of <?= $total ?>
                    </span>
                    <?php if ($pages > 1): ?>
                        <div class="inv-pages">
                            <?php if ($page > 1): ?>
                                <a href="<?= Auth::base($filterUrl(['page' => $page - 1])) ?>" class="btn-secondary" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="<?= Auth::base($filterUrl(['page' => $i])) ?>" class="inv-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $pages): ?>
                                <a href="<?= Auth::base($filterUrl(['page' => $page + 1])) ?>" class="btn-secondary" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>

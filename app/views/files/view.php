<?php
// app/views/files/view.php — file preview, details, management and activity
//
// Provided by FileController::view(): $file, $canManage, $canShare, $canDelete, $activity

$pageTitle = $file['original_filename'];
$fileId    = (int)$file['id'];
$preview   = ProjectFile::previewKind($file['file_type']);
$previewUrl = Auth::base('files/preview?id=' . $fileId);
[$typeLabel, $icon] = ProjectFile::typeInfo($file['stored_filename']);
$extension = strtolower(pathinfo($file['original_filename'], PATHINFO_EXTENSION));
$baseName  = $extension !== '' ? mb_substr($file['original_filename'], 0, -(mb_strlen($extension) + 1)) : $file['original_filename'];
$shared    = $file['visibility'] === 'shared';
$when      = fn(string $d): string => date('M j, Y · g:i A', strtotime($d));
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

            <div class="module-header">
                <div class="module-title-group">
                    <a href="<?= Auth::base('files?project_id=' . (int)$file['project_id']) ?>" class="btn-secondary inv-back">
                        <i class="bi bi-arrow-left"></i> Back to Files
                    </a>
                    <h1 class="fl-title"><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= htmlspecialchars($file['original_filename']) ?></h1>
                    <p><?= htmlspecialchars($file['project_title']) ?> · <?= htmlspecialchars($typeLabel) ?> · <?= ProjectFile::formatSize((int)$file['file_size']) ?></p>
                </div>
                <div class="module-actions">
                    <a href="<?= Auth::base('files/download?id=' . $fileId) ?>" class="btn-action-primary">
                        <i class="bi bi-download"></i> <span>Download</span>
                    </a>
                </div>
            </div>

            <div class="inv-detail-grid">
                <section class="form-card fl-preview" aria-label="Preview">
                    <?php if ($preview === 'image'): ?>
                        <img src="<?= $previewUrl ?>" alt="Preview of <?= htmlspecialchars($file['original_filename']) ?>">
                    <?php elseif ($preview === 'pdf'): ?>
                        <iframe src="<?= $previewUrl ?>" title="PDF preview of <?= htmlspecialchars($file['original_filename']) ?>"></iframe>
                        <p class="inv-muted fl-preview-note">PDF not showing? <a href="<?= $previewUrl ?>" target="_blank" rel="noopener">Open it in a new tab</a>.</p>
                    <?php else: ?>
                        <div class="inv-empty fl-no-preview">
                            <div class="inv-empty-icon"><i class="bi <?= $icon ?>"></i></div>
                            <h3>No preview for <?= htmlspecialchars(strtoupper($extension ?: $typeLabel)) ?> files</h3>
                            <p>Download the file to open it in its own application.</p>
                            <a href="<?= Auth::base('files/download?id=' . $fileId) ?>" class="btn-action-primary"><i class="bi bi-download"></i> <span>Download</span></a>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="inv-side">
                    <div class="form-card">
                        <div class="form-card-header"><h2>Details</h2></div>
                        <dl class="fl-details form-card-body">
                            <dt>Project</dt><dd><?= htmlspecialchars($file['project_title']) ?></dd>
                            <dt>Category</dt><dd><span class="fl-chip"><?= ProjectFile::CATEGORIES[$file['category']] ?? 'Other' ?></span></dd>
                            <dt>Visibility</dt>
                            <dd>
                                <span class="fl-vis fl-vis-<?= $shared ? 'shared' : 'private' ?>">
                                    <i class="bi <?= $shared ? 'bi-people' : 'bi-lock' ?>"></i>
                                    <?= $shared ? 'Shared with ' . htmlspecialchars($file['client_name']) : 'Private' ?>
                                </span>
                            </dd>
                            <dt>Uploaded by</dt><dd><?= htmlspecialchars($file['uploader_name']) ?></dd>
                            <dt>Uploaded</dt><dd><?= $when($file['created_at']) ?></dd>
                            <dt>Type</dt><dd><?= htmlspecialchars($typeLabel) ?> · <?= ProjectFile::formatSize((int)$file['file_size']) ?></dd>
                            <?php if (!empty($file['description'])): ?>
                                <dt>Description</dt><dd class="inv-pre"><?= htmlspecialchars($file['description']) ?></dd>
                            <?php endif; ?>
                        </dl>
                    </div>

                    <?php if ($canShare): ?>
                        <div class="form-card">
                            <div class="form-card-header"><h2>Sharing</h2></div>
                            <form method="POST" action="<?= Auth::base('files/visibility') ?>" class="form-card-body" data-async
                                  data-confirm="<?= $shared ? 'Make this file private? ' . htmlspecialchars($file['client_name']) . ' will lose access immediately.' : 'Share this file with ' . htmlspecialchars($file['client_name']) . '?' ?>"
                                  data-confirm-label="<?= $shared ? 'Make Private' : 'Share' ?>">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $fileId ?>">
                                <input type="hidden" name="visibility" value="<?= $shared ? 'private' : 'shared' ?>">
                                <p class="inv-muted">
                                    <?= $shared
                                        ? 'The client can currently view and download this file.'
                                        : 'Only you can see this file. Share it to let the client view and download it.' ?>
                                </p>
                                <button type="submit" class="<?= $shared ? 'btn-secondary' : 'btn-action-primary' ?> inv-full-btn">
                                    <i class="bi <?= $shared ? 'bi-lock' : 'bi-share' ?>"></i>
                                    <span><?= $shared ? 'Make Private' : 'Share with Client' ?></span>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if ($canManage): ?>
                        <div class="form-card">
                            <div class="form-card-header"><h2>Edit File</h2></div>
                            <form method="POST" action="<?= Auth::base('files/update') ?>" class="form-card-body" data-async>
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $fileId ?>">
                                <div class="form-group">
                                    <label class="form-label" for="flName">Name</label>
                                    <div class="fl-name-input">
                                        <input type="text" id="flName" name="name" required maxlength="150" class="form-input"
                                               value="<?= htmlspecialchars($baseName) ?>">
                                        <?php if ($extension !== ''): ?><span>.<?= htmlspecialchars($extension) ?></span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="flCategory">Category</label>
                                    <select id="flCategory" name="category" class="form-select">
                                        <?php foreach (ProjectFile::CATEGORIES as $key => $label): ?>
                                            <option value="<?= $key ?>" <?= $file['category'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="flDescription">Description</label>
                                    <textarea id="flDescription" name="description" rows="3" maxlength="500" class="form-input"><?= htmlspecialchars((string)$file['description']) ?></textarea>
                                </div>
                                <button type="submit" class="btn-action-primary inv-full-btn"><i class="bi bi-check-lg"></i> <span>Save Changes</span></button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if ($canDelete): ?>
                        <form method="POST" action="<?= Auth::base('files/delete') ?>" data-async
                              data-confirm="Delete “<?= htmlspecialchars($file['original_filename']) ?>”? The file is removed permanently."
                              data-confirm-label="Delete" data-confirm-tone="danger">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="id" value="<?= $fileId ?>">
                            <input type="hidden" name="return" value="files?project_id=<?= (int)$file['project_id'] ?>">
                            <button type="submit" class="btn-secondary btn-danger-soft inv-full-btn"><i class="bi bi-trash"></i> <span>Delete File</span></button>
                        </form>
                    <?php endif; ?>

                    <?php if ($activity): ?>
                        <div class="form-card">
                            <div class="form-card-header"><h2>Activity</h2></div>
                            <ul class="fl-activity form-card-body">
                                <?php foreach ($activity as $a): ?>
                                    <?php [$label, $aIcon] = ProjectFile::ACTIONS[$a['action']] ?? [$a['action'], 'bi-dot']; ?>
                                    <li>
                                        <i class="bi <?= $aIcon ?>" aria-hidden="true"></i>
                                        <span>
                                            <strong><?= htmlspecialchars($label) ?></strong>
                                            by <?= htmlspecialchars($a['user_name'] ?? 'a removed user') ?>
                                            <span class="inv-muted"><?= $when($a['created_at']) ?></span>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>
        </main>
    </div>
</div>

</body>
</html>

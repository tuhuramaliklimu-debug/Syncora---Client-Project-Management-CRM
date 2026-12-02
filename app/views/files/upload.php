<?php
// app/views/files/upload.php — upload one or more files to a project
//
// Provided by FileController::create()/store(): $projects, $old, $errors, $isClient

$pageTitle = 'Upload Files';
$maxBytes  = ProjectFile::maxBytes();
$maxLabel  = ProjectFile::formatSize($maxBytes);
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
            <div class="module-header">
                <div class="module-title-group">
                    <a href="<?= Auth::base('files') ?>" class="btn-secondary inv-back"><i class="bi bi-arrow-left"></i> Back to Files</a>
                    <h1>Upload Files</h1>
                    <p>Add documents to a project. Files are stored privately and only reach people on that project.</p>
                </div>
            </div>

            <div class="form-card fl-upload-card">
                <div class="form-card-header">
                    <h2><i class="bi bi-cloud-arrow-up" style="color:var(--color-primary); margin-right:6px;"></i> File Details</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('files/upload') ?>" enctype="multipart/form-data"
                      class="form-card-body" data-upload data-max-bytes="<?= $maxBytes ?>" data-max-files="<?= ProjectFile::MAX_FILES ?>"
                      data-allowed="<?= htmlspecialchars(implode(',', array_keys(FileUpload::ALLOWED))) ?>">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

                    <div class="form-error-box" role="alert" <?= $errors ? '' : 'hidden' ?>>
                        <?= htmlspecialchars(implode(' ', $errors)) ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="flProject">Project <span class="required-star">*</span></label>
                        <select id="flProject" name="project_id" required class="form-select">
                            <option value="">Select a project...</option>
                            <?php foreach ($projects as $pr): ?>
                                <option value="<?= (int)$pr['id'] ?>" <?= (string)$old['project_id'] === (string)$pr['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pr['title']) ?><?= $isClient ? '' : ' — ' . htmlspecialchars($pr['client_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="flFiles">Files <span class="required-star">*</span></label>
                        <label class="fl-drop" for="flFiles">
                            <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                            <strong>Choose files</strong>
                            <span class="inv-muted">or drag them here — up to <?= ProjectFile::MAX_FILES ?> files, <?= $maxLabel ?> each</span>
                        </label>
                        <input type="file" id="flFiles" name="files[]" multiple required class="fl-file-input"
                               accept="<?= FileUpload::acceptAttribute() ?>">
                        <ul class="fl-selected" aria-live="polite"></ul>
                        <span class="inv-muted">
                            Allowed: PDF, Word, Excel, PowerPoint, images (PNG, JPG, WEBP, GIF), TXT, CSV and ZIP.
                        </span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="flCategory">Category <span class="required-star">*</span></label>
                        <select id="flCategory" name="category" required class="form-select">
                            <?php foreach (ProjectFile::CATEGORIES as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $old['category'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="flDescription">Description <span class="inv-optional">(optional)</span></label>
                        <textarea id="flDescription" name="description" rows="3" maxlength="500" class="form-input"
                                  placeholder="What is this file for?"><?= htmlspecialchars($old['description']) ?></textarea>
                    </div>

                    <?php if ($isClient): ?>
                        <p class="inv-muted"><i class="bi bi-people"></i> Files you upload are visible to you and your project freelancer.</p>
                        <input type="hidden" name="visibility" value="shared">
                    <?php else: ?>
                        <fieldset class="form-group fl-visibility">
                            <legend class="form-label">Visibility</legend>
                            <label class="fl-radio">
                                <input type="radio" name="visibility" value="private" <?= $old['visibility'] !== 'shared' ? 'checked' : '' ?>>
                                <span><strong><i class="bi bi-lock"></i> Private</strong> Hidden from the client.</span>
                            </label>
                            <label class="fl-radio">
                                <input type="radio" name="visibility" value="shared" <?= $old['visibility'] === 'shared' ? 'checked' : '' ?>>
                                <span><strong><i class="bi bi-people"></i> Shared with project client</strong> The client can view and download it.</span>
                            </label>
                        </fieldset>
                    <?php endif; ?>

                    <div class="fl-progress" hidden>
                        <div class="fl-progress-bar"><span style="width:0%"></span></div>
                        <span class="fl-progress-label inv-muted">Uploading… 0%</span>
                    </div>

                    <div class="form-footer">
                        <a href="<?= Auth::base('files') ?>" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-action-primary">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span>Upload</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

</body>
</html>

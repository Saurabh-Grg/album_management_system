<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
requireRole('admin');

$id = $_GET['id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Genre', 'The genre ID in the address is not valid.', 'genres/index.php', 'Back to Genres');
}

try {
    $statement = getPDO()->prepare(
        'SELECT GenreId, Name FROM genres WHERE GenreId = :id'
    );
    $statement->execute(['id' => (int) $id]);
    $genre = $statement->fetch();
} catch (PDOException $e) {
    error_log('Genre edit lookup failed: ' . $e->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve genre information.', 'genres/index.php', 'Back to Genres');
}

if (!$genre) {
    render_error_page(404, 'Genre Not Found', 'The requested genre could not be found.', 'genres/index.php', 'Back to Genres');
}

$old = flash_old();
$name = array_key_exists('name', $old) && is_scalar($old['name'])
    ? (string) $old['name']
    : (string) $genre['Name'];
$pageTitle = 'Edit Genre';
$breadcrumbs = [
    ['label' => 'Genres', 'url' => 'genres/index.php'],
    ['label' => $genre['Name'], 'url' => 'genres/view.php?id=' . (int) $genre['GenreId']],
    ['label' => 'Edit']
];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Edit Genre</h1>
            <p class="page-description">Update the name used to classify tracks.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('genres/view.php?id=' . (int) $genre['GenreId'])) ?>" class="btn btn-outline">&larr; View Genre</a>
        </div>
    </div>

    <form action="<?= e(url('genres/update.php')) ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="genre_id" value="<?= (int) $genre['GenreId'] ?>">
        <section class="card form-card">
            <div class="card-header">
                <div><h2>Genre details</h2><p>Genre #<?= (int) $genre['GenreId'] ?></p></div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Genre Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="18"
                           required autofocus value="<?= e($name) ?>">
                </div>
            </div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('genres/view.php?id=' . (int) $genre['GenreId'])) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>

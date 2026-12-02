<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/errors.php';
requirePermission('genres.view');

$id = $_GET['id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Genre', 'The genre ID in the address is not valid.', 'genres/index.php', 'Back to Genres');
}

try {
    $statement = getPDO()->prepare(
        'SELECT g.GenreId, g.Name, COUNT(t.TrackId) AS TotalTracks
         FROM genres g
         LEFT JOIN tracks t ON t.GenreId = g.GenreId
         WHERE g.GenreId = :id
         GROUP BY g.GenreId, g.Name'
    );
    $statement->execute(['id' => (int) $id]);
    $genre = $statement->fetch();
} catch (PDOException $e) {
    error_log('Genre detail lookup failed: ' . $e->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve genre information.', 'genres/index.php', 'Back to Genres');
}

if (!$genre) {
    render_error_page(404, 'Genre Not Found', 'The requested genre could not be found.', 'genres/index.php', 'Back to Genres');
}

$pageTitle = $genre['Name'];
$breadcrumbs = [
    ['label' => 'Genres', 'url' => 'genres/index.php'],
    ['label' => $genre['Name']]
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
            <h1><?= e($genre['Name']) ?></h1>
            <p class="page-description">Genre record #<?= (int) $genre['GenreId'] ?></p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('genres/index.php')) ?>" class="btn btn-outline">Back to Genres</a>
            <?php if (userCan('genres.update')): ?>
                <a href="<?= e(url('genres/edit.php?id=' . (int) $genre['GenreId'])) ?>" class="btn">Edit Genre</a>
            <?php endif; ?>
        </div>
    </div>

    <section class="card">
        <div class="card-header"><div><h2>Genre details</h2><p>Usage and catalogue information</p></div></div>
        <div class="card-body">
            <p><strong>Genre ID:</strong> <?= (int) $genre['GenreId'] ?></p>
            <p><strong>Name:</strong> <?= e($genre['Name']) ?></p>
            <p><strong>Tracks using this genre:</strong> <?= number_format((int) $genre['TotalTracks']) ?></p>
        </div>
    </section>

    <?php if (userCan('genres.delete')): ?>
        <section class="card form-card">
            <div class="card-header"><div><h2>Delete genre</h2><p>A genre in use by tracks cannot be deleted.</p></div></div>
            <div class="card-body">
                <form action="<?= e(url('genres/delete.php')) ?>" method="POST"
                      data-confirm
                      data-confirm-entity="genre"
                      data-confirm-name="<?= e($genre['Name']) ?>"
                      data-confirm-message="A genre can only be deleted when no tracks use it.">
                    <?= csrfField() ?>
                    <input type="hidden" name="genre_id" value="<?= (int) $genre['GenreId'] ?>">
                    <button type="submit" class="btn btn-danger">Delete Genre</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>

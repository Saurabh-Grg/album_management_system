<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.update');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

// Get and validate artist ID.
$artistId = $_GET['id'] ?? null;

if (!isPositiveInteger($artistId)) {
    http_response_code(400);
    exit('Invalid artist ID.');
}

try {
    // Retrieve the artist.
    $query = $pdo->prepare("
        SELECT ArtistId, Name
        FROM artists
        WHERE ArtistId = :artist_id
    ");

    $query->execute([
        'artist_id' => $artistId
    ]);

    $artist = $query->fetch();

    if (!$artist) {
        http_response_code(404);
        exit('The requested artist could not be found.');
    }

} catch (PDOException $e) {
    error_log('Artist edit page error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to retrieve artist information at this time.');
}

$old = flash_old();
$name = is_scalar($old['name'] ?? null) ? (string) $old['name'] : (string) $artist['Name'];

$pageTitle = 'Edit Artist';

$breadcrumbs = [
    ['label' => 'Artists', 'url' => 'artists/index.php'],
    ['label' => $artist['Name'], 'url' => 'artists/view.php?id=' . (int) $artist['ArtistId']],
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
            <h1>Edit Artist</h1>
            <p class="page-description">
                Update the artist name shown in the catalogue.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>"
               class="btn btn-outline">
                &larr; View Artist
            </a>
        </div>
    </div>

    <form action="<?= e(url('artists/update.php')) ?>" method="POST">

        <?= csrfField() ?>

        <input
            type="hidden"
            name="artist_id"
            value="<?= e($artist['ArtistId']) ?>"
        >

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Artist Information</h2>
                    <p>Artist #<?= (int) $artist['ArtistId'] ?></p>
                </div>
            </div>

            <div class="card-body">

                <div class="form-group">
                    <label for="name">
                        Artist Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="<?= e($name) ?>"
                        maxlength="85"
                        required
                        aria-describedby="character-count character-warning"
                    >

                    <p class="text-muted" id="character-count">
                        0 / 85 characters
                    </p>

                    <p
                        id="character-warning"
                        class="alert alert-warning"
                        style="display: none;"
                        role="alert"
                    >
                        Maximum 85 characters allowed. You cannot enter more characters.
                    </p>
                </div>

            </div>

        </section>

        <div class="form-actions">
            <a
                href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>"
                class="btn btn-outline"
            >
                Cancel
            </a>

            <button type="submit" class="btn btn-success">
                Update Artist
            </button>
        </div>

    </form>

    <script src="<?= e(url('assets/js/artist.js')) ?>"></script>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>

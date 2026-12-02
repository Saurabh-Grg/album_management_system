<?php
/**
 * Shared application footer.
 */
?>

<footer class="site-footer">

    <div class="footer-inner">

        <span>
            &copy; <?= date('Y') ?>
            <?= e(APP_NAME) ?>. All rights reserved.
        </span>

        <span class="footer-version">
            v<?= e(APP_VERSION) ?>
        </span>

    </div>

</footer>

</div><!-- End main-wrapper -->

</div><!-- End app-layout -->

<?php require __DIR__ . '/../components/confirmation-modal.php'; ?>

<script src="<?= e(url('assets/js/main.js')) ?>"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script>

</body>
</html>

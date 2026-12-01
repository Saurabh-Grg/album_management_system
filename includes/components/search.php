<?php

/**
 * Render a reusable catalogue search field.
 */
function render_search_field(
    string $name,
    string $placeholder,
    string $value,
    string $label = 'Search'
): void {
    ?>
    <div class="form-group filter-search">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input
            type="search"
            id="<?= e($name) ?>"
            name="<?= e($name) ?>"
            class="form-control"
            placeholder="<?= e($placeholder) ?>"
            value="<?= e($value) ?>"
        >
    </div>
    <?php
}
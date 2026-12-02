<dialog
    id="delete-confirm-dialog"
    class="delete-confirm-dialog"
    aria-labelledby="delete-confirm-title"
    aria-describedby="delete-confirm-description delete-confirm-details"
>
    <div class="delete-confirm-content">
        <div class="delete-confirm-heading">
            <span class="delete-confirm-icon" aria-hidden="true">
                <?= ui_icon('trash', 20) ?>
            </span>
            <div>
                <h2 id="delete-confirm-title">Confirm deletion</h2>
                <p id="delete-confirm-description">
                    You are about to delete <strong id="delete-confirm-record"></strong>.
                </p>
            </div>
        </div>

        <p id="delete-confirm-details" class="delete-confirm-details"></p>

        <div class="delete-confirm-actions">
            <button type="button" class="btn btn-outline" id="delete-confirm-cancel">
                Cancel
            </button>
            <button type="button" class="btn btn-danger" id="delete-confirm-accept">
                Delete
            </button>
        </div>
    </div>
</dialog>
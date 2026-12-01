
document.addEventListener('DOMContentLoaded', function () {

    const nameInput = document.getElementById('name');
    const characterCount = document.getElementById('character-count');
    const characterWarning = document.getElementById('character-warning');

    // Stop if this page does not contain the artist name input.
    if (!nameInput || !characterCount || !characterWarning) {
        return;
    }

    const MAX_LENGTH = 85;

    function updateCharacterCount() {
        const currentLength = Array.from(nameInput.value).length;

        characterCount.textContent =
            `${currentLength} / ${MAX_LENGTH} characters`;
    }

    nameInput.addEventListener('beforeinput', function (event) {

        if (
            event.inputType.startsWith('insert') &&
            event.data !== null
        ) {
            const currentLength = Array.from(nameInput.value).length;

            const selectionLength = Array.from(
                nameInput.value.slice(
                    nameInput.selectionStart,
                    nameInput.selectionEnd
                )
            ).length;

            const insertedLength = Array.from(event.data).length;

            if (
                currentLength - selectionLength + insertedLength >
                MAX_LENGTH
            ) {
                event.preventDefault();

                characterWarning.style.display = 'block';
            }
        }
    });

    nameInput.addEventListener('input', function () {
        characterWarning.style.display = 'none';
        updateCharacterCount();
    });

    // Display the initial character count.
    updateCharacterCount();

});

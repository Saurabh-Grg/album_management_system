
document.addEventListener('DOMContentLoaded', function () {
    const exportLinks = document.querySelectorAll('[data-export-link]');
    const downloadFrame = document.getElementById('report-download-frame');
    const successDialog = document.getElementById('download-success-dialog');
    const closeButton = document.getElementById('close-download-dialog');

    if (!exportLinks.length || !downloadFrame || !successDialog) {
        return;
    }

    let downloadCheck = null;
    let downloadTimeout = null;

    function getCookie(name) {
        const cookies = document.cookie.split(';');

        for (const cookie of cookies) {
            const trimmedCookie = cookie.trim();

            if (trimmedCookie.startsWith(name + '=')) {
                return decodeURIComponent(
                    trimmedCookie.substring(name.length + 1)
                );
            }
        }

        return null;
    }

    function clearDownloadCookie() {
        document.cookie =
            'chinook_report_download=; Max-Age=0; path=/; SameSite=Lax';
    }

    function showSuccessDialog() {
        if (downloadCheck) {
            clearInterval(downloadCheck);
            downloadCheck = null;
        }

        if (downloadTimeout) {
            clearTimeout(downloadTimeout);
            downloadTimeout = null;
        }

        clearDownloadCookie();

        if (typeof successDialog.showModal === 'function') {
            successDialog.showModal();
        } else {
            alert('Report downloaded successfully.');
        }
    }

    exportLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            if (downloadCheck) {
                clearInterval(downloadCheck);
            }

            if (downloadTimeout) {
                clearTimeout(downloadTimeout);
            }

            clearDownloadCookie();

            const token = Array.from(
                crypto.getRandomValues(new Uint8Array(16))
            ).map(function (byte) {
                return byte.toString(16).padStart(2, '0');
            }).join('');

            const downloadUrl = new URL(link.href, window.location.href);
            downloadUrl.searchParams.set('download_token', token);

            // Start the download in the hidden iframe.
            downloadFrame.src = downloadUrl.toString();

            // Check whether the export response has set our cookie.
            downloadCheck = setInterval(function () {
                if (getCookie('chinook_report_download') === token) {
                    showSuccessDialog();
                }
            }, 200);

            // Stop checking if the server does not respond.
            downloadTimeout = setTimeout(function () {
                if (downloadCheck) {
                    clearInterval(downloadCheck);
                    downloadCheck = null;
                }

                clearDownloadCookie();
                alert(
                    'The download could not be confirmed. ' +
                    'Please check your browser downloads.'
                );
            }, 30000);
        });
    });

    if (closeButton) {
        closeButton.addEventListener('click', function () {
            successDialog.close();
        });
    }
});

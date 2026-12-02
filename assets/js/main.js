
// document.addEventListener('DOMContentLoaded', function () {

//     const sidebar = document.getElementById('app-sidebar');
//     const toggleButton = document.getElementById('sidebar-toggle');
//     const overlay = document.getElementById('sidebar-overlay');

//     if (!sidebar || !toggleButton || !overlay) {
//         return;
//     }

//     function openSidebar() {
//         sidebar.classList.add('is-open');
//         overlay.classList.add('active');
//         toggleButton.setAttribute('aria-expanded', 'true');
//         document.body.style.overflow = 'hidden';
//     }

//     function closeSidebar() {
//         sidebar.classList.remove('is-open');
//         overlay.classList.remove('active');
//         toggleButton.setAttribute('aria-expanded', 'false');
//         document.body.style.overflow = '';
//     }

//     function toggleSidebar() {
//         if (sidebar.classList.contains('is-open')) {
//             closeSidebar();
//         } else {
//             openSidebar();
//         }
//     }

//     toggleButton.addEventListener('click', toggleSidebar);

//     overlay.addEventListener('click', closeSidebar);

//     // Close the sidebar after selecting a navigation link on mobile.
//     sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {
//         link.addEventListener('click', function () {
//             if (window.innerWidth <= 768) {
//                 closeSidebar();
//             }
//         });
//     });

//     // Close the sidebar when the Escape key is pressed.
//     document.addEventListener('keydown', function (event) {
//         if (event.key === 'Escape') {
//             closeSidebar();
//         }
//     });

//     // Reset the sidebar when returning to desktop screen size.
//     window.addEventListener('resize', function () {
//         if (window.innerWidth > 768) {
//             closeSidebar();
//         }
//     });

// });

/**
 * assets/js/main.js
 * Plain JavaScript for the Chinook Management System.
 * If you already have a main.js, merge these blocks into it.
 */
(function () {
    'use strict';

    // ---------- Mobile sidebar ----------
    var sidebar = document.getElementById('app-sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    var toggle  = document.getElementById('sidebar-toggle');

    function setSidebar(open) {
        if (!sidebar) { return; }
        sidebar.classList.toggle('is-open', open);
        if (overlay) { overlay.classList.toggle('active', open); }
        if (toggle)  { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('is-open'));
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () { setSidebar(false); });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { setSidebar(false); }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) { setSidebar(false); }
    });

    if (sidebar) {
        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a') && window.innerWidth <= 768) { setSidebar(false); }
        });
    }

    // ---------- Logout confirmation ----------
    var logoutForm = document.getElementById('logout-form');
    var logoutDialog = document.getElementById('logout-confirm-dialog');
    var logoutCancel = document.getElementById('logout-cancel');
    var logoutConfirm = document.getElementById('logout-confirm');
    var logoutConfirmed = false;

    if (logoutForm) {
        logoutForm.addEventListener('submit', function (event) {
            if (logoutConfirmed) {
                logoutConfirmed = false;
                return;
            }

            event.preventDefault();
            if (logoutDialog && typeof logoutDialog.showModal === 'function') {
                logoutDialog.showModal();
            } else {
                logoutForm.submit();
            }
        });
    }

    if (logoutCancel && logoutDialog) {
        logoutCancel.addEventListener('click', function () {
            logoutDialog.close();
        });
    }

    if (logoutConfirm && logoutForm && logoutDialog) {
        logoutConfirm.addEventListener('click', function () {
            logoutConfirmed = true;
            logoutDialog.close();

            if (typeof logoutForm.requestSubmit === 'function') {
                logoutForm.requestSubmit();
            } else {
                logoutForm.submit();
            }
        });
    }

    if (logoutDialog && logoutForm) {
        logoutDialog.addEventListener('click', function (event) {
            if (event.target === logoutDialog) {
                logoutDialog.close();
            }
        });

        logoutDialog.addEventListener('close', function () {
            var logoutTrigger = logoutForm.querySelector('button[type="submit"]');
            if (logoutTrigger) { logoutTrigger.focus(); }
        });
    }

    // ---------- Delete confirmation dialog ----------
    var deleteDialog = document.getElementById('delete-confirm-dialog');
    var deleteRecord = document.getElementById('delete-confirm-record');
    var deleteDetails = document.getElementById('delete-confirm-details');
    var deleteCancel = document.getElementById('delete-confirm-cancel');
    var deleteAccept = document.getElementById('delete-confirm-accept');
    var pendingDeleteForm = null;
    var deleteDialogTrigger = null;

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();

        var entity = form.dataset.confirmEntity || 'record';
        var name = form.dataset.confirmName || 'this record';
        var message = form.dataset.confirmMessage || 'This action cannot be undone.';
        var description = 'You are about to delete ' + entity + ' "' + name + '".';

        if (!deleteDialog || typeof deleteDialog.showModal !== 'function') {
            if (window.confirm(description + '\n\n' + message)) {
                if (typeof form.requestSubmit === 'function') {
                    if (event.submitter) {
                        form.requestSubmit(event.submitter);
                    } else {
                        form.requestSubmit();
                    }
                } else {
                    form.submit();
                }
            }
            return;
        }

        pendingDeleteForm = form;
        deleteDialogTrigger = event.submitter || document.activeElement;
        deleteRecord.textContent = entity + ' "' + name + '"';
        deleteDetails.textContent = message;
        deleteDialog.showModal();
    });

    if (deleteCancel && deleteDialog) {
        deleteCancel.addEventListener('click', function () {
            pendingDeleteForm = null;
            deleteDialog.close();
        });
    }

    if (deleteAccept && deleteDialog) {
        deleteAccept.addEventListener('click', function () {
            if (!pendingDeleteForm) {
                deleteDialog.close();
                return;
            }

            var form = pendingDeleteForm;
            pendingDeleteForm = null;
            form.dataset.confirmed = 'true';
            deleteDialog.close();

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }

    if (deleteDialog) {
        deleteDialog.addEventListener('click', function (event) {
            if (event.target === deleteDialog) {
                pendingDeleteForm = null;
                deleteDialog.close();
            }
        });

        deleteDialog.addEventListener('cancel', function () {
            pendingDeleteForm = null;
        });

        deleteDialog.addEventListener('close', function () {
            if (deleteDialogTrigger && typeof deleteDialogTrigger.focus === 'function') {
                deleteDialogTrigger.focus();
            }
            deleteDialogTrigger = null;
        });
    }

    // ---------- Auto-dismiss alerts ----------
    // Usage: <div class="alert alert-success" data-autodismiss>
    document.querySelectorAll('.alert[data-autodismiss]').forEach(function (alertBox) {
        setTimeout(function () {
            alertBox.style.transition = 'opacity 0.4s ease';
            alertBox.style.opacity = '0';
            setTimeout(function () { alertBox.remove(); }, 450);
        }, 4000);
    });
})();
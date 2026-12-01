
/**
 * Chinook Management System
 * Theme switching and preference storage.
 */

(function () {
    'use strict';

    const THEME_KEY = 'chinook-theme';
    const toggleButton = document.getElementById('theme-toggle');
    const themeMeta = document.getElementById('theme-color-meta');
    const themeOptions = document.querySelectorAll('[data-theme-choice]');
    const preferenceStatus = document.getElementById('theme-preference-status');

    function getCurrentTheme() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    }

    function getSavedTheme() {
        try {
            const savedTheme = localStorage.getItem(THEME_KEY);

            if (savedTheme === 'light' || savedTheme === 'dark') {
                return savedTheme;
            }
        } catch (error) {
            console.warn('Unable to read saved theme preference.', error);
        }

        return getCurrentTheme();
    }

    function updateThemeButton(theme) {
        if (!toggleButton) {
            return;
        }

        if (theme === 'dark') {
            toggleButton.textContent = '☀';
            toggleButton.setAttribute('aria-label', 'Switch to light theme');
            toggleButton.setAttribute('title', 'Switch to light theme');
        } else {
            toggleButton.textContent = '☾';
            toggleButton.setAttribute('aria-label', 'Switch to dark theme');
            toggleButton.setAttribute('title', 'Switch to dark theme');
        }
    }

    function updateThemeOptions(theme) {
        themeOptions.forEach(function (option) {
            const isSelected = option.dataset.themeChoice === theme;

            option.classList.toggle('selected', isSelected);
            option.setAttribute('aria-pressed', String(isSelected));
        });
    }

    function updatePreferenceStatus(theme) {
        if (!preferenceStatus) {
            return;
        }

        const themeName = theme === 'dark' ? 'Dark' : 'Light';

        preferenceStatus.textContent =
            themeName + ' theme is active. Your preference is saved automatically.';
    }

    function applyTheme(theme, savePreference = true) {
        if (theme !== 'light' && theme !== 'dark') {
            theme = 'light';
        }

        document.documentElement.setAttribute('data-theme', theme);

        if (themeMeta) {
            const backgroundColor = getComputedStyle(document.documentElement)
                .getPropertyValue('--bg')
                .trim();

            if (backgroundColor) {
                themeMeta.setAttribute('content', backgroundColor);
            }
        }

        updateThemeButton(theme);
        updateThemeOptions(theme);
        updatePreferenceStatus(theme);

        if (savePreference) {
            try {
                localStorage.setItem(THEME_KEY, theme);
            } catch (error) {
                console.warn('Unable to save theme preference.', error);
            }

            const csrfToken = document.getElementById('theme-csrf-token');

            if (csrfToken) {
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        csrf_token: csrfToken.value,
                        theme: theme
                    })
                }).catch(function () {
                    console.warn('Unable to record theme preference.');
                });
            }
        }
    }

    // Apply the saved preference when the page loads.
    applyTheme(getSavedTheme(), false);

    // Navbar theme toggle.
    if (toggleButton) {
        toggleButton.addEventListener('click', function () {
            const newTheme =
                getCurrentTheme() === 'dark' ? 'light' : 'dark';

            applyTheme(newTheme);
        });
    }

    // Theme choices on the Preferences page.
    themeOptions.forEach(function (option) {
        option.addEventListener('click', function () {
            const selectedTheme = option.dataset.themeChoice;

            applyTheme(selectedTheme);
        });
    });

    // Keep the page synchronised if the preference changes in another tab.
    window.addEventListener('storage', function (event) {
        if (event.key === THEME_KEY) {
            applyTheme(event.newValue || 'light', false);
        }
    });

})();


/**
 * Chinook Management System
 * Dashboard interactions and visual enhancements
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        // --------------------------------------------------
        // 1. Reduced motion preference
        // --------------------------------------------------

        var prefersReducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;


        // --------------------------------------------------
        // 2. Animated statistics
        // --------------------------------------------------

        var counters = document.querySelectorAll('.js-counter');

        function animateCounter(element) {
            if (element.dataset.animated === 'true') {
                return;
            }

            element.dataset.animated = 'true';

            var target = parseFloat(element.dataset.count || '0');
            var decimals = parseInt(element.dataset.decimals || '0', 10);

            if (isNaN(target)) {
                return;
            }

            if (prefersReducedMotion) {
                element.textContent = target.toLocaleString('en-GB', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
                return;
            }

            var duration = 1200;
            var startTime = null;

            function updateCounter(timestamp) {
                if (!startTime) {
                    startTime = timestamp;
                }

                var progress = Math.min(
                    (timestamp - startTime) / duration,
                    1
                );

                // Ease-out animation
                var easedProgress = 1 - Math.pow(1 - progress, 3);
                var currentValue = target * easedProgress;

                element.textContent = currentValue.toLocaleString('en-GB', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });

                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                } else {
                    element.textContent = target.toLocaleString('en-GB', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals
                    });
                }
            }

            requestAnimationFrame(updateCounter);
        }

        if ('IntersectionObserver' in window) {
            var counterObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        counterObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.3
            });

            counters.forEach(function (counter) {
                counterObserver.observe(counter);
            });
        } else {
            counters.forEach(animateCounter);
        }


        // --------------------------------------------------
        // 3. Dashboard section reveal
        // --------------------------------------------------

        var revealElements = document.querySelectorAll('[data-reveal]');

        if ('IntersectionObserver' in window && !prefersReducedMotion) {
            var revealObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.08
            });

            revealElements.forEach(function (element) {
                revealObserver.observe(element);
            });
        } else {
            revealElements.forEach(function (element) {
                element.classList.add('is-visible');
            });
        }


        // --------------------------------------------------
        // 4. Live date and clock
        // --------------------------------------------------

        var clockElement = document.getElementById('dashboard-clock');

        function updateClock() {
            if (!clockElement) {
                return;
            }

            var now = new Date();

            var date = now.toLocaleDateString('en-GB', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            var time = now.toLocaleTimeString('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });

            clockElement.textContent = date + ' · ' + time;
        }

        if (clockElement) {
            updateClock();
            window.setInterval(updateClock, 1000);
        }


        // --------------------------------------------------
        // 5. Interactive genre chart
        // --------------------------------------------------

        var chartCanvas = document.getElementById('genre-chart');
        var chartDataElement = document.getElementById('genre-chart-data');

        if (
            chartCanvas &&
            chartDataElement &&
            typeof Chart !== 'undefined'
        ) {
            try {
                var genreData = JSON.parse(chartDataElement.textContent);

                var genreLabels = genreData.map(function (item) {
                    return item.GenreName;
                });

                var genreValues = genreData.map(function (item) {
                    return Number(item.TrackCount);
                });

                var chartContext = chartCanvas.getContext('2d');

                var chartStyles = getComputedStyle(document.documentElement);

                var primaryColour = chartStyles.getPropertyValue('--primary').trim()
                    || '#4C9476';

                var textColour = chartStyles.getPropertyValue('--text').trim()
                    || '#252B28';

                var mutedColour = chartStyles.getPropertyValue('--text-muted').trim()
                    || '#8A9690';

                var borderColour = chartStyles.getPropertyValue('--border').trim()
                    || '#E8EDEA';

                var chartInstance = new Chart(chartContext, {
                    type: 'bar',

                    data: {
                        labels: genreLabels,

                        datasets: [{
                            label: 'Number of tracks',
                            data: genreValues,

                            backgroundColor: [
                                '#4C9476',
                                '#8DBD9D',
                                '#DDF56A',
                                '#A8C98A',
                                '#6C9F83',
                                '#B8D98A',
                                '#7FAF98',
                                '#C7DDBA'
                            ],

                            borderRadius: 7,
                            borderSkipped: false,
                            maxBarThickness: 42
                        }]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        animation: prefersReducedMotion ? false : {
                            duration: 1000,
                            easing: 'easeOutQuart'
                        },

                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },

                        plugins: {
                            legend: {
                                display: false
                            },

                            tooltip: {
                                enabled: true,
                                backgroundColor: '#25332C',
                                titleColor: '#FFFFFF',
                                bodyColor: '#FFFFFF',
                                padding: 12,
                                cornerRadius: 8,

                                callbacks: {
                                    label: function (context) {
                                        return ' ' + context.parsed.y.toLocaleString('en-GB')
                                            + ' tracks';
                                    }
                                }
                            }
                        },

                        scales: {
                            x: {
                                grid: {
                                    display: false
                                },

                                ticks: {
                                    color: mutedColour,
                                    maxRotation: 0,
                                    autoSkip: false
                                },

                                border: {
                                    display: false
                                }
                            },

                            y: {
                                beginAtZero: true,

                                ticks: {
                                    precision: 0,
                                    color: mutedColour
                                },

                                grid: {
                                    color: borderColour,
                                    drawBorder: false
                                },

                                border: {
                                    display: false
                                }
                            }
                        }
                    }
                });

                // Keep chart text readable when the theme changes.
                var themeObserver = new MutationObserver(function () {
                    var updatedStyles = getComputedStyle(document.documentElement);

                    chartInstance.options.scales.x.ticks.color =
                        updatedStyles.getPropertyValue('--text-muted').trim() || '#8A9690';

                    chartInstance.options.scales.y.ticks.color =
                        updatedStyles.getPropertyValue('--text-muted').trim() || '#8A9690';

                    chartInstance.options.scales.y.grid.color =
                        updatedStyles.getPropertyValue('--border').trim() || '#E8EDEA';

                    chartInstance.update('none');
                });

                themeObserver.observe(document.documentElement, {
                    attributes: true,
                    attributeFilter: ['data-theme', 'class']
                });

            } catch (error) {
                console.error('Unable to initialise the genre chart:', error);
            }
        }


        // --------------------------------------------------
        // 6. Back-to-top button
        // --------------------------------------------------

        var backToTop = document.createElement('button');

        backToTop.type = 'button';
        backToTop.className = 'back-to-top';
        backToTop.setAttribute('aria-label', 'Back to top');
        backToTop.setAttribute('title', 'Back to top');
        backToTop.innerHTML = '<span aria-hidden="true">↑</span>';

        document.body.appendChild(backToTop);

        function updateBackToTop() {
            backToTop.classList.toggle('is-visible', window.scrollY > 350);
        }

        window.addEventListener('scroll', updateBackToTop, {
            passive: true
        });

        updateBackToTop();

        backToTop.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion ? 'auto' : 'smooth'
            });
        });


        // --------------------------------------------------
        // 7. Recent records interactions
        // --------------------------------------------------

        var recentItems = document.querySelectorAll('.recent-item');

        recentItems.forEach(function (item, index) {
            item.style.setProperty(
                '--recent-delay',
                (index * 60) + 'ms'
            );

            item.classList.add('recent-item-enhanced');
        });

    });

})();

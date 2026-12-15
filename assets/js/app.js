/*
 * assets/js/app.js — small client-side helpers
 *
 * Active helpers:
 *   - Confirm dialogs: <button data-confirm="Resolve this ticket?"> -> confirm() before submit
 *   - Dark mode toggle: #themeToggle switches Bootstrap data-bs-theme and persists in localStorage
 *   - Live username check: [data-username-check-url] fetches JSON availability on users/form.php
 */

document.addEventListener('DOMContentLoaded', () => {
    // Confirm before submitting dangerous actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (ev) => {
            if (!confirm(el.dataset.confirm)) ev.preventDefault();
        });
    });

    // Dark mode toggle (DOM manipulation + localStorage persistence)
    const themeToggle = document.getElementById('themeToggle');
    const themeToggleIcon = document.getElementById('themeToggleIcon');
    const themeToggleLabel = document.getElementById('themeToggleLabel');

    function applyTheme(theme, persist) {
        const isDark = theme === 'dark';
        document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');

        if (persist) {
            try {
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            } catch (e) {
                // Ignore storage errors (e.g., private browsing)
            }
        }

        if (themeToggle) {
            const label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.setAttribute('title', label);
            themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }

        if (themeToggleIcon) {
            themeToggleIcon.classList.remove('bi-moon-stars', 'bi-sun');
            themeToggleIcon.classList.add(isDark ? 'bi-sun' : 'bi-moon-stars');
        }

        if (themeToggleLabel) {
            themeToggleLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        }
    }

    const currentTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
    applyTheme(currentTheme, false);

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const nextTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(nextTheme, true);
        });
    }

    // Live username availability check via Fetch API (Admin user form only)
    const usernameInput = document.querySelector('[data-username-check-url]');
    const feedbackEl = document.getElementById('usernameFeedback');

    if (usernameInput && feedbackEl) {
        const checkUrl = usernameInput.dataset.usernameCheckUrl;
        const excludeId = Number(usernameInput.dataset.excludeId || '0');
        let debounceTimer = null;
        let activeController = null;

        function clearFeedback() {
            usernameInput.classList.remove('is-valid', 'is-invalid');
            feedbackEl.className = 'small mt-1';
            feedbackEl.textContent = '';
        }

        usernameInput.addEventListener('input', () => {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            if (activeController) {
                activeController.abort();
                activeController = null;
            }

            const value = usernameInput.value.trim();
            if (value === '') {
                clearFeedback();
                return;
            }

            debounceTimer = setTimeout(async () => {
                activeController = new AbortController();
                const url = new URL(checkUrl, window.location.origin);
                url.searchParams.set('username', value);
                if (excludeId > 0) {
                    url.searchParams.set('exclude_id', String(excludeId));
                }

                try {
                    const res = await fetch(url.toString(), {
                        headers: { Accept: 'application/json' },
                        signal: activeController.signal,
                    });

                    if (!res.ok) {
                        clearFeedback();
                        return;
                    }

                    const data = await res.json();
                    const message = typeof data.message === 'string' ? data.message : '';

                    if (!message) {
                        clearFeedback();
                        return;
                    }

                    usernameInput.classList.remove('is-valid', 'is-invalid');
                    if (data.valid && data.available) {
                        usernameInput.classList.add('is-valid');
                        feedbackEl.className = 'small mt-1 text-success';
                    } else {
                        usernameInput.classList.add('is-invalid');
                        feedbackEl.className = 'small mt-1 text-danger';
                    }
                    feedbackEl.textContent = message;
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    clearFeedback();
                }
            }, 300);
        });
    }
});

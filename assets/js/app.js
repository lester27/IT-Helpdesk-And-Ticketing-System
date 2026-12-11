/*
 * assets/js/app.js — small client-side helpers (vanilla JS, no frameworks)
 *
 * Active helpers:
 *   - Confirm dialogs: <button data-confirm="Resolve this ticket?"> -> confirm() before submit
 *
 * Remember: JS checks are for UX only. All rules MUST also be enforced in PHP.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Confirm before submitting dangerous actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (ev) => {
            if (!confirm(el.dataset.confirm)) ev.preventDefault();
        });
    });
});


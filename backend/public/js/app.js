(() => {
    /**
     * Event-delegated password visibility toggle.
     * Supports static and dynamically rendered password controls.
     */
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-password-toggle]');
        if (!toggle) {
            return;
        }

        const control = toggle.closest('.password-control, .auth-password-control');
        const input = control?.querySelector('[data-password-input]');
        if (!input) {
            return;
        }

        const willShow = input.type === 'password';
        const fieldLabel = toggle.dataset.label || 'password';

        input.type = willShow ? 'text' : 'password';
        toggle.textContent = willShow ? 'Hide' : 'Show';
        toggle.setAttribute('aria-pressed', willShow ? 'true' : 'false');
        toggle.setAttribute('aria-label', `${willShow ? 'Hide' : 'Show'} ${fieldLabel}`);
    });

    /**
     * Live password confirmation feedback (non-blocking; server-side Laravel
     * `confirmed` validation remains the source of truth).
     */
    function updateConfirmationFeedback(confirmInput) {
        const targetId = confirmInput.dataset.passwordConfirm;
        if (!targetId) {
            return;
        }

        const passwordInput = document.getElementById(targetId);
        const feedback = document.getElementById(`${confirmInput.id}-match`);
        if (!passwordInput || !feedback) {
            return;
        }

        const confirmValue = confirmInput.value;
        const passwordValue = passwordInput.value;
        const fieldWrap = confirmInput.closest('.form-field');
        const hasServerError = Boolean(document.getElementById(`${confirmInput.id}-error`));

        if (confirmValue === '') {
            feedback.hidden = true;
            feedback.textContent = '';
            delete feedback.dataset.state;
            if (!hasServerError) {
                confirmInput.removeAttribute('aria-invalid');
                fieldWrap?.classList.remove('is-mismatch');
            }
            return;
        }

        const matches = confirmValue === passwordValue && passwordValue.length > 0;
        feedback.hidden = false;
        feedback.dataset.state = matches ? 'valid' : 'invalid';
        feedback.textContent = matches ? 'Passwords match.' : 'Passwords do not match yet.';

        if (!hasServerError) {
            if (matches) {
                confirmInput.removeAttribute('aria-invalid');
                fieldWrap?.classList.remove('is-mismatch');
            } else {
                confirmInput.setAttribute('aria-invalid', 'true');
                fieldWrap?.classList.add('is-mismatch');
            }
        }
    }

    document.addEventListener('input', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement)) {
            return;
        }

        if (target.hasAttribute('data-password-confirm')) {
            updateConfirmationFeedback(target);
            return;
        }

        if (target.id) {
            document
                .querySelectorAll(`input[data-password-confirm="${CSS.escape(target.id)}"]`)
                .forEach((confirmInput) => {
                    if (confirmInput.value !== '') {
                        updateConfirmationFeedback(confirmInput);
                    }
                });
        }
    });
})();

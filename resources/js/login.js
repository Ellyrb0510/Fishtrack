const loginForm = document.querySelector('[data-login-form]');
const loginSubmit = loginForm?.querySelector('[data-login-submit]');
const loginSubmitLabel = loginForm?.querySelector('[data-login-submit-label]');
const loginSpinner = loginForm?.querySelector('[data-login-spinner]');
const loginSubmitArrow = loginForm?.querySelector('[data-login-submit-arrow]');
const loginStatus = loginForm?.querySelector('[data-login-status]');

if (loginForm instanceof HTMLFormElement &&
    loginSubmit instanceof HTMLButtonElement &&
    loginSubmitLabel instanceof HTMLElement &&
    loginSpinner instanceof HTMLElement &&
    loginSubmitArrow instanceof SVGElement &&
    loginStatus instanceof HTMLElement) {
    const resetLoginState = () => {
        loginForm.dataset.submitting = 'false';
        loginSubmit.disabled = false;
        loginSubmit.removeAttribute('aria-busy');
        loginSubmitLabel.textContent = 'Sign in';
        loginSpinner.hidden = true;
        loginSubmitArrow.hidden = false;
        loginStatus.textContent = '';
    };

    loginForm.addEventListener('submit', (event) => {
        if (loginForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        loginForm.dataset.submitting = 'true';
        loginSubmit.disabled = true;
        loginSubmit.setAttribute('aria-busy', 'true');
        loginSubmitLabel.textContent = 'Signing in';
        loginSpinner.hidden = false;
        loginSubmitArrow.hidden = true;
        loginStatus.textContent = 'Signing in. Please wait.';
    });

    window.addEventListener('pageshow', resetLoginState);
}

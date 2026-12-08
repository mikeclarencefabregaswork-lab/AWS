const passwordToggle = document.querySelector('[data-password-toggle]');
const password = document.getElementById('password');

if (passwordToggle && password instanceof HTMLInputElement) {
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Hide password' : 'Show password';
    });
}

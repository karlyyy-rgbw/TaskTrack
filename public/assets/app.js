'use strict';

const navToggle = document.querySelector('.nav-toggle');
if (navToggle) {
    const navigation = document.getElementById(navToggle.getAttribute('aria-controls'));
    const setMenu = (open) => {
        navigation.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', String(open));
    };

    document.body.classList.add('nav-enhanced');
    navToggle.addEventListener('click', () => setMenu(navToggle.getAttribute('aria-expanded') !== 'true'));
    navigation.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navToggle.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            navToggle.focus();
        }
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const password = document.getElementById(toggle.getAttribute('aria-controls'));
    const icon = toggle.querySelector('.bi');
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const showPassword = password.type === 'password';
        password.type = showPassword ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(showPassword));
        icon.classList.toggle('bi-eye', !showPassword);
        icon.classList.toggle('bi-eye-slash', showPassword);
    });
});

const registration = document.querySelector('[data-registration-form]');
if (registration) {
    const { password, confirmation } = registration.elements;
    const checkConfirmation = () => {
        const mismatch = confirmation.value !== '' && confirmation.value !== password.value;
        confirmation.setCustomValidity(mismatch ? 'Enter the same password again.' : '');
    };

    password.addEventListener('input', checkConfirmation);
    confirmation.addEventListener('input', checkConfirmation);
}

document.querySelector('[data-focus-alert]')?.focus();

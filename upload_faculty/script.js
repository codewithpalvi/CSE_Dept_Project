
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('loginForm');
  const uidInput = document.getElementById('uid');
  const passwordInput = document.getElementById('password');
  const uidError = document.getElementById('uidError');
  const passwordError = document.getElementById('passwordError');
  const toggleBtn = document.getElementById('togglePass');
  const submitBtn = document.getElementById('submitBtn');

  // Show / hide password
  if (toggleBtn && passwordInput) {
    toggleBtn.addEventListener('click', () => {
      const isHidden = passwordInput.type === 'password';

      passwordInput.type = isHidden ? 'text' : 'password';
      toggleBtn.textContent = isHidden ? 'Hide' : 'Show';

      toggleBtn.setAttribute(
        'aria-label',
        isHidden ? 'Hide password' : 'Show password'
      );
    });
  }

  // Display or clear a field validation error
  function setError(input, errorEl, message) {
    if (input) {
      input.classList.toggle('invalid', Boolean(message));
      input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    if (errorEl) {
      errorEl.textContent = message || '';
    }
  }

  // Validate UID and password before submitting
  function validate() {
    let valid = true;

    const uid = uidInput ? uidInput.value.trim() : '';
    const password = passwordInput ? passwordInput.value : '';

    if (!uid) {
      setError(uidInput, uidError, 'UID is required.');
      valid = false;
    } else if (!/^[a-zA-Z0-9._-]+$/.test(uid)) {
      setError(uidInput, uidError, 'Enter a valid UID.');
      valid = false;
    } else {
      setError(uidInput, uidError, '');
    }

    if (!password) {
      setError(
        passwordInput,
        passwordError,
        'Password is required.'
      );
      valid = false;
    } else {
      setError(passwordInput, passwordError, '');
    }

    return valid;
  }

  // Clear errors as the user corrects each field
  if (uidInput) {
    uidInput.addEventListener('input', () => {
      setError(uidInput, uidError, '');
    });
  }

  if (passwordInput) {
    passwordInput.addEventListener('input', () => {
      setError(passwordInput, passwordError, '');
    });
  }

  // Validate before submitting the login form
  if (form) {
    form.addEventListener('submit', (event) => {
      if (!validate()) {
        event.preventDefault();
        return;
      }

      // Show a loading state without disabling the submit button
      if (submitBtn) {
        submitBtn.textContent = 'Signing in...';
        submitBtn.style.pointerEvents = 'none';
        submitBtn.style.opacity = '0.8';
      }
    });
  }
});

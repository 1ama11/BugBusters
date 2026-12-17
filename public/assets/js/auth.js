/**
 * auth.js — sign-in and registration pages.
 * ------------------------------------------------------------------
 * UX only (FR-1.1, FR-1.2): quick checks while typing and a password
 * strength meter. The server validates everything again (AuthController),
 * including the duplicate-email check, which only PHP can do.
 * ------------------------------------------------------------------
 */

import { showFormErrors, clearFieldError, setFieldError, showToast } from './ui.js';

const PASSWORD_MIN_LENGTH = 8;
const isValidEmail = (email) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(email).trim());

/** 0-4 score used by the strength meter (cosmetic, from Phase I). */
function passwordStrength(password = '') {
  let score = 0;
  if (password.length >= PASSWORD_MIN_LENGTH) score++;
  if (password.length >= 12) score++;
  if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
  if (/\d/.test(password) && /[^A-Za-z0-9]/.test(password)) score++;
  return score;
}

function validateRegistration(form) {
  const errors = {};
  const name = form.elements.name.value.trim();
  const email = form.elements.email.value.trim();
  const password = form.elements.password.value;
  const confirm = form.elements.password_confirmation.value;

  if (!name) errors.name = 'Full name is required.';
  else if (name.length < 3) errors.name = 'Full name must be at least 3 characters.';
  else if (name.length > 60) errors.name = 'Full name must be 60 characters or fewer.';

  if (!email) errors.email = 'Email is required.';
  else if (!isValidEmail(email)) errors.email = 'Enter a valid email address, e.g. name@company.com.';

  if (!form.elements.role.value) errors.role = 'Please select a role.';

  if (!password) errors.password = 'Password is required.';
  else if (password.length < PASSWORD_MIN_LENGTH) errors.password = `Password must be at least ${PASSWORD_MIN_LENGTH} characters.`;
  else if (!/[A-Za-z]/.test(password) || !/\d/.test(password)) errors.password = 'Password must contain at least one letter and one digit.';

  if (!confirm) errors.password_confirmation = 'Please confirm your password.';
  else if (password !== confirm) errors.password_confirmation = 'Passwords do not match.';
  return errors;
}

function initLogin(form) {
  form.addEventListener('input', (event) => clearFieldError(event.target));
  form.addEventListener('submit', (event) => {
    const errors = {};
    const email = form.elements.email.value.trim();
    if (!email) errors.email = 'Email is required.';
    else if (!isValidEmail(email)) errors.email = 'Enter a valid email address.';
    if (!form.elements.password.value) errors.password = 'Password is required.';
    if (!showFormErrors(form, errors)) event.preventDefault();
  });
}

function initRegister(form) {
  const meter = document.getElementById('password-strength');
  const LABELS = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];

  form.elements.password.addEventListener('input', () => {
    const value = form.elements.password.value;
    const label = meter.querySelector('.strength__label');
    if (!value) { delete meter.dataset.score; label.textContent = ''; return; }
    const score = value.length < PASSWORD_MIN_LENGTH ? 0 : Math.max(1, passwordStrength(value));
    meter.dataset.score = score;
    label.textContent = LABELS[score];
  });

  // FR-1.1: validate a field when the user leaves it
  form.addEventListener('focusout', (event) => {
    const input = event.target;
    if (!input.name || !input.value || input.name === '_token') return;
    const message = validateRegistration(form)[input.name];
    if (message) setFieldError(input, message); else clearFieldError(input);
  });
  form.addEventListener('input', (event) => clearFieldError(event.target));

  form.addEventListener('submit', (event) => {
    const errors = validateRegistration(form);
    if (!showFormErrors(form, errors)) {
      event.preventDefault();
      showToast('Please fix the highlighted fields.', 'error');
    }
  });
}

const loginForm = document.getElementById('login-form');
const registerForm = document.getElementById('register-form');
if (loginForm) initLogin(loginForm);
if (registerForm) initRegister(registerForm);

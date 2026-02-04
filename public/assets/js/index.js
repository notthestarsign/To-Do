// public/assets/js/index.js

const loginForm = document.getElementById('login-form');
const signupForm = document.getElementById('signup-form');
const showLoginBtn = document.getElementById('show-login');
const showSignupBtn = document.getElementById('show-signup');
const switchToSignup = document.getElementById('switch-to-signup');
const switchToLogin = document.getElementById('switch-to-login');

// Function to show login form
function showLogin(scroll = false) {
  loginForm.classList.remove('hidden');
  signupForm.classList.add('hidden');

  showLoginBtn.classList.add('btn-primary', 'active');
  showSignupBtn.classList.remove('btn-primary', 'active');
  showLoginBtn.classList.remove('btn-outline');
  showSignupBtn.classList.add('btn-outline');

  // Scroll to form on mobile if requested
  if (scroll) {
    loginForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

// Function to show signup form
function showSignup(scroll = false) {
  signupForm.classList.remove('hidden');
  loginForm.classList.add('hidden');

  showSignupBtn.classList.add('btn-primary', 'active');
  showLoginBtn.classList.remove('btn-primary', 'active');
  showSignupBtn.classList.remove('btn-outline');
  showLoginBtn.classList.add('btn-outline');

  // Scroll to form on mobile if requested
  if (scroll) {
    signupForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

// Detect mobile (screens < 1024px = lg breakpoint in Tailwind)
function isMobile() {
  return window.innerWidth < 1024;
}

// Start with login visible (no scroll on page load)
showLogin();

// Hero buttons — scroll on mobile, just toggle on desktop
showLoginBtn.addEventListener('click', () => {
  showLogin(isMobile());
});

showSignupBtn.addEventListener('click', () => {
  showSignup(isMobile());
});

// Inside-form switch links — always scroll to make sure user sees the form
switchToSignup.addEventListener('click', () => {
  showSignup(true);
});

switchToLogin.addEventListener('click', () => {
  showLogin(true);
});

// Optional: re-check on window resize (in case user rotates phone)
window.addEventListener('resize', () => {
  // No action needed, but keeps logic clean
});
/* ============================================================
   js/register.js — MeToAI | Registration Logic
   Uses jQuery AJAX — no form submission
   ============================================================ */

$(document).ready(function () {
  // If already logged in, redirect to profile
  if (localStorage.getItem('metoai_token')) {
    window.location.href = 'profile.html';
  }

  // Allow Enter key to trigger register
  $(document).on('keypress', function (e) {
    if (e.which === 13) register();
  });
});

function showAlert(type, message) {
  const box = $('#alertBox');
  box.removeClass('success error').addClass(type).html(message).show();
  if (type === 'success') {
    setTimeout(() => box.hide(), 4000);
  }
}

function setLoading(loading) {
  const btn = $('#registerBtn');
  if (loading) {
    btn.html('<span class="spinner"></span>PROCESSING...').prop('disabled', true);
  } else {
    btn.html('CREATE ACCOUNT').prop('disabled', false);
  }
}

function register() {
  const name            = $('#name').val().trim();
  const email           = $('#email').val().trim();
  const username        = $('#username').val().trim();
  const password        = $('#password').val();
  const confirmPassword = $('#confirmPassword').val();

  // Client-side validation
  if (!name || !email || !username || !password || !confirmPassword) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>All fields are required.');
    return;
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(email)) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Please enter a valid email address.');
    return;
  }

  if (username.length < 3) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Username must be at least 3 characters.');
    return;
  }

  if (password.length < 6) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Password must be at least 6 characters.');
    return;
  }

  if (password !== confirmPassword) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Passwords do not match.');
    return;
  }

  setLoading(true);
  $('#alertBox').hide();

  $.ajax({
    url: 'php/register.php',
    method: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({ name, email, username, password }),
    dataType: 'json',
    success: function (response) {
      setLoading(false);
      if (response.success) {
        showAlert('success', '<i class="bi bi-check-circle me-2"></i>Account created! Redirecting to login...');
        setTimeout(() => {
          window.location.href = 'login.html';
        }, 2000);
      } else {
        showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>' + (response.message || 'Registration failed.'));
      }
    },
    error: function (xhr) {
      setLoading(false);
      let msg = 'Server error. Please try again.';
      try {
        const resp = JSON.parse(xhr.responseText);
        if (resp.message) msg = resp.message;
      } catch (e) { /* ignore */ }
      showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>' + msg);
    }
  });
}

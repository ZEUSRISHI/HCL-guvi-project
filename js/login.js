/* ============================================================
   js/login.js — MeToAI | Login Logic
   Session stored in localStorage (no PHP session)
   ============================================================ */

$(document).ready(function () {
  // If already logged in, redirect to profile
  if (localStorage.getItem('metoai_token')) {
    window.location.href = 'profile.html';
  }

  $(document).on('keypress', function (e) {
    if (e.which === 13) login();
  });
});

function showAlert(type, message) {
  const box = $('#alertBox');
  box.removeClass('success error').addClass(type).html(message).show();
}

function setLoading(loading) {
  const btn = $('#loginBtn');
  if (loading) {
    btn.html('<span class="spinner"></span>AUTHENTICATING...').prop('disabled', true);
  } else {
    btn.html('AUTHENTICATE').prop('disabled', false);
  }
}

function login() {
  const identifier = $('#identifier').val().trim();
  const password   = $('#password').val();

  if (!identifier || !password) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Please enter your credentials.');
    return;
  }

  setLoading(true);
  $('#alertBox').hide();

  $.ajax({
    url: 'php/login.php',
    method: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({ identifier, password }),
    dataType: 'json',
    success: function (response) {
      setLoading(false);
      if (response.success) {
        // Store session token and user info in localStorage
        localStorage.setItem('metoai_token',    response.token);
        localStorage.setItem('metoai_user_id',  response.user_id);
        localStorage.setItem('metoai_username', response.username);
        localStorage.setItem('metoai_name',     response.name);
        localStorage.setItem('metoai_email',    response.email);

        showAlert('success', '<i class="bi bi-check-circle me-2"></i>Login successful! Redirecting...');
        setTimeout(() => {
          window.location.href = 'profile.html';
        }, 1200);
      } else {
        showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>' + (response.message || 'Invalid credentials.'));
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

/* ============================================================
   js/profile.js — MeToAI | Profile Logic
   Reads session from localStorage, fetches/updates via AJAX
   ============================================================ */

$(document).ready(function () {
  // Guard: must be logged in
  const token    = localStorage.getItem('metoai_token');
  const userId   = localStorage.getItem('metoai_user_id');
  const username = localStorage.getItem('metoai_username');
  const name     = localStorage.getItem('metoai_name');
  const email    = localStorage.getItem('metoai_email');

  if (!token || !userId) {
    window.location.href = 'login.html';
    return;
  }

  // Set nav username
  $('#navUsername').text('@' + username);

  // Set avatar initials
  const initials = (name || username || '?')
    .split(' ')
    .map(w => w[0])
    .join('')
    .toUpperCase()
    .slice(0, 2);
  $('#avatarInitials').text(initials);

  // Set header name/email
  $('#profileName').text(name || username);
  $('#profileEmail').text(email);

  loadProfile(token, userId);
});

function showAlert(type, message) {
  const box = $('#alertBox');
  box.removeClass('success error').addClass(type).html(message).show();
  if (type === 'success') setTimeout(() => box.hide(), 3500);
}

/* ----------------------------------------------------------
   LOAD PROFILE
   ---------------------------------------------------------- */
function loadProfile(token, userId) {
  $.ajax({
    url: 'php/profile.php',
    method: 'GET',
    data: { action: 'get', user_id: userId, token: token },
    dataType: 'json',
    success: function (response) {
      if (response.success) {
        populateView(response.profile);
      } else {
        showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>' + (response.message || 'Failed to load profile.'));
      }
    },
    error: function () {
      showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Could not connect to server.');
    }
  });
}

function populateView(p) {
  $('#vName').text(p.name        || '—');
  $('#vUsername').text(p.username || '—');
  $('#vEmail').text(p.email      || '—');
  $('#vAge').text(p.age          || '—');
  $('#vDob').text(p.dob          || '—');
  $('#vContact').text(p.contact  || '—');
  $('#vGender').text(p.gender    || '—');
  $('#vCity').text(p.city        || '—');
  $('#vBio').text(p.bio          || '—');

  // Prefill edit fields
  $('#eName').val(p.name      || '');
  $('#eAge').val(p.age        || '');
  $('#eDob').val(p.dob        || '');
  $('#eContact').val(p.contact || '');
  $('#eGender').val(p.gender  || '');
  $('#eCity').val(p.city      || '');
  $('#eBio').val(p.bio        || '');
}

/* ----------------------------------------------------------
   TOGGLE EDIT / VIEW
   ---------------------------------------------------------- */
function toggleEdit(editing) {
  if (editing) {
    $('#viewMode').hide();
    $('#editMode').show();
  } else {
    $('#editMode').hide();
    $('#viewMode').show();
  }
}

/* ----------------------------------------------------------
   SAVE PROFILE
   ---------------------------------------------------------- */
function saveProfile() {
  const token  = localStorage.getItem('metoai_token');
  const userId = localStorage.getItem('metoai_user_id');

  const data = {
    action:   'update',
    user_id:  userId,
    token:    token,
    name:     $('#eName').val().trim(),
    age:      $('#eAge').val().trim(),
    dob:      $('#eDob').val().trim(),
    contact:  $('#eContact').val().trim(),
    gender:   $('#eGender').val().trim(),
    city:     $('#eCity').val().trim(),
    bio:      $('#eBio').val().trim()
  };

  if (!data.name) {
    showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Name cannot be empty.');
    return;
  }

  const btn = $('#saveBtn');
  btn.html('<span class="spinner"></span>SAVING...').prop('disabled', true);
  $('#alertBox').hide();

  $.ajax({
    url: 'php/profile.php',
    method: 'POST',
    contentType: 'application/json',
    data: JSON.stringify(data),
    dataType: 'json',
    success: function (response) {
      btn.html('SAVE CHANGES').prop('disabled', false);
      if (response.success) {
        // Update localStorage name
        localStorage.setItem('metoai_name', data.name);
        $('#profileName').text(data.name);

        // Refresh avatar initials
        const initials = data.name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
        $('#avatarInitials').text(initials);

        showAlert('success', '<i class="bi bi-check-circle me-2"></i>Profile updated successfully!');
        populateView(response.profile);
        toggleEdit(false);
      } else {
        showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>' + (response.message || 'Update failed.'));
      }
    },
    error: function () {
      btn.html('SAVE CHANGES').prop('disabled', false);
      showAlert('error', '<i class="bi bi-exclamation-circle me-2"></i>Server error. Please try again.');
    }
  });
}

/* ----------------------------------------------------------
   LOGOUT
   ---------------------------------------------------------- */
function logout() {
  const token  = localStorage.getItem('metoai_token');
  const userId = localStorage.getItem('metoai_user_id');

  // Tell backend to invalidate Redis session
  $.ajax({
    url: 'php/login.php',
    method: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({ action: 'logout', token: token, user_id: userId }),
    complete: function () {
      // Clear localStorage regardless
      localStorage.removeItem('metoai_token');
      localStorage.removeItem('metoai_user_id');
      localStorage.removeItem('metoai_username');
      localStorage.removeItem('metoai_name');
      localStorage.removeItem('metoai_email');
      window.location.href = 'login.html';
    }
  });
}

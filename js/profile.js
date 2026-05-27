/* profile.js */
$(document).ready(function () {

  const token  = localStorage.getItem('session_token');
  const userId = localStorage.getItem('user_id');

  if (!token || !userId) { window.location.href = 'login.html'; return; }

  function showAlert(type, message) {
    const icons = { success: '✓', danger: '✕', warning: '⚠' };
    $('#alert-box').html(
      '<div class="alert-custom alert-' + type + '">' +
        '<span class="alert-icon">' + (icons[type] || '•') + '</span>' +
        '<span>' + message + '</span>' +
      '</div>'
    );
    if (type === 'success') setTimeout(() => $('#alert-box').html(''), 3000);
  }

  function initials(name) {
    return (name || 'U').split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase();
  }

  function setAvatar(name) {
    const i = initials(name);
    $('#nav-avatar').text(i);
    $('#profile-avatar-lg').text(i);
  }

  function val(v) {
    return v ? v : '<span class="empty">Not set</span>';
  }

  function populateView(data) {
    $('#v-name').html(val(data.name));
    $('#v-email').html(val(data.email));
    $('#v-age').html(val(data.age));
    $('#v-dob').html(val(data.dob));
    $('#v-contact').html(val(data.contact));
    $('#v-address').html(val(data.address));
    $('#v-gender').html(val(data.gender));
    $('#ph-name').text(data.name || '—');
    $('#ph-email').text(data.email || '—');
    $('#nav-name').text(data.name || 'User');
    setAvatar(data.name);
  }

  function populateEditForm(data) {
    $('#name').val(data.name || '');
    $('#age').val(data.age || '');
    $('#dob').val(data.dob || '');
    $('#contact').val(data.contact || '');
    $('#address').val(data.address || '');
    $('#gender').val(data.gender || '');
  }

  function loadProfile() {
    $.ajax({
      url: 'php/profile.php',
      method: 'GET',
      data: { user_id: userId, session_token: token },
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          populateView(response.data);
          populateEditForm(response.data);
          localStorage.setItem('user_name', response.data.name || '');
        } else if (response.message === 'Unauthorized') {
          localStorage.clear(); window.location.href = 'login.html';
        } else {
          showAlert('danger', response.message || 'Could not load profile.');
        }
      },
      error: function () { showAlert('danger', 'Server error while loading profile.'); }
    });
  }

  loadProfile();

  $('#editBtn').on('click', function () {
    $('#view-mode').hide();
    $('#edit-mode').show();
    $(this).hide();
  });

  $('#cancelBtn').on('click', function () {
    $('#edit-mode').hide();
    $('#view-mode').show();
    $('#editBtn').show();
    $('#alert-box').html('');
  });

  $('#saveBtn').on('click', function () {
    const payload = {
      user_id: userId, session_token: token,
      name: $('#name').val().trim(), age: $('#age').val().trim(),
      dob: $('#dob').val(), contact: $('#contact').val().trim(),
      address: $('#address').val().trim(), gender: $('#gender').val()
    };

    if (!payload.name) { showAlert('warning', 'Name cannot be empty.'); return; }

    const $btn = $(this);
    $btn.text('Saving…').addClass('loading');

    $.ajax({
      url: 'php/profile.php',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(payload),
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          showAlert('success', 'Profile updated successfully!');
          loadProfile();
          $('#edit-mode').hide();
          $('#view-mode').show();
          $('#editBtn').show();
        } else if (response.message === 'Unauthorized') {
          localStorage.clear(); window.location.href = 'login.html';
        } else {
          showAlert('danger', response.message || 'Update failed.');
        }
      },
      error: function () { showAlert('danger', 'Server error while saving profile.'); },
      complete: function () { $btn.text('Save Changes').removeClass('loading'); }
    });
  });

  $('#logoutBtn').on('click', function () {
    $.ajax({
      url: 'php/login.php',
      method: 'DELETE',
      contentType: 'application/json',
      data: JSON.stringify({ session_token: token }),
      dataType: 'json',
      complete: function () { localStorage.clear(); window.location.href = 'login.html'; }
    });
  });

});

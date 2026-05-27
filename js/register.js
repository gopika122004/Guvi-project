/* register.js */
$(document).ready(function () {

  function showAlert(type, message) {
    const icons = { success: '✓', danger: '✕', warning: '⚠' };
    $('#alert-box').html(
      '<div class="alert-custom alert-' + type + '">' +
        '<span class="alert-icon">' + (icons[type] || '•') + '</span>' +
        '<span>' + message + '</span>' +
      '</div>'
    );
  }

  $('#registerBtn').on('click', function () {
    const name             = $('#name').val().trim();
    const email            = $('#email').val().trim();
    const password         = $('#password').val();
    const confirm_password = $('#confirm_password').val();

    if (!name || !email || !password || !confirm_password) {
      showAlert('warning', 'Please fill in all fields.'); return;
    }
    if (password.length < 6) {
      showAlert('warning', 'Password must be at least 6 characters.'); return;
    }
    if (password !== confirm_password) {
      showAlert('danger', 'Passwords do not match.'); return;
    }

    const $btn = $(this);
    $btn.text('Creating account…').addClass('loading');

    $.ajax({
      url: 'php/register.php',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ name, email, password }),
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          showAlert('success', 'Account created! Redirecting to login…');
          setTimeout(() => { window.location.href = 'login.html'; }, 1400);
        } else {
          showAlert('danger', response.message || 'Registration failed.');
        }
      },
      error: function (xhr) {
        const res = xhr.responseJSON;
        showAlert('danger', (res && res.message) ? res.message : 'Server error. Please try again.');
      },
      complete: function () {
        $btn.text('Create Account').removeClass('loading');
      }
    });
  });

});

/* login.js */
$(document).ready(function () {

  if (localStorage.getItem('session_token')) {
    window.location.href = 'profile.html';
  }

  function showAlert(type, message) {
    const icons = { success: '✓', danger: '✕', warning: '⚠' };
    $('#alert-box').html(
      '<div class="alert-custom alert-' + type + '">' +
        '<span class="alert-icon">' + (icons[type] || '•') + '</span>' +
        '<span>' + message + '</span>' +
      '</div>'
    );
  }

  $('#loginBtn').on('click', function () {
    const email    = $('#email').val().trim();
    const password = $('#password').val();

    if (!email || !password) {
      showAlert('warning', 'Please enter your email and password.'); return;
    }

    const $btn = $(this);
    $btn.text('Signing in…').addClass('loading');

    $.ajax({
      url: 'php/login.php',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({ email, password }),
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          localStorage.setItem('session_token', response.session_token);
          localStorage.setItem('user_id',       response.user_id);
          localStorage.setItem('user_name',     response.name);
          localStorage.setItem('user_email',    response.email);
          showAlert('success', 'Welcome back! Redirecting…');
          setTimeout(() => { window.location.href = 'profile.html'; }, 1000);
        } else {
          showAlert('danger', response.message || 'Invalid credentials.');
        }
      },
      error: function (xhr) {
        const res = xhr.responseJSON;
        showAlert('danger', (res && res.message) ? res.message : 'Server error. Please try again.');
      },
      complete: function () {
        $btn.text('Sign In').removeClass('loading');
      }
    });
  });

});

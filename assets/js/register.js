$(function () {
  const MAX_SIZE = 2 * 1024 * 1024; // 2 MB
  const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png'];

  // Show / hide the certificate field
  function toggleCertificat() {
    const isStudent = $('#categorie').val() === 'Student';
    $('#certificat-group').toggle(isStudent);
    $('#certificat').prop('required', isStudent);
    if (!isStudent) $('#certificat').val('');
  }
  $('#categorie').on('change', toggleCertificat);
  toggleCertificat();

  // Helpers
  function showError($el, msg) {
    $el.addClass('field-error');
    const $target = $el.is(':checkbox') ? $el.closest('label') : $el;
    $target.after('<span class="error-msg">' + msg + '</span>');
  }
  function clearErrors() {
    $('.error-msg').remove();
    $('.field-error').removeClass('field-error');
    $('#form-errors').empty();
  }

  // Validation on submit
  $('#register-form').on('submit', function (e) {
    clearErrors();
    let ok = true;
    const fail = ($el, msg) => { showError($el, msg); ok = false; };

    ['#nom', '#prenom', '#organisation'].forEach(function (id) {
      if ($(id).val().trim().length < 2) fail($(id), 'This field is required (min 2 characters).');
    });

    const email = $('#email').val().trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) fail($('#email'), 'Please enter a valid email address.');

    if (!/^[0-9+\s().-]{8,15}$/.test($('#phone').val().trim()))
      fail($('#phone'), 'Please enter a valid phone number (8-15 digits).');

    if (!$('#categorie').val()) fail($('#categorie'), 'Please select a category.');

    if ($('#categorie').val() === 'Student') {
      const file = $('#certificat')[0].files[0];
      if (!file) {
        fail($('#certificat'), 'Student certificate is required.');
      } else {
        const ext = file.name.split('.').pop().toLowerCase();
        if (!ALLOWED_EXT.includes(ext)) fail($('#certificat'), 'Only PDF, JPG or PNG files are allowed.');
        else if (file.size > MAX_SIZE) fail($('#certificat'), 'File is too large (max 2 MB).');
      }
    }

    if ($('input[name="sessions[]"]:checked').length === 0) {
      $('#sessions-group').after('<span class="error-msg">Please select at least one session.</span>');
      ok = false;
    }

    if (!$('#terms').is(':checked')) fail($('#terms'), 'You must accept the terms and conditions.');

    if (!ok) {
      e.preventDefault();
      $('#form-errors').text('Please fix the errors above.');
      $('.field-error').first().focus();
    }
  });

  // Remove the red border when the user starts fixing a field
  $('#register-form').on('input change', '.field-error', function () {
    $(this).removeClass('field-error').next('.error-msg').remove();
  });
  
  $('#sessions-group').on('change', 'input', function () {
  $('#sessions-group').next('.error-msg').remove();
});
});
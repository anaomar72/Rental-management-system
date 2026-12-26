// Friendly checks while filling in a form.
// PHP checks everything again, because a visitor can switch JavaScript off.
//
// The rules are written in the HTML: required, pattern, data-same-as.
// The text to show is in data-message.

document.querySelectorAll('form[data-check]').forEach((form) => {
  form.noValidate = true; // use the design's messages, not the browser's pop-ups
  const fields = form.querySelectorAll('[data-message]');
  const button = form.querySelector('button[type="submit"]');
  const buttonText = button.querySelector('[data-button-text]');
  const normalText = buttonText.textContent;

  function isValid(field) {
    const partner = form.elements[field.dataset.sameAs];
    return field.validity.valid && (!partner || field.value === partner.value);
  }

  function showResult(field) {
    const valid = isValid(field);
    const message = document.getElementById(field.id + '-message');
    field.setAttribute('aria-invalid', String(!valid));
    message.querySelector('[data-error]').hidden = valid;
    message.querySelector('[data-hint]').hidden = !valid;
    if (!valid) message.querySelector('[data-error-text]').textContent = field.dataset.message;
    return valid;
  }

  fields.forEach((field) => {
    // Check when leaving a field, then keep checking while the mistake is being fixed.
    field.addEventListener('blur', () => { if (field.value !== '') showResult(field); });
    field.addEventListener('input', () => {
      if (field.getAttribute('aria-invalid') === 'true') showResult(field);
    });
  });

  form.addEventListener('submit', (event) => {
    const wrong = [...fields].filter((field) => !showResult(field));

    if (wrong.length > 0) {
      event.preventDefault();
      wrong[0].focus();
      const alertBox = document.querySelector('[data-form-alert]');
      if (alertBox && form.dataset.check) {
        alertBox.querySelector('[data-form-alert-text]').textContent = form.dataset.check;
        alertBox.hidden = false;
      }
      return;
    }

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.querySelector('.spin').hidden = false;
    buttonText.textContent = buttonText.dataset.busyText;
  });

  // The Reset button. After a mistake, PHP sends the form back with the old answers in it, and a
  // normal reset would return to those. So we empty the fields and remove the messages ourselves.
  form.addEventListener('reset', () => setTimeout(() => {
    form.querySelectorAll('.fld').forEach((field) => {
      if (field.tagName === 'SELECT') field.selectedIndex = 0;
      else field.value = '';
    });
    fields.forEach((field) => {
      const message = document.getElementById(field.id + '-message');
      field.setAttribute('aria-invalid', 'false');
      message.querySelector('[data-error]').hidden = true;
      message.querySelector('[data-hint]').hidden = false;
    });
    const alertBox = document.querySelector('[data-form-alert]');
    if (alertBox) alertBox.hidden = true;
    form.querySelector('[data-picture-input]')?.dispatchEvent(new Event('change'));
  }));

  // If the visitor comes back with the Back button, make the form usable again.
  // property-form.js also asks for it, when the server found a mistake.
  function readyAgain() {
    button.disabled = false;
    button.setAttribute('aria-busy', 'false');
    button.querySelector('.spin').hidden = true;
    buttonText.textContent = normalText;
  }
  window.addEventListener('pageshow', readyAgain);
  $(form).on('ready-again', readyAgain);
});

// Profile picture: check it and show it in the circle.
const pictureInput = document.querySelector('[data-picture-input]');
if (pictureInput) {
  const circle = document.querySelector('[data-picture-circle]');
  const text = document.querySelector('[data-picture-text]');
  const emptyCircle = circle.innerHTML;
  const emptyText = text.textContent;

  pictureInput.addEventListener('change', () => {
    const file = pictureInput.files[0];
    const allowed = file && ['image/jpeg', 'image/png'].includes(file.type) && file.size <= 2 * 1024 * 1024;

    circle.innerHTML = emptyCircle;
    text.textContent = emptyText;
    if (!file) return;

    if (!allowed) {
      pictureInput.value = '';
      text.textContent = 'Choose a JPG or PNG, up to 2 MB';
      return;
    }

    const image = document.createElement('img');
    image.src = URL.createObjectURL(file);
    image.alt = '';
    image.style.cssText = 'width:100%;height:100%;object-fit:cover;border-radius:50%';
    circle.replaceChildren(image);
    text.textContent = file.name;
  });
}

// The live listing preview and the photo previews on the Add and Edit Property pages.
const form = document.querySelector('[data-property-form]');
const preview = document.querySelector('[data-preview]');

// 1. Copy what is typed into the preview card.
const factUnits = { bedrooms: 'bed', bathrooms: 'bath', floor_area: 'm²' };

form.addEventListener('input', (event) => {
  const { name } = event.target;
  // A list of places has a number as its value, so the preview shows the chosen name instead.
  const value = event.target.dataset.place && event.target.value ? event.target.selectedOptions[0].text : event.target.value;
  const text = preview.querySelector(`[data-preview-text="${name}"]`);
  if (text) text.textContent = value.trim() || text.dataset.empty;
  if (factUnits[name]) preview.querySelector(`[data-fact="${name}"]`).textContent = `${value || 0} ${factUnits[name]}`;
});

// 2. Photos
const photoInput = form.querySelector('[data-photo-input]');
const photoButton = form.querySelector('[data-photo-button]');
const photoError = form.querySelector('[data-photo-error]');
const previewPhoto = preview.querySelector('[data-preview-photo]');
let newPhotos = [];

// Show the photo that will become the cover, using the same rule as PHP.
function updateCover() {
  const kept = [...form.querySelectorAll('[name="cover"]')].filter(
    (radio) => !radio.closest('figure').querySelector('[name="remove_photos[]"]').checked
  );
  const chosen = kept.find((radio) => radio.checked) || kept[0];
  const source = chosen ? chosen.dataset.photo : newPhotos[0]?.src;
  previewPhoto.hidden = !source;
  if (source) previewPhoto.src = source;
}

photoInput.addEventListener('change', () => {
  newPhotos.forEach((image) => {
    URL.revokeObjectURL(image.src);
    image.closest('figure').remove();
  });
  newPhotos = [];

  const files = [...photoInput.files];
  const maxMegabytes = Number(photoInput.dataset.maxMegabytes);
  const wrong = files.some(
    (file) => !['image/jpeg', 'image/png'].includes(file.type) || file.size > maxMegabytes * 1024 * 1024
  );
  photoError.hidden = !wrong;

  if (wrong) {
    photoError.querySelector('span').textContent = `Choose JPG or PNG photos, up to ${maxMegabytes} MB each.`;
    photoInput.value = '';
  } else {
    files.forEach((file) => {
      const figure = document.createElement('figure');
      figure.style.cssText = 'margin:0;flex:1 1 130px;max-width:220px;position:relative';
      const image = document.createElement('img');
      image.src = URL.createObjectURL(file);
      image.alt = 'New photo';
      image.style.cssText = 'display:block;width:100%;height:112px;border-radius:7px;object-fit:cover';
      const caption = document.createElement('figcaption');
      caption.textContent = 'New photo';
      caption.style.cssText = 'margin-top:7px;font-size:13px;color:#586374';
      figure.append(image, caption);
      photoButton.before(figure);
      newPhotos.push(image);
    });
  }
  updateCover();
});

form.addEventListener('change', (event) => {
  if (['cover', 'remove_photos[]'].includes(event.target.name)) updateCover();
});

// 3. Save with AJAX. The page stays open, so after a mistake the chosen photos are still there.
$(form).on('submit', (event) => {
  if (event.isDefaultPrevented()) return; // forms.js found a mistake
  event.preventDefault();

  const data = new FormData(form); // all the boxes and the photos
  const id = $(form).data('property-form');
  if (id) data.append('_method', 'PUT'); // see the explanation in api/properties.php

  $.ajax({
    url: id ? `${api.url}?id=${id}` : api.url,
    method: 'POST',
    headers: api.headers,
    data,
    processData: false, // jQuery must send the photos unchanged
    contentType: false,
    dataType: 'json',
    success(response) {
      showMessageOnNextPage(response.message);
      window.location = $(form).data('list-page');
    },
    error(xhr) {
      showMessage('error', failureText(xhr));
      showErrors(xhr.responseJSON?.errors || {});
      $(form).trigger('ready-again');
    },
  });
});

// Shows each message of the server beside its own box.
function showErrors(errors) {
  $.each(errors, (name, text) => {
    if (name === 'photos') {
      $(photoError).prop('hidden', false).find('span').text(text);
      return;
    }
    const message = $(`#field-${name}-message`);
    $(`#field-${name}`).attr('aria-invalid', 'true');
    message.find('[data-hint]').prop('hidden', true);
    message.find('[data-error]').prop('hidden', false).find('[data-error-text]').text(text);
  });
  $(form).find('[aria-invalid="true"]').first().trigger('focus');
}

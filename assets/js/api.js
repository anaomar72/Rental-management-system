// jQuery code that talks to our API (api/properties.php) with AJAX.
// The address of the API and the security code are written on <body> by includes/head.php.
const api = {
  url: $('body').data('api'),
  headers: { 'X-CSRF-Token': $('body').data('csrf') },
};

// Shows a message at the bottom right for 6 seconds. type is 'success' or 'error'.
function showMessage(type, text) {
  $('[data-toast]').remove();
  const message = $($('#toast-template').html());
  message.find('[data-toast-text]').text(text); // .text() keeps harmful HTML from running
  message.find('[data-toast-icon]').not(`[data-toast-icon="${type}"]`).remove();
  message.appendTo('body');
  setTimeout(() => message.remove(), 6000);
}

// Keeps a message for the next page, for example after saving a property.
function showMessageOnNextPage(text) {
  sessionStorage.setItem('message', text);
}

const waitingMessage = sessionStorage.getItem('message');
if (waitingMessage) {
  sessionStorage.removeItem('message');
  showMessage('success', waitingMessage);
}

// Finds the right words when a request fails. Somebody who is signed out goes to the sign in page.
function failureText(xhr) {
  if (xhr.status === 401) window.location = $('body').data('login');
  return xhr.responseJSON?.message || 'The server did not answer. Please try again.';
}

// Delete a property without loading the whole page again.
$(document).on('submit', 'form[action$="actions/property-delete.php"]', function (event) {
  event.preventDefault();
  const form = $(this);
  const button = form.find('[type="submit"]').prop('disabled', true);

  $.ajax({
    url: `${api.url}?id=${form.find('[name="id"]').val()}`,
    method: 'DELETE',
    headers: api.headers,
    dataType: 'json',
    success(response) {
      if ($('[data-refresh="list"]').length === 0) {
        // The admin dashboard has many numbers that change too, so there we load the page again.
        showMessageOnNextPage(response.message);
        window.location.reload();
        return;
      }
      showMessage('success', response.message);
      refreshLists();
    },
    error(xhr) {
      showMessage('error', failureText(xhr));
    },
    complete() {
      form.closest('dialog')[0].close();
      button.prop('disabled', false);
    },
  });
});

// Gets this page again in the background and replaces only the parts marked with data-refresh:
// the list and the numbers beside it.
function refreshLists() {
  $.get(window.location.href, (html) => {
    const newPage = $('<div>').append($.parseHTML(html));
    $('[data-refresh]').each(function () {
      $(this).replaceWith(newPage.find(`[data-refresh="${$(this).data('refresh')}"]`));
    });
  });
}

// Shared behaviour for every page.

// 1. Sidebar: collapse or expand it, and remember the choice on the next page.
const app = document.querySelector('.app');
const sidebarButton = document.getElementById('sidebar-toggle');

function setSidebar(collapsed) {
  app.classList.toggle('is-collapsed', collapsed);
  sidebarButton.setAttribute('aria-expanded', String(!collapsed));
}

if (app && sidebarButton) {
  setSidebar(localStorage.getItem('sidebarCollapsed') === 'yes');

  sidebarButton.addEventListener('click', () => {
    const collapsed = !app.classList.contains('is-collapsed');
    setSidebar(collapsed);
    localStorage.setItem('sidebarCollapsed', collapsed ? 'yes' : 'no');
  });
}

// 2. Drop-down menus: notifications and profile. Only one is open at a time.
const menuButtons = document.querySelectorAll('[data-menu-button]');

function setMenu(button, open) {
  document.getElementById(button.dataset.menuButton).hidden = !open;
  button.setAttribute('aria-expanded', String(open));
}

menuButtons.forEach((button) => {
  button.addEventListener('click', () => {
    const willOpen = button.getAttribute('aria-expanded') !== 'true';
    menuButtons.forEach((other) => setMenu(other, other === button && willOpen));
  });
});

// Close the open menu after a click outside it.
document.addEventListener('click', (event) => {
  menuButtons.forEach((button) => {
    if (!button.parentElement.contains(event.target)) setMenu(button, false);
  });
});

// Close it after choosing a link to a place on the same page.
menuButtons.forEach((button) => {
  document.getElementById(button.dataset.menuButton).addEventListener('click', (event) => {
    if (event.target.closest('a')) setMenu(button, false);
  });
});

// Close the open menu with the Escape key.
document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  menuButtons.forEach((button) => {
    if (button.getAttribute('aria-expanded') === 'true') {
      setMenu(button, false);
      button.focus();
    }
  });
});

// 3. One-time messages at the bottom right disappear after 6 seconds.
const toast = document.querySelector('[data-toast]');
if (toast) setTimeout(() => toast.remove(), 6000);

// 4. Pop-up questions, such as "Delete this property?".
// A button with data-open-dialog="some-id" opens <dialog id="some-id">.
// Its data-fill-title, data-fill-id and so on go into the matching data-fill places.
// We listen on the whole page, because api.js can replace a list and its buttons.
$(document).on('click', '[data-open-dialog]', (event) => {
  const button = event.currentTarget;
  const dialog = document.getElementById(button.dataset.openDialog);
  dialog.querySelectorAll('[data-fill]').forEach((place) => {
    const text = button.getAttribute(`data-fill-${place.dataset.fill}`) || '';
    if (place.tagName === 'INPUT') place.value = text;
    else place.textContent = text;
  });
  dialog.showModal();
});

document.querySelectorAll('[data-close-dialog]').forEach((button) => {
  button.addEventListener('click', () => button.closest('dialog').close());
});

// 5. Filter bars search again as soon as a list is changed.
document.querySelectorAll('[data-auto-submit] select').forEach((list) => {
  list.addEventListener('change', () => list.form.requestSubmit());
});

// 6. Photo gallery on Property Details: click a small photo to see it large.
document.querySelectorAll('[data-gallery]').forEach((gallery) => {
  const mainPhoto = gallery.querySelector('[data-gallery-main]');
  const thumbnails = gallery.querySelectorAll('[data-gallery-photo]');

  thumbnails.forEach((thumbnail) => {
    thumbnail.addEventListener('click', () => {
      mainPhoto.src = thumbnail.dataset.galleryPhoto;
      mainPhoto.alt = thumbnail.dataset.caption;
      thumbnails.forEach((other) => other.setAttribute('aria-pressed', String(other === thumbnail)));
    });
  });
});

// 7. The print button on the Reports page. The browser's print window can also save a PDF.
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

// 8. The "still working" signal. The server signs people out after 5 minutes without activity, but it
// cannot see typing. While someone types or clicks, we tell it, at most once a minute.
// Without typing or clicking nothing is sent, so an unused page still expires.
if (app) {
  let lastSignal = Date.now();
  const stillWorking = () => {
    if (Date.now() - lastSignal < 60 * 1000) return;
    lastSignal = Date.now();
    // One second later, so a form that was just sent always arrives first.
    setTimeout(() => fetch(app.dataset.keepAlive, { method: 'POST' }).catch(() => {}), 1000);
  };
  ['input', 'keydown', 'click'].forEach((name) => document.addEventListener(name, stillWorking));
}

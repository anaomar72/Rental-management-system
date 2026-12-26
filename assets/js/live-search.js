// Live search on Browse Homes. It asks the API for homes and shows them without loading the page again.
// Without JavaScript the Search button still works in the normal way.
$(function () {
  const form = $('[data-live-search]');
  const results = $('[data-results]');
  let timer;
  let request;

  function search(page) {
    clearTimeout(timer);
    if (request) request.abort(); // an older, slower answer must not replace a newer one

    const choices = `${form.serialize()}&page=${page}`;
    results.css('opacity', 0.5).attr('aria-busy', 'true');

    request = $.ajax({
      url: api.url,
      method: 'GET',
      data: choices,
      dataType: 'json',
      success(response) {
        // After a change in the search, the old page number can be too high.
        const lastPage = Math.max(1, Math.ceil(response.total / response.per_page));
        if (page > lastPage) {
          search(lastPage);
          return;
        }
        $('[data-count]').text(response.message);
        $('[data-homes]').html(response.data.map(homeCard)).prop('hidden', response.total === 0);
        $('[data-no-homes]').prop('hidden', response.total > 0);
        showPages(page, lastPage, response);
        history.replaceState(null, '', `?${choices}`); // so that reload and Back keep the search
      },
      error(xhr, reason) {
        if (reason !== 'abort') showMessage('error', failureText(xhr));
      },
      complete(xhr, reason) {
        if (reason !== 'abort') results.css('opacity', '').attr('aria-busy', 'false');
      },
    });
  }

  // Copies the empty card of the page and fills it with one home. .text() keeps harmful HTML from running.
  function homeCard(home) {
    const card = $($('#home-card').html().trim());
    card.find('[data-card="link"]').attr('href', home.link);
    card.find('[data-card="photo"]').attr({ src: home.photo, alt: `${home.title}, exterior` }).parent().attr('aria-label', home.title);
    card.find('h3 a').text(home.title);
    card.find('[data-card="rent"]').text(`$${home.rent.toLocaleString('en-US', { maximumFractionDigits: 0 })}`);
    card.find('[data-card="place"]').text([home.area, home.district].filter(Boolean).join(', '));
    card.find('[data-fact="bedrooms"]').text(`${home.bedrooms} bed`);
    card.find('[data-fact="bathrooms"]').text(`${home.bathrooms} bath`);
    card.find('[data-fact="floor_area"]').text(`${home.floor_area} m²`);
    return card;
  }

  // The page numbers. They copy the look of the page numbers that PHP makes.
  function showPages(page, lastPage, response) {
    const box = $('[data-pages]').empty();
    if (lastPage === 1) return;

    const pages = $($('#pages-template').html().trim());
    const links = pages.find('nav a');
    const address = (number) => `?${form.serialize()}&page=${number}`;
    const first = (page - 1) * response.per_page + 1;
    pages.children('span').text(`Showing ${first} to ${first + response.data.length - 1} of ${response.total}`);
    links.first().attr('href', address(Math.max(1, page - 1)));
    links.last().attr('href', address(Math.min(lastPage, page + 1)));

    // links: previous, the current page (navy), another page (white), next
    for (let number = Math.max(1, page - 2); number <= Math.min(lastPage, page + 2); number++) {
      links.eq(number === page ? 1 : 2).clone().attr('href', address(number)).text(number).insertBefore(links.last());
    }
    links.eq(1).remove();
    links.eq(2).remove();
    box.append(pages);
  }

  form.on('submit', (event) => {
    event.preventDefault();
    search(1);
  });
  form.on('change', 'select', () => search(1));

  // While typing we wait 300 ms, so we do not send a request for every letter (debounce).
  form.on('input', '[name="q"]', () => {
    clearTimeout(timer);
    timer = setTimeout(() => search(1), 300);
  });

  results.on('click', '[data-pages] a', function (event) {
    event.preventDefault();
    search(Number(new URL(this.href).searchParams.get('page')));
    form[0].scrollIntoView();
  });
});

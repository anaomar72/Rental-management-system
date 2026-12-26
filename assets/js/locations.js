// Location lists: Country, Region, City and District.
// Each list only shows the places that belong to the choice before it.
// PHP checks this again, because a visitor can switch JavaScript off.

document.querySelectorAll('form').forEach((form) => {
  const lists = ['country', 'region', 'city', 'district']
    .map((name) => form.querySelector(`[data-place="${name}"]`))
    .filter(Boolean);
  const allOptions = lists.map((list) => [...list.options]);

  function update() {
    lists.forEach((list, index) => {
      if (index === 0) return;
      const parent = lists[index - 1].value;
      const chosen = list.value;
      // The first line, such as "Choose a district", has no data-parent and always stays.
      list.replaceChildren(
        ...allOptions[index].filter((option) => !option.dataset.parent || !parent || option.dataset.parent === parent)
      );
      list.value = chosen;
      if (list.selectedIndex === -1) list.selectedIndex = 0;
    });
  }

  if (lists.length < 2) return;
  lists.forEach((list) => list.addEventListener('change', update));
  // forms.js empties the boxes just after a reset, so we wait a moment longer than it does.
  form.addEventListener('reset', () => setTimeout(() => setTimeout(update)));
  update();
});

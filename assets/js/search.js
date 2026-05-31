document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.search-filters');
  const keyword = form ? form.querySelector('input[name="q"]') : null;
  const filters = form ? form.querySelectorAll('select, input[type="date"], input[name="tag"]') : [];

  if (!form || !keyword) return;

  let timer;
  keyword.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => form.requestSubmit(), 300);
  });

  filters.forEach((field) => {
    if (field === keyword) {
      return;
    }

    field.addEventListener('change', () => form.requestSubmit());
  });
});
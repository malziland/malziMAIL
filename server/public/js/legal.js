// Legal pages: the overview is open next to the text and folded above it on narrow screens.
const overview = document.querySelector('.legal-toc details');
const wide = matchMedia('(min-width: 900px)');

const adapt = () => { overview.open = wide.matches; };
adapt();
wide.addEventListener('change', adapt);
overview.addEventListener('click', (event) => {
  if (event.target.closest('a') && !wide.matches) overview.open = false;
});

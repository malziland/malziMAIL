// Light/dark switch on every page. The choice is kept in this browser; the small
// snippet in the page head applies it before the first paint.
document.addEventListener('click', (event) => {
  if (!event.target.closest('[data-action="toggle-theme"]')) return;
  const root = document.documentElement;
  const isDark = root.getAttribute('data-theme') !== 'dark';
  if (isDark) root.setAttribute('data-theme', 'dark');
  else root.removeAttribute('data-theme');
  try { localStorage.setItem('ml_theme', isDark ? 'dark' : 'light'); } catch { /* not remembered */ }
});

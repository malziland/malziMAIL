<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive,nosnippet">
<meta name="theme-color" content="#f9f7f4">
<title><?= $e($title) ?></title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/shell.css">
<?= file_get_contents(__DIR__ . '/theme-init.html') ?>

</head>
<body>
<header class="topbar">
  <div class="topbar__inner">
    <a class="brand" href="<?= $e($home) ?>"><span class="brand__mark">malziMAIL</span></a>
    <div class="topbar__actions">
      <button class="theme-toggle" type="button" data-action="toggle-theme" aria-label="Farbschema wechseln" title="Hell/Dunkel umschalten">
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>
      </button>
    </div>
  </div>
</header>
<main class="shell <?= $isLegal ? 'shell--legal' : '' ?>">
<?= $content ?>

</main>
<div class="brand-watermark" aria-hidden="true">
  <img class="wm-light" src="/img/brand/malziland-m-petrol.png" alt="">
  <img class="wm-dark" src="/img/brand/malziland-m-white.png" alt="">
</div>
<footer class="footer">
  <div class="footer__inner">
    <span>&copy; 2027 malziMAIL, powered by malziland</span>
    <nav class="footer__links" aria-label="Rechtliches">
      <a href="/impressum">Impressum</a>
      <a href="/datenschutz">Datenschutz</a>
      <a href="/nutzungsbedingungen">AGB</a>
    </nav>
  </div>
</footer>
<script src="/theme.js"></script>
<script type="module" src="/js/admin.js"></script>
</body>
</html>

<a class="back-link" href="/"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>Zur Startseite</a>
<?php if ($entries === []) : ?>
<article class="legal"><?= $text ?></article>
<?php else : ?>
<div class="legal-layout">
  <nav class="legal-toc" aria-label="Inhalt">
    <details>
      <summary>Inhalt</summary>
      <ul>
        <?php foreach ($entries as $id => $heading) : ?>
        <li><a href="#<?= $e($id) ?>"><?= $e($heading) ?></a></li>
        <?php endforeach ?>
      </ul>
    </details>
  </nav>
  <article class="legal"><?= $text ?></article>
</div>
<script type="module" src="/js/legal.js"></script>
<?php endif ?>

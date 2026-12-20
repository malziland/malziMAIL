<h1>Dienst einrichten</h1>
<p class="muted">Schritt <?= $e($step) ?> von 4 · <?= $e($stepTitle) ?></p>
<?php if ($error !== '') : ?>
<div class="card alert-danger" role="alert">
  <p class="alert-danger__text"><strong>Das hat noch nicht geklappt.</strong> <?= $e($error) ?></p>
</div>
<?php endif ?>

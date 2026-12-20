<?= $include('admin/back-link') ?>
<h1><?= $e($title) ?></h1>
<?php if ($error !== '') : ?>
<div class="card alert-danger" role="alert"><p class="alert-danger__text"><strong>Nicht gespeichert, es bleibt alles beim Alten.</strong> <?= $e($error) ?></p></div>
<?php endif ?>

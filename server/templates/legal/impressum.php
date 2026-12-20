<h1>Impressum</h1>
<p class="legal__subtitle"><?= $e($c['serviceName']) ?></p>

<section>
  <h2>Anbieter</h2>
  <p><strong><?= $e($c['name']) ?></strong><br>
    <?php if ($c['name'] !== $c['owner']) : ?><?= $e($c['role']) ?>: <?= $e($c['owner']) ?><br><?php endif ?>
    <?= $e($c['place']) ?><br>
    <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a></p>
</section>
<?php if ($c['extra'] !== '') : ?>
<section>
  <h2>Unternehmen</h2>
  <dl class="kvp">
    <?php foreach (array_filter(array_map(trim(...), explode("\n", $c['extra']))) as $line) : ?>
    <?php [$label, $value] = [...explode(': ', $line, 2), '']; ?>
    <?php if ($value !== '') : ?><dt><?= $e($label) ?></dt><dd><?= $e($value) ?></dd><?php else : ?><dd class="kvp__wide"><?= $e($line) ?></dd><?php endif ?>

    <?php endforeach ?>
  </dl>
</section>
<?php endif ?>

<section>
  <h2>Zweck dieses Online-Angebots</h2>
  <p>Bereitstellung und Betrieb von <?= $e($c['serviceName']) ?> – temporäre E-Mail-Adressen und Zugänge für Workshops und Schulungen.</p>
</section>

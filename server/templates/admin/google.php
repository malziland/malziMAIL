<?= $include('admin/settings-head') ?>
<p>Mit diesem Zugang legt malziMAIL die Wegwerf-Konten an und löscht sie wieder. Hat sich etwas geändert, überschreibe es hier. Sonst musst du nichts tun.</p>
<div class="card">
  <form method="POST" action="/admin/google">
    <?= $include('fields/google-access') ?>
    <?= $fields::label('sa-key', 'Schlüsseldatei', 'Nur auswählen, wenn du eine neue hast. Leer bleibt die bisherige. Ihr Name endet auf <code>.json</code>.', true) ?>
    <?= $include('fields/google-key') ?>
    <p class="form-actions--row"><button class="btn btn--primary" type="submit">Prüfen und speichern</button><a href="/admin" class="link-muted">Abbrechen</a></p>
  </form>
  <p class="muted muted-note">malziMAIL probiert die Verbindung zuerst aus. Klappt sie nicht, wird nichts geändert. Dabei entsteht kein Konto.</p>
</div>
<p class="muted"><a href="https://github.com/malziland/malziMAIL/blob/main/docs/google-einrichtung.md" target="_blank" rel="noopener">Anleitung: Google einrichten</a></p>

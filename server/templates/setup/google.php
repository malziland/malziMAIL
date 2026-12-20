<?= $include('setup/head') ?>
<div class="card setup-info">
  <p class="setup-info__title">Wozu dieser Schritt?</p>
  <p class="setup-info__text">malziMAIL legt für jede teilnehmende Person automatisch ein Wegwerf-Konto bei Google an, zum Beispiel für Gemini und NotebookLM, und löscht es nach dem Workshop wieder. Dafür braucht es einmalig die Erlaubnis deines Google-Bereichs. Ohne diesen Zugang funktioniert der Dienst nicht.</p>
  <p class="setup-info__title">Das brauchst du vorher</p>
  <p class="setup-info__text">Einen eigenen Google-Bereich mit deiner Domain, zum Beispiel mit dem kostenlosen <strong>Cloud Identity Free</strong>. Du meldest dich dort mit einem Admin-Konto wie <code>admin@deine-domain.at</code> an. Ein normales Gmail-Konto reicht nicht. Noch keiner da? Hier steht, wie du ihn anlegst: <a href="https://github.com/malziland/malziMAIL/blob/main/docs/google-einrichtung.md" target="_blank" rel="noopener">Anleitung zur Google-Einrichtung</a>.</p>
</div>
<div class="card">
  <h2 class="h2">So bekommst du die Schlüsseldatei</h2>
  <p class="muted">Arbeite die vier Punkte der Reihe nach ab. Die Links öffnen sich in einem neuen Tab, diese Seite bleibt offen. Melde dich überall mit deinem Google-Admin-Konto an.</p>
  <?= $include('guides/google') ?>
</div>
<div class="card">
  <form method="POST" action="/setup">
    <input type="hidden" name="step" value="4">
    <?= $include('fields/google-access') ?>
    <?= $fields::label('sa-key', 'Schlüsseldatei', 'Die Datei aus Punkt 3, ihr Name endet auf <code>.json</code>. Ziehe sie in das Feld oder klicke darauf und wähle sie aus.') ?>
    <?= $include('fields/google-key') ?>
    <p class="form-actions--row"><button class="btn btn--primary" type="submit">Google testen &amp; Einrichtung abschließen</button><?= $include('setup/back') ?></p>
  </form>
  <p class="muted muted-note">Beim Test wird nur gelesen, es entsteht kein Konto. Der Schlüssel wird verschlüsselt gespeichert und nie wieder angezeigt.</p>
</div>
<details class="card setup-help">
  <summary>Es klappt nicht?</summary>
  <ul>
    <li><strong>Google lehnt die Anmeldung ab:</strong> Meist fehlt Punkt 4, oder in der Client-ID steckt ein Tippfehler. Neue Freigaben wirken meist nach einigen Minuten, manchmal erst nach 24 Stunden.</li>
    <li><strong>Kein Zugriff auf die Konten:</strong> Prüfe Punkt 2. Die Schnittstelle muss im selben Projekt aktiviert sein, in dem das Dienstkonto liegt.</li>
    <li><strong>Google verweigert die Schlüsseldatei:</strong> Bei neuen Google-Bereichen ist das oft voreingestellt. So schaltest du es für dein Projekt frei: <a href="https://github.com/malziland/malziMAIL/blob/main/docs/google-einrichtung.md#google-verweigert-die-schlüsseldatei" target="_blank" rel="noopener">Anleitung</a>.</li>
  </ul>
</details>

<h1>Fertig eingerichtet</h1>
<p class="muted">Alle vier Schritte sind abgeschlossen.</p>
<div class="card statusbox is-ok"><p class="statusbox__title">✓ malziMAIL ist startklar</p></div>
<div class="card">
  <h2 class="h2">Geprüft</h2>
  <dl class="kvp">
    <?php foreach (['Datenbank', 'E-Mail-Postfach', 'Verschlüsselung', 'Google-Verbindung'] as $item) : ?>
    <dt><?= $e($item) ?></dt><dd><span class="gdot gdot--ok">✓ ok</span></dd>
    <?php endforeach ?>
  </dl>
</div>
<div class="card setup-info">
  <p class="setup-info__title">So geht es weiter</p>
  <ol class="setup-steps">
    <li>Öffne den Admin-Bereich und klicke auf <strong>„Workshop starten“</strong>. Du bekommst einen Workshop-Link und einen QR-Code für deine Teilnehmer:innen.</li>
    <li>Öffne den Workshop-Link selbst in einem privaten Browserfenster und schicke von deinem normalen Postfach eine <strong>Probe-Mail</strong> an die angezeigte Adresse. Sie sollte nach kurzer Zeit erscheinen.</li>
    <li>Klicke nach dem Workshop auf <strong>„Workshop stoppen“</strong>. Damit werden alle Mails und Google-Konten gelöscht.</li>
    <li>Lege <strong>Impressum, Datenschutz und AGB</strong> selbst an, bevor andere den Dienst benutzen. malziMAIL wird ohne Betreiberdaten ausgeliefert. Benenne dazu auf dem Webspace im Ordner <code>storage/legal</code> die Datei <code>angaben-vorlage.txt</code> in <code>angaben.txt</code> um und trage deine Angaben ein. Alles dazu steht in der <a href="https://github.com/malziland/malziMAIL/blob/main/docs/rechtstexte.md" target="_blank" rel="noopener">Anleitung zu den Rechtstexten</a>.</li>
    <li>Richte bei deinem Hoster einen täglichen Cronjob ein, der die Adresse <code>/cron</code> deiner Webseite aufruft. Ohne ihn bleiben abgelaufene Mails und Google-Konten so lange liegen, bis jemand die Seite besucht.</li>
    <li>Sichere die Datei <code>storage/config.php</code>. Ohne sie sind die gespeicherten Daten nicht mehr lesbar.</li>
  </ol>
  <p class="form-actions"><a class="btn btn--primary" href="/admin">Zum Admin-Bereich</a></p>
</div>
<p class="muted">Die Einrichtung hat sich gesperrt und kann von niemandem erneut aufgerufen werden.</p>

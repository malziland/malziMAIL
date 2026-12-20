<?= $include('setup/head') ?>
<?php $isReady = array_filter($problems) === []; ?>
<p>Willkommen! In vier Schritten ist dein malziMAIL startklar. Du brauchst dafür die Zugangsseite deines Webhosters und für den letzten Schritt ein Google-Konto als Administrator:in. Jeder Schritt wird sofort geprüft, du kannst also nichts kaputt machen.</p>
<div class="card <?= $isReady ? 'alert-accent' : 'alert-danger' ?>">
  <p class="<?= $isReady ? 'alert-accent__text' : 'alert-danger__text' ?>"><?= $isReady ? '✓ Dein Webspace ist geeignet' : 'Dein Webspace ist noch nicht bereit' ?></p>
  <dl class="kvp">
    <?php foreach ($problems as $name => $problem) : ?>
    <dt><?= $e($name) ?></dt>
    <dd><?php if ($problem === '') : ?><span class="gdot gdot--ok">✓ ok</span><?php else : ?><span class="gdot gdot--bad">● <?= $e($problem) ?></span><?php endif ?></dd>
    <?php endforeach ?>
  </dl>
</div>
<div class="card setup-info">
  <p class="setup-info__title">Wozu dieser Schritt?</p>
  <p class="setup-info__text">In der Datenbank merkt sich malziMAIL die vergebenen Adressen, die empfangenen Mails und deine Einstellungen.</p>
  <p class="setup-info__title">So gehst du vor</p>
  <ol class="setup-steps">
    <li>Melde dich bei deinem Webhoster an und öffne dort den Bereich <strong>Datenbanken</strong> (oft auch „MySQL“ oder „MariaDB“).</li>
    <li>Lege eine <strong>neue, leere Datenbank</strong> an. Das Passwort dafür denkst du dir dabei selbst aus. Notiere es, du brauchst es gleich.</li>
    <li>Danach zeigt dir der Hoster Server, Datenbank-Name und Benutzername an. Übertrage sie mit Kopieren und Einfügen in die Felder unten.</li>
  </ol>
</div>
<div class="card">
  <form method="POST" action="/setup">
    <?= $fields->input('host', 'Datenbank-Server', 'Heißt beim Hoster oft „Hostname“ oder „Host“. Er endet meist auf eine Internet-Adresse.', ['type' => 'text', 'placeholder' => 'z. B. db123456.hosting-data.io', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

    <?= $fields->input('name', 'Datenbank-Name', 'Der technische Name, nicht die Beschreibung, die du selbst vergeben hast.', ['type' => 'text', 'placeholder' => 'z. B. dbs123456', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

    <?= $fields->input('user', 'Benutzername der Datenbank', 'Nicht dein Login beim Hoster, sondern der Benutzer, der bei der Datenbank steht.', ['type' => 'text', 'placeholder' => 'z. B. dbu123456', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

    <?= $fields->input('password', 'Passwort der Datenbank', 'Das Passwort, das du beim Anlegen der Datenbank vergeben hast.', ['type' => 'password', 'autocomplete' => 'off']) ?>
    <p class="form-actions"><button class="btn btn--primary" type="submit">Verbindung testen &amp; weiter</button></p>
  </form>
  <p class="muted muted-note">Die Tabellen legt malziMAIL selbst an. Du musst in der Datenbank nichts vorbereiten.</p>
</div>
<details class="card setup-help">
  <summary>Es klappt nicht?</summary>
  <ul>
    <li><strong>Passwort vergessen:</strong> Beim Hoster kannst du für die Datenbank jederzeit ein neues Passwort setzen.</li>
    <li><strong>Server nicht erreichbar:</strong> Eine neue Datenbank ist manchmal erst nach einigen Minuten bereit. Warte kurz und drücke noch einmal auf den Knopf.</li>
    <li><strong>Leerzeichen:</strong> Beim Kopieren rutscht leicht ein Leerzeichen mit ins Passwort. Tippe es im Zweifel von Hand.</li>
  </ul>
</details>

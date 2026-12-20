<h1>Nutzungsbedingungen</h1>
<p class="legal__subtitle"><?= $e($c['serviceName']) ?> · Stand: <?= $e($c['legalDate']) ?></p>

<section>
  <h2>1. Geltungsbereich</h2>
  <p>Diese Nutzungsbedingungen gelten für die Nutzung von <strong><?= $e($c['serviceName']) ?></strong> (erreichbar unter <a href="<?= $e($c['site']) ?>"><?= $e(preg_replace('#^https?://#', '', $c['site'])) ?></a>), einem temporären Mail-Service für Bildungs-Workshops, betrieben von:</p>
  <div class="legal__highlight">
    <p><?= $e($c['name']) ?><br>
    <?php if ($c['name'] !== $c['owner']) : ?><?= $e($c['role']) ?>: <?= $e($c['owner']) ?><br><?php endif ?>

    <?= $e($c['place']) ?><br>
    <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a></p>
    <?php if ($c['extra'] !== '') : ?><p><?= nl2br($e($c['extra'])) ?></p><?php endif ?>
  </div>
  <p>Mit der Nutzung von <?= $e($c['serviceName']) ?> akzeptierst du diese Nutzungsbedingungen.</p>
</section>

<section>
  <h2>2. Was <?= $e($c['serviceName']) ?> ist – und was nicht</h2>
  <p><?= $e($c['serviceName']) ?> ist ein Werkzeug für Bildungs-Workshops, mit dem Teilnehmer:innen sich kurzzeitig bei externen Diensten registrieren können, ohne ihre echte Mail-Adresse preiszugeben.</p>
  <div class="legal__highlight">
    <ul>
      <li><?= $e($c['serviceName']) ?> ist <strong>kein öffentlicher Mail-Dienst</strong>. Zugang gibt es nur über den Workshop-Link. Alle Teilnehmer:innen eines Workshops verwenden denselben.</li>
      <li><?= $e($c['serviceName']) ?> ist <strong>kein zuverlässiges Mail-Postfach</strong>. Adressen laufen spätestens nach <?= $e($c['hours']) ?> Stunden ab, oft früher, sobald die Workshop-Leitung den Workshop beendet.</li>
      <li><?= $e($c['serviceName']) ?> ist <strong>nicht für sicherheitskritische Kommunikation</strong> geeignet (Passwort-Resets bei echten Konten, Banking, Behörden). Wer die Adresse und den Workshop-Link kennt, kann den Posteingang einsehen.</li>
      <li><?= $e($c['serviceName']) ?> bietet <strong>keine Verfügbarkeitsgarantie</strong>. Der Dienst kann jederzeit eingeschränkt, geändert oder eingestellt werden.</li>
    </ul>
  </div>
</section>

<section>
  <h2>3. Zielgruppe</h2>
  <p><?= $e($c['serviceName']) ?> richtet sich an Trainer:innen, Lehrkräfte und ihre Workshop-Teilnehmer:innen. Die Nutzung außerhalb dieses Kontextes ist nicht vorgesehen.</p>
  <p>Teilnehmer:innen unter 14 Jahren dürfen <?= $e($c['serviceName']) ?> nur verwenden, wenn die Workshop-Leitung vorher die Einwilligung der Erziehungsberechtigten eingeholt hat.<?php if ($c['google']) : ?> Auch dann dürfen sie nur die Mail-Adresse verwenden, nicht das Google-Konto.<?php endif ?></p>
  <?php if ($c['google']) : ?><p>Für die Google-Dienste gelten diese Altersgrenzen:</p>
  <ul>
    <li><strong>Gemini:</strong> ab 18 Jahren. Für Jüngere erlaubt Google Gemini nicht mit diesen Wegwerf-Konten.</li>
    <li><strong>NotebookLM:</strong> ab 14 Jahren in Österreich. Einzelne Funktionen gibt Google erst ab 18 Jahren frei.</li>
  </ul><?php endif ?>
</section>

<section>
  <h2>4. Erlaubte Nutzung</h2>
  <p>Du darfst <?= $e($c['serviceName']) ?> nutzen, um:</p>
  <ul>
    <li>im Rahmen eines Bildungs-Workshops eine temporäre Mail-Adresse für eine einzelne Registrierung zu erzeugen,</li>
    <li>die in den Posteingang eingehenden Bestätigungsmails zu lesen und enthaltene Bestätigungslinks zu öffnen,</li>
    <li>die Adresse innerhalb des aktiven Workshops zu verwenden, solange sie nicht abgelaufen ist<?= $c['google'] ? ',' : '.' ?></li>
    <?php if ($c['google']) : ?><li>dich mit dem zugehörigen Wegwerf-Google-Konto für Übungen im Workshop bei Google anzumelden. Dabei gelten die <a href="https://policies.google.com/terms?hl=de" target="_blank" rel="noopener">Nutzungsbedingungen von Google</a>.</li><?php endif ?>
  </ul>
</section>

<section>
  <h2>5. Verbotene Nutzung</h2>
  <p>Folgende Nutzungen sind ausdrücklich untersagt:</p>
  <ul>
    <li><strong>Illegale oder schädigende Zwecke:</strong> Nutzung für Spam, Phishing, Betrug, Identitätsmissbrauch oder zur Umgehung von Sicherheitsmaßnahmen Dritter.</li>
    <li><strong>Anmeldung bei sicherheitskritischen Diensten:</strong> Banking, Behörden, Krankenkassen, Versicherungen, alles was eine zuverlässige und dauerhaft erreichbare Mail-Adresse erfordert.</li>
    <li><strong>Massenregistrierungen:</strong> Automatisierte Erzeugung von Adressen zur Anlage zahlreicher Konten bei einem Dienst (Sockenpuppen, Fake-Accounts, Boost von Bewertungen, etc.).</li>
    <li><strong>Automatisierte Zugriffe:</strong> Bots, Scraper oder Massenanfragen.</li>
    <li><strong>Umgehung von Schutzmaßnahmen:</strong> Versuche, fremde Workshop-Links zu erraten oder andere technische Schutzmaßnahmen zu umgehen.</li>
    <li><strong>Weitergabe des Workshop-Links:</strong> Der Workshop-Link ist nur für die Teilnehmer:innen des Workshops bestimmt. Gib ihn nicht an andere weiter und veröffentliche ihn nicht.</li>
    <li><strong>Verkauf der Zugänge:</strong> Mail-Adressen<?php if ($c['google']) : ?>, Google-Konten<?php endif ?> und Workshop-Links dürfen nicht verkauft oder vermietet werden. Ein Workshop, in dem <?= $e($c['serviceName']) ?> verwendet wird, darf etwas kosten.</li>
  </ul>
</section>

<section>
  <h2>6. Datenverarbeitung</h2>
  <p>Die vollständige Beschreibung der Datenverarbeitung findest du in unserer <a href="/datenschutz">Datenschutzerklärung</a>. Zusammengefasst:</p>
  <ul>
    <li>Beendet die Workshop-Leitung den Workshop, werden alle Mails<?php if ($c['google']) : ?> und Google-Konten<?php endif ?> sofort gelöscht. Sonst enden sie nach höchstens <?= $e($c['hours']) ?> Stunden und werden beim nächsten Aufräumen gelöscht.</li>
    <li>Vergebene Adressen bleiben dauerhaft gespeichert, aber ohne Mails (nur Adresse, Zeitpunkte und Workshop-Link). So wird keine Adresse ein zweites Mal vergeben.</li>
    <li>Es gibt kein Tracking, keine Werbung, keinen Datenverkauf.</li>
    <li>Die Verarbeitung läuft auf dem Webhosting von <?= $e($c['host']) ?>.</li>
  </ul>
</section>

<section>
  <h2>7. Haftungsausschluss</h2>
  <ul>
    <li><strong>Keine Gewähr für Zustellung:</strong> Nicht alle externen Mail-Dienste akzeptieren Mails an temporäre Adressen. Wenn eine Bestätigungsmail vom Zieldienst nicht ankommt, kann das auch an dessen Spamfilter liegen.</li>
    <li><strong>Keine Garantie auf Vertraulichkeit:</strong> Wer die zugeteilte Adresse und den Workshop-Link kennt, kann den Posteingang aufrufen. Nutze die Adresse daher nur für unkritische Registrierungen.</li>
    <?php if ($c['google']) : ?><li><strong>Google-Konto mit einfachem Passwort:</strong> Das Passwort ist der Teil der Adresse vor dem @. Wer die Adresse kennt, kann sich damit bei Google anmelden, solange das Konto besteht. Speichere dort nichts Persönliches.</li><?php endif ?>
    <li><strong>Keine Verfügbarkeitsgarantie:</strong> <?= $e($c['serviceName']) ?> wird als kostenloser Service ohne Service-Level-Agreement bereitgestellt. Der Dienst kann jederzeit eingeschränkt, geändert oder eingestellt werden.</li>
    <li><strong>Keine Haftung für Missbrauch:</strong> Wer eine zugeteilte Adresse entgegen dieser Nutzungsbedingungen einsetzt, trägt die alleinige Verantwortung.</li>
    <li><strong>Technische Einschränkungen:</strong> Mails über 25&nbsp;MiB werden verworfen, sehr lange Mails gekürzt gespeichert. Angezeigt werden die neuesten 100 Mails. Bilder aus dem Internet werden in Mails nicht geladen. Mails, die Spamfilter auslösen, können verworfen werden.</li>
  </ul>
</section>

<section>
  <h2>8. Geistiges Eigentum</h2>
  <ul>
    <li>Das Design der Website ist urheberrechtlich geschützt.</li>
    <li>Empfangene Mails verbleiben im Eigentum des jeweiligen Absenders bzw. Empfängers im rechtlichen Sinne; der Betreiber erhebt keinen Anspruch auf deren Inhalte.</li>
  </ul>
</section>

<section>
  <h2>9. Workshops</h2>
  <p>Wer einen Workshop leitet, ist verpflichtet:</p>
  <ul>
    <li>den Workshop-Link nur an Teilnehmer:innen des jeweiligen Workshops weiterzugeben,</li>
    <li>die Teilnehmer:innen über den temporären Charakter der Adressen aufzuklären,</li>
    <li>bei Teilnehmer:innen unter 14 Jahren vorher die Einwilligung der Erziehungsberechtigten einzuholen<?php if ($c['google']) : ?> und darauf zu achten, dass sie nur die Mail-Adresse verwenden<?php endif ?>,</li>
    <?php if ($c['google']) : ?><li>auf die Altersgrenzen für Gemini und NotebookLM zu achten, zu erklären, wie Google mit Eingaben umgeht, und das Einverständnis der Teilnehmer:innen einzuholen, bevor sie diese Dienste verwenden,</li><?php endif ?>
    <li>den Workshop am Ende zu stoppen, damit alle Mails<?php if ($c['google']) : ?> und Google-Konten<?php endif ?> gelöscht werden, und ihn bei Verdacht auf Missbrauch sofort zu stoppen.</li>
  </ul>
</section>

<section>
  <h2>10. Änderungen der Nutzungsbedingungen</h2>
  <p>Der Betreiber behält sich vor, diese Nutzungsbedingungen jederzeit zu ändern. Änderungen werden auf dieser Seite veröffentlicht. Die fortgesetzte Nutzung von <?= $e($c['serviceName']) ?> nach einer Änderung gilt als Zustimmung zu den aktualisierten Bedingungen.</p>
</section>

<section>
  <h2>11. Anwendbares Recht und Gerichtsstand</h2>
  <p>Es gilt österreichisches Recht unter Ausschluss des UN-Kaufrechts. Für Verbraucher:innen gelten die zwingenden Bestimmungen des Konsumentenschutzgesetzes (KSchG) uneingeschränkt. Gerichtsstand ist, soweit gesetzlich zulässig, das sachlich zuständige Gericht am Sitz des Betreibers.</p>
</section>

<section>
  <h2>12. Kontakt</h2>
  <p>Bei Fragen zu diesen Nutzungsbedingungen:</p>
  <ul>
    <li>Allgemein: <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a></li>
    <li>Datenschutz: <a href="mailto:<?= $e($c['email']) ?>"><?= $e($c['email']) ?></a></li>
  </ul>
</section>

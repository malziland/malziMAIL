<?= $fields->input('domain', 'E-Mail-Domain', 'Der Teil nach dem @. Auf dieser Domain entstehen die Adressen deiner Teilnehmer:innen.', ['type' => 'text', 'placeholder' => 'deine-domain.at', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

<?= $fields->input('imap', 'Posteingangs-Server (IMAP)', 'Steht in der Hilfe deines Webhosters. Nur der Name, ohne „https://“ und ohne Zahl dahinter.', ['type' => 'text', 'placeholder' => 'z. B. imap.ionos.de', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

<?= $fields->input('user', 'Benutzername des Postfachs', 'Meist die vollständige Adresse des Postfachs, also auch mit dem Stern.', ['type' => 'text', 'placeholder' => 'z. B. *@deine-domain.at', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>


<?= $fields->input('subject', 'Google-Admin-Konto', 'Die Adresse, mit der du dich in der Google-Admin-Konsole anmeldest.', ['type' => 'text', 'placeholder' => 'admin@deine-domain.at', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>

<?= $fields->input('google_domain', 'Konto-Domain', 'Die Domain der Wegwerf-Konten. Sie muss dieselbe sein wie bei den Mails, so ist die Mail-Adresse zugleich der Google-Login. Sie muss auch in deinem Google-Bereich bestätigt sein.', ['type' => 'text', 'placeholder' => 'deine-domain.at', 'autocapitalize' => 'none', 'spellcheck' => 'false']) ?>


# AGENTS.md: rules for AI assistants

malziMAIL: disposable mailboxes plus throwaway Google accounts for workshops. PHP 8.5+ and MariaDB on ordinary web
hosting, no framework. One operator and one workshop per instance. UI and docs are German; code, comments and commits
are English (Conventional Commits).

## Commands

```bash
npm run check                              # ESLint, PHPStan (max), PHPCS, PHPUnit; needs the test MariaDB
npm run test:browser -- <empty folder>     # whole story in a real Chrome, incl. accessibility (axe-core)
scripts/paket.sh 1.0.0 <target folder>     # builds, checks and starts the release ZIP, from committed files only
scripts/geheimnisse.sh                     # searches every commit for secrets; needs gitleaks
```

## Rules

1. Never impair a running instance. No push, release or upload without the operator's explicit approval.
2. Never point the MX records of the mail domain to Google; that stops mail intake.
3. Secrets and personal data never enter the repository. `storage/` is ignored except the empty
   `legal/angaben-vorlage.txt`. The operator's `angaben.txt` never enters the repository or the ZIP.
4. Warnings count as errors. Never silence PHPStan with ignores or casts.
5. Limits: file 300 lines, function 50 lines, 4 parameters (`server/tests/Quality/CodeLimitsTest.php`).

## Architecture (`server/`)

- `public/index.php` → `App\Kernel` (routing) → `Setup`, `Admin`, `Participant`, `Legal`. SQL always with bound
  parameters.
- `Configuration\*Form` checks and saves settings; setup and admin share these forms and `templates/fields/`.
- Mail: `Mail\MailSync` collects from the catch-all mailbox while pages are open and on `/cron`. The IMAP client is our
  own, because the PHP extension is often missing.
- Templates escape every value with `$e()`. The CSP has no `unsafe-inline`; the only inline script is
  `templates/theme-init.html`, allowed by hash. Mail HTML is served by its own route with its own CSP, never `srcdoc`.
- Legal pages read `storage/legal/angaben.txt` (the renamed template, gaps while it is missing); a page file in the same folder replaces the template.
- Function follows configuration: no switches that can drift from the real behaviour.
- Design: see `docs/design.md`. "powered by malziland" stays in the footer of every instance.

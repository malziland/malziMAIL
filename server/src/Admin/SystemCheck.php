<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use Malzimail\App\Services;
use Malzimail\Mail\MailProblem;
use Malzimail\Status\CleanupState;
use Malzimail\Status\GoogleState;

/** Puts the measured state of the instance into words. */
final readonly class SystemCheck
{
    private const int DAY_MS = 86_400_000;

    /** The daily cron job with two hours to spare. */
    private const int CRON_LATE_MS = 93_600_000;

    /** The pages are in German, and all German-speaking countries share this time. */
    private const string TIME_ZONE = 'Europe/Vienna';

    private const string ABORTED = 'Abgebrochen, bitte Fehlerprotokoll prüfen';

    public function __construct(private Services $services)
    {
    }

    /** @return array<string, CheckLine> */
    public function lines(): array
    {
        return [
            'mail' => $this->mail(),
            'google' => $this->google(),
            'encryption' => $this->services->status()->isEncryptionOk()
                ? CheckLine::ok()
                : CheckLine::bad('Zugänge nicht lesbar, bitte neu eingeben'),
            'cleanup' => $this->cleanup(),
        ];
    }

    private function mail(): CheckLine
    {
        $status = $this->services->status();
        $problem = $status->mailProblem();
        if ($problem !== null) {
            return CheckLine::bad(match ($problem) {
                MailProblem::Server, MailProblem::Login => 'Nicht erreichbar, bitte Postfach prüfen',
                MailProblem::Password => 'Passwort nicht lesbar, bitte neu eingeben',
                MailProblem::Aborted => self::ABORTED,
                MailProblem::Database, MailProblem::Internal => 'Interner Fehler, bitte Fehlerprotokoll prüfen',
            });
        }
        if ($status->lastMailSyncAt() === 0) {
            return CheckLine::none('noch nicht abgerufen');
        }
        $warning = $this->mailWarning();
        if ($warning !== '') {
            return CheckLine::warn($warning);
        }
        $last = $this->services->messages->lastReceivedAt();

        return CheckLine::ok($last === 0 ? 'noch keine E-Mail' : $this->lastTime($last));
    }

    /** Mails arrive, but not all of them. */
    private function mailWarning(): string
    {
        $status = $this->services->status();
        $dropped = $status->droppedMails();
        $stuck = $status->stuckMails();

        return match (true) {
            $status->isMailLate() => $this->since($status->lastMailSyncAt()) . ' kein Abruf, bitte Postfach prüfen',
            $dropped > 0 => self::mails($dropped) . ' verworfen, bitte Fehlerprotokoll prüfen',
            $stuck > 0 => self::mails($stuck) . ($stuck === 1 ? ' hängt' : ' hängen')
                . ', neuer Versuch läuft von selbst',
            default => '',
        };
    }

    private static function mails(int $count): string
    {
        return $count === 1 ? '1 Mail' : "$count Mails";
    }

    private function google(): CheckLine
    {
        $overdue = $this->services->status()->overdueAccounts();

        return match ($this->services->status()->google()) {
            GoogleState::Ok => CheckLine::ok(),
            GoogleState::LimitReached => CheckLine::warn('Kontenlimit erreicht, bitte bei Google erhöhen'),
            GoogleState::NotSetUp => CheckLine::none('nicht eingerichtet'),
            GoogleState::KeyUnreadable => CheckLine::bad('Schlüssel nicht lesbar, bitte neu eingeben'),
            GoogleState::DomainMismatch => CheckLine::bad('Falsche Domain, bitte Google-Zugang prüfen'),
            GoogleState::Failing, GoogleState::Overdue => CheckLine::bad(
                ($overdue > 0 ? "$overdue nicht gelöscht" : 'Letzter Zugriff fehlgeschlagen')
                . ', bitte Google-Zugang prüfen',
            ),
        };
    }

    /** Visits clean up as well, but only the cron job does it when nobody visits. */
    private function cleanup(): CheckLine
    {
        $last = $this->services->status()->lastCronAt();
        $age = $this->services->clock->nowMs() - $last;

        return match (true) {
            $this->services->status()->cleanup() === CleanupState::Failing
                => CheckLine::bad('Nicht vollständig, bitte Fehlerprotokoll prüfen'),
            $this->services->status()->cleanup() === CleanupState::Aborted => CheckLine::bad(self::ABORTED),
            $last === 0 => CheckLine::warn('Noch nie gelaufen, bitte Cronjob prüfen'),
            $age > self::CRON_LATE_MS => CheckLine::warn(
                $this->since($last) . ' nicht gelaufen, bitte Cronjob prüfen',
            ),
            default => CheckLine::ok($this->lastTime($last)),
        };
    }

    private function since(int $at): string
    {
        $days = intdiv($this->services->clock->nowMs() - $at, self::DAY_MS);

        return 'Seit ' . ($days === 1 ? '1 Tag' : "$days Tagen");
    }

    private function lastTime(int $at): string
    {
        $last = $this->local($at);
        $isToday = $last->format('Ymd') === $this->local($this->services->clock->nowMs())->format('Ymd');

        return 'zuletzt ' . $last->format($isToday ? '\h\e\u\t\e, H:i' : 'd.m., H:i');
    }

    private function local(int $at): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . intdiv($at, 1000))->setTimezone(new \DateTimeZone(self::TIME_ZONE));
    }
}

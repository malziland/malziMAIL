<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Support\Clock;
use Malzimail\Support\ErrorSummary;

/** Moves the mails from the catch-all mailbox into the participants' mailboxes. */
final class MailCollector
{
    private const int BATCH = 50;
    private const string TOO_LATE = 'it could not be stored before its address ended';

    /** Mails that were thrown away because they can never be stored. */
    public private(set) int $dropped = 0;

    /** Why a mail had to stay in the mailbox although there is nothing wrong with it. */
    private ?\Throwable $obstacle = null;

    public function __construct(
        private readonly MailDelivery $delivery,
        private readonly MessageParser $parser,
        private readonly MailAttempts $attempts,
        private readonly Clock $clock,
    ) {
    }

    /**
     * One batch, or as many as fit into the time. Throws when mails had to stay because of a
     * failure around them; the others have been collected by then.
     *
     * @return int number of mails removed from the mailbox
     */
    public function collect(ImapMailbox $mailbox, int $budgetMs, bool $onlyOneBatch = true): int
    {
        $deadline = $this->clock->nowMs() + $budgetMs;
        $done = 0;
        foreach ($this->batches($mailbox) as $batch) {
            $removed = 0;
            foreach ($batch as $uid) {
                if ($this->clock->nowMs() >= $deadline) {
                    break;
                }
                $removed += $this->handle($mailbox, $uid) ? 1 : 0;
            }
            if ($removed > 0) {
                $mailbox->expunge();
            }
            $done += $removed;
            if ($onlyOneBatch || $this->clock->nowMs() >= $deadline) {
                break;
            }
        }
        if ($this->obstacle !== null) {
            throw $this->obstacle;
        }

        return $done;
    }

    /**
     * Newest batch first, so that participants do not wait for an old backlog. Mails that failed
     * before come last and only after their pause: they must not hold up the others.
     *
     * @return list<list<int>>
     */
    private function batches(ImapMailbox $mailbox): array
    {
        $waiting = $this->attempts->waiting();
        $fresh = [];
        $again = [];
        foreach ($mailbox->uids() as $uid) {
            $sourceId = $mailbox->sourceId($uid);
            $next = $waiting[$sourceId] ?? null;
            unset($waiting[$sourceId]);
            if ($next === null) {
                $fresh[] = $uid;
            } elseif ($next <= $this->clock->nowMs()) {
                $again[] = $uid;
            }
        }
        // Somebody has removed the rest from the mailbox.
        array_map($this->attempts->clear(...), array_map(strval(...), array_keys($waiting)));
        $batches = array_map(array_reverse(...), array_chunk(array_reverse($fresh), self::BATCH));
        $room = self::BATCH - count($batches[0] ?? []);
        $batches[0] = [...$batches[0] ?? [], ...array_slice($again, 0, $room)];

        return [...$batches, ...array_chunk(array_slice($again, $room), self::BATCH)];
    }

    /** @return bool true when the mail is finished and marked for removal */
    private function handle(ImapMailbox $mailbox, int $uid): bool
    {
        $sourceId = $mailbox->sourceId($uid);
        if (!$this->attempts->begin($sourceId)) {
            $this->drop(self::TOO_LATE);
        } elseif (!$this->process($mailbox, $uid)) {
            return false;
        }
        // Only after storing: a crash before this line leads to a retry, not to a loss.
        $mailbox->markDeleted($uid);
        $this->attempts->clear($sourceId);

        return true;
    }

    /** @return bool false when the mail has to be tried again later */
    private function process(ImapMailbox $mailbox, int $uid): bool
    {
        $sourceId = $mailbox->sourceId($uid);
        try {
            $mail = $this->delivery->load($mailbox, $uid, $this->parser);
        } catch (MailTooLarge) {
            $this->drop('larger than 25 MiB');
            return true;
        } catch (ImapFailure $failure) {
            $this->attempts->hold($sourceId);
            throw $failure;
        } catch (\Throwable $error) {
            // Without any text: it could quote the mail.
            error_log('Mail could not be read, will be tried again: ' . $error::class);
            return false;
        }
        // The mail itself was harmless. Should the database disappear now, that must not count against it.
        $this->attempts->takeBack($sourceId);

        return $mail === null || $this->store($mail);
    }

    /** Only an error that this mail alone causes may lead to its loss. */
    private function store(LoadedMail $mail): bool
    {
        try {
            if (!$this->delivery->deliver($mail) && $this->attempts->isRetry($mail->sourceId)) {
                $this->drop(self::TOO_LATE);
            }

            return true;
        } catch (\Throwable $error) {
            error_log('Mail could not be stored, will be tried again: ' . ErrorSummary::of($error));
            $canStore = $this->delivery->canStore();
            if ($canStore && $this->delivery->isCausedByContent($error)) {
                $this->attempts->fail($mail->sourceId);
                return false;
            }
            $this->attempts->hold($mail->sourceId);
            if (!$canStore) {
                throw $error; // the next mails would fail as well
            }
            $this->obstacle ??= $error;

            return false;
        }
    }

    private function drop(string $reason): void
    {
        error_log("Mail dropped, $reason.");
        $this->dropped++;
    }
}

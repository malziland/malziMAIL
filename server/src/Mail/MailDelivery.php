<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Address\Address;
use Malzimail\Address\AddressRepository;
use Malzimail\Database\Database;
use Malzimail\Support\Clock;
use Malzimail\Workshop\WorkshopRepository;

/** Accepts a mail only for an active address of a running workshop. Log entries never name an address. */
final readonly class MailDelivery
{
    private const int MAX_BYTES = 26_214_400;

    public function __construct(
        private AddressRepository $addresses,
        private WorkshopRepository $workshops,
        private MessageRepository $messages,
        private Clock $clock,
    ) {
    }

    /**
     * The part that can take too much memory or time. Does not use the database.
     *
     * @return LoadedMail|null null when the mail is already gone
     */
    public function load(ImapMailbox $mailbox, int $uid, MessageParser $parser): ?LoadedMail
    {
        if ($mailbox->size($uid) > self::MAX_BYTES) {
            throw new MailTooLarge();
        }
        $raw = $mailbox->raw($uid);
        if ($raw === null) {
            return null;
        }
        $meta = new StoredMeta(strlen($raw), $this->clock->nowMs());

        return new LoadedMail($mailbox->sourceId($uid), $parser->parse($raw), $meta);
    }

    /** @return bool false when it was meant for somebody here, but came too late for everyone */
    public function deliver(LoadedMail $mail): bool
    {
        $known = $this->knownRecipients($mail->message);
        if ($known === []) {
            error_log('Mail dropped, no recipient has an address here.');
            return true;
        }
        $isInTime = false;
        foreach ($known as $address) {
            if (!$this->isOpen($address, $mail->meta->receivedAt)) {
                error_log('Mail dropped, the address has ended.');
                continue;
            }
            $isInTime = true;
            if ($this->messages->store($mail->sourceId, $address->address, $mail->message, $mail->meta)) {
                $this->addresses->markFirstMail($address->address, $mail->meta->receivedAt);
            }
        }

        return $isInTime;
    }

    /** Would a tiny mail go through? If not, the fault does not lie with the mail that has failed. */
    public function canStore(): bool
    {
        return $this->messages->canStore();
    }

    public function isCausedByContent(\Throwable $error): bool
    {
        return Database::refusesValue($error);
    }

    /**
     * The first header that names an issued address decides. Some mail servers write the name of the
     * catch-all mailbox there, so unknown names are passed over. Ended addresses are still known.
     *
     * @return list<Address>
     */
    private function knownRecipients(Message $message): array
    {
        foreach ($message->recipients as $names) {
            $known = array_filter(array_map($this->addresses->find(...), $names), fn ($found) => $found !== null);
            if ($known !== []) {
                return array_values($known);
            }
        }

        return [];
    }

    private function isOpen(Address $address, int $now): bool
    {
        $workshop = $address->workshopToken === null ? null : $this->workshops->find($address->workshopToken);

        return $address->isActive($now) && $workshop !== null && $workshop->isRunning($now);
    }
}

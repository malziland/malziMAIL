<?php

declare(strict_types=1);

namespace Malzimail\Participant;

use Malzimail\Address\Address;
use Malzimail\Address\IssueRefused;
use Malzimail\App\Services;
use Malzimail\Http\Request;
use Malzimail\Http\Response;

/** JSON interface of the participant page. */
final readonly class ApiController
{
    private const int MESSAGES_LIMIT = 100;

    public function __construct(private Services $services)
    {
    }

    public function handle(Request $request): Response
    {
        $path = $request->path();
        $isGet = $request->method() === 'GET';
        try {
            if ($isGet && preg_match('#^/api/message/(\d{1,18})$#', $path, $match) === 1) {
                return Response::json($this->message($request, (int) $match[1]));
            }
            if ($isGet && str_starts_with($path, MailFrame::PATH)) {
                return (new MailFrame($this->services))->show(substr($path, strlen(MailFrame::PATH)));
            }

            return match ($request->method() . ' ' . $path) {
                'POST /api/address' => $this->issue($request),
                'GET /api/address/status' => $this->status($request),
                'GET /api/messages' => $this->messages($request),
                'GET /api/export' => $this->export($request),
                default => throw new ApiError('not_found', 404),
            };
        } catch (ApiError $error) {
            return Response::json(['error' => $error->reason, ...$error->extra], $error->status);
        }
    }

    private function issue(Request $request): Response
    {
        $token = self::linkToken($request);
        if ($token === '') {
            throw new ApiError('missing_token', 401);
        }
        try {
            $attempt = new AddressAttempt($this->services, $request->header('x-attempt'), $token);
            $issued = $attempt->once(fn (): array => $this->services->issuer()->issue(
                $this->services->workshops->find($token),
                $this->services->mailbox->domain(),
            ));

            return Response::json([...$issued, 'now' => $this->services->clock->nowMs()])
                ->withCookie(EntryController::COOKIE, $token, EntryController::cookieSeconds($this->services));
        } catch (IssueRefused $refused) {
            $extra = $refused->limit === null ? [] : ['limit' => $refused->limit];
            throw new ApiError($refused->reason, $refused->status, $extra);
        }
    }

    private function status(Request $request): Response
    {
        $address = $this->ownAddress($request);
        $now = $this->services->clock->nowMs();

        return Response::json([
            'address' => $address->address,
            'created_at' => $address->createdAt,
            'expires_at' => $address->expiresAt,
            'now' => $now,
            'active' => $address->isActive($now),
        ]);
    }

    private function messages(Request $request): Response
    {
        $address = $this->ownActiveAddress($request);
        $this->services->mailSync()->run();

        return Response::json([
            'messages' => $this->services->messages->headers($address->address, self::MESSAGES_LIMIT),
            'expires_at' => $address->expiresAt,
            'now' => $this->services->clock->nowMs(),
        ]);
    }

    /** @return array<string, int|string|null> */
    private function message(Request $request, int $id): array
    {
        $address = $this->ownActiveAddress($request);

        $mail = $this->services->messages->find($id, $address->address) ?? throw new ApiError('not_found', 404);
        $hasHtml = ($mail['html_body'] ?? '') !== '';

        return [...$mail, 'frame' => $hasHtml ? (new MailFrame($this->services))->url($id, $address->address) : null];
    }

    private function export(Request $request): Response
    {
        $address = $this->ownActiveAddress($request);
        $now = $this->services->clock->nowMs();
        $name = 'malzimail-export-' . preg_replace('/[^a-z0-9]/', '_', $address->address)
            . '-' . gmdate('Y-m-d', intdiv($now, 1000)) . '.json';

        $ids = $this->services->messages->ids($address->address, self::MESSAGES_LIMIT);

        return (new MailExport($this->services->messages))->answer([
            'address' => $address->address,
            'address_created_at' => $address->createdAt,
            'address_expires_at' => $address->expiresAt,
            'exported_at' => $now,
        ], $ids)->withHeaders(['content-disposition' => 'attachment; filename="' . $name . '"']);
    }

    /**
     * Knowing an address is not enough: the workshop link is needed as well. Without it the
     * answer is the same for existing and unknown addresses, so nobody can search for them.
     * Both travel in headers: web servers write every URL into their access log.
     */
    private function ownAddress(Request $request): Address
    {
        $name = strtolower($request->header('x-mail-address'));
        if ($name === '') {
            throw new ApiError('missing_to', 400);
        }
        $link = self::linkToken($request);
        $token = $link !== '' ? $link : strtolower($request->cookie(EntryController::COOKIE));
        $address = $this->services->addresses->find($name);
        if ($address === null || !$address->belongsTo($token)) {
            throw new ApiError('unknown', 404);
        }

        return $address;
    }

    private function ownActiveAddress(Request $request): Address
    {
        $address = $this->ownAddress($request);
        if (!$address->isActive($this->services->clock->nowMs())) {
            $reason = $address->wasReset() ? 'reset' : 'expired';
            throw new ApiError($reason, 410, ['expires_at' => $address->expiresAt]);
        }

        return $address;
    }

    private static function linkToken(Request $request): string
    {
        return strtolower(trim($request->header('x-trainer-token')));
    }
}

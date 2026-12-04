<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

class NodemailerTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $serviceUrl,
        private readonly string $token,
        private readonly int $timeout = 8,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $sentMessage): void
    {
        $message = $sentMessage->getOriginalMessage();

        if (! $message instanceof Email) {
            throw new TransportException('Nodemailer can only send rendered email messages.');
        }

        $from = $message->getFrom();
        $sender = $from[0] ?? null;

        if (! $sender instanceof Address) {
            throw new TransportException('Nodemailer message is missing a sender address.');
        }

        $recipients = array_map(
            static fn (Address $address): string => $address->getAddress(),
            $sentMessage->getEnvelope()->getRecipients(),
        );

        if ($recipients === []) {
            throw new TransportException('Nodemailer message is missing recipients.');
        }

        $payload = [
            'from' => [
                'name' => $sender->getName() ?: (string) config('mail.from.name', 'KONEKTA'),
                'address' => $sender->getAddress(),
            ],
            'to' => $recipients,
            'subject' => $message->getSubject() ?: '(no subject)',
            'attachments' => array_map($this->formatAttachment(...), $message->getAttachments()),
        ];

        $html = $this->bodyToString($message->getHtmlBody());
        $text = $this->bodyToString($message->getTextBody());

        if ($html !== null) {
            $payload['html'] = $html;
        }

        if ($text !== null) {
            $payload['text'] = $text;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withToken($this->token)
                ->acceptJson()
                ->post(rtrim($this->serviceUrl, '/').'/send', $payload);
        } catch (\Throwable) {
            throw new TransportException('Nodemailer service could not be reached before the 8-second timeout.');
        }

        if (! $response->successful()) {
            $status = $response->status();
            $reason = $status === 401
                ? 'Nodemailer service rejected the configured bearer token (HTTP 401).'
                : "Nodemailer service rejected the message (HTTP {$status}).";

            throw new TransportException($reason);
        }

        $result = $response->json();

        if (! is_array($result) || ($result['ok'] ?? false) !== true) {
            throw new TransportException('Nodemailer service returned an invalid delivery response.');
        }

        if (is_string($result['messageId'] ?? null) && $result['messageId'] !== '') {
            $sentMessage->setMessageId($result['messageId']);
        }
    }

    public function __toString(): string
    {
        return 'nodemailer://localhost';
    }

    private function formatAttachment(DataPart $part): array
    {
        $attachment = [
            'filename' => $part->getName() ?: 'attachment',
            'contentBase64' => base64_encode($part->getBody()),
            'contentType' => $part->getMediaType().'/'.$part->getMediaSubtype(),
        ];

        if ($part->hasContentId()) {
            $attachment['cid'] = $part->getContentId();
        }

        return $attachment;
    }

    /** @param resource|string|null $body */
    private function bodyToString(mixed $body): ?string
    {
        if ($body === null) {
            return null;
        }

        if (is_resource($body)) {
            $contents = stream_get_contents($body, -1, 0);

            if ($contents === false) {
                throw new TransportException('Nodemailer message body could not be read.');
            }

            return $contents;
        }

        return $body;
    }
}

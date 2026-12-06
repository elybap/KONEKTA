<?php

namespace Tests\Feature;

use App\Mail\Transport\NodemailerTransport;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Tests\TestCase;

class NodemailerTransportTest extends TestCase
{
    private const TEST_TOKEN = 'unit-test-token-that-is-not-a-real-secret';

    public function test_rendered_message_payload_includes_bearer_header_and_inline_cid(): void
    {
        Http::fake(['127.0.0.1:3001/send' => Http::response(['ok' => true, 'messageId' => 'test-message-id'], 200)]);

        $transport = new NodemailerTransport('http://127.0.0.1:3001', self::TEST_TOKEN, 8);
        $email = $this->email();
        $part = (new DataPart('logo-bytes', 'logo.png', 'image/png'))->asInline();
        $part->setContentId('brand@example.test');
        $email->addPart($part);

        $sent = $transport->send($email);

        $this->assertSame('test-message-id', $sent->getMessageId());
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://127.0.0.1:3001/send'
                && $request->hasHeader('Authorization', 'Bearer '.self::TEST_TOKEN)
                && $request['from'] === ['name' => 'KONEKTA', 'address' => 'seitichia@gmail.com']
                && $request['to'] === ['student@example.test']
                && $request['subject'] === 'Verify your KONEKTA account'
                && $request['html'] === '<p>Rendered HTML</p>'
                && $request['text'] === 'Rendered text'
                && $request['attachments'][0]['contentBase64'] === base64_encode('logo-bytes')
                && $request['attachments'][0]['cid'] === 'brand@example.test'
                && $request['attachments'][0]['contentType'] === 'image/png';
        });
    }

    public function test_timeout_is_reported_without_exposing_the_token(): void
    {
        Http::fake(fn () => throw new ConnectionException('Simulated connection timeout.'));

        try {
            (new NodemailerTransport('http://127.0.0.1:3001', self::TEST_TOKEN, 8))->send($this->email());
            $this->fail('Expected a transport exception for a service timeout.');
        } catch (TransportException $exception) {
            $this->assertStringContainsString('could not be reached', $exception->getMessage());
            $this->assertStringNotContainsString(self::TEST_TOKEN, $exception->getMessage());
        }
    }

    public function test_unauthorized_and_gateway_failures_are_secret_free_transport_exceptions(): void
    {
        Http::fake(['127.0.0.1:3001/send' => Http::sequence()
            ->push(['ok' => false, 'error' => 'safe service error'], 401)
            ->push(['ok' => false, 'error' => 'safe service error'], 502)]);

        foreach ([
            'rejected the configured bearer token',
            'rejected the message (HTTP 502)',
        ] as $expectedMessage) {
            try {
                (new NodemailerTransport('http://127.0.0.1:3001', self::TEST_TOKEN, 8))->send($this->email());
                $this->fail('Expected a non-success HTTP response to throw a transport exception.');
            } catch (TransportException $exception) {
                $this->assertStringContainsString($expectedMessage, $exception->getMessage());
                $this->assertStringNotContainsString(self::TEST_TOKEN, $exception->getMessage());
                $this->assertStringNotContainsString('safe service error', $exception->getMessage());
            }
        }
    }

    private function email(): Email
    {
        return (new Email)
            ->from(new Address('seitichia@gmail.com', 'KONEKTA'))
            ->to('student@example.test')
            ->subject('Verify your KONEKTA account')
            ->html('<p>Rendered HTML</p>')
            ->text('Rendered text');
    }
}

<?php

namespace Tests\Unit;

use App\Mail\Transport\BrevoTransport;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class BrevoTransportTest extends TestCase
{
    public function test_it_sends_the_message_through_the_brevo_api(): void
    {
        Http::fake([
            'api.brevo.com/*' => Http::response(['messageId' => '<id@brevo>'], 201),
        ]);

        $email = (new Email())
            ->from(new Address('from@example.com', 'Acadent'))
            ->to('aluno@teste.com')
            ->subject('Complete seu cadastro')
            ->html('<p>Convite</p>')
            ->text('Convite');

        (new BrevoTransport('test-key'))->send($email);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'test-key')
                && $request['sender']['email'] === 'from@example.com'
                && $request['to'][0]['email'] === 'aluno@teste.com'
                && $request['subject'] === 'Complete seu cadastro'
                && $request['htmlContent'] === '<p>Convite</p>';
        });
    }

    public function test_it_throws_when_brevo_rejects_the_message(): void
    {
        Http::fake([
            'api.brevo.com/*' => Http::response(['message' => 'unauthorized'], 401),
        ]);

        $email = (new Email())
            ->from('from@example.com')
            ->to('aluno@teste.com')
            ->subject('Complete seu cadastro')
            ->text('Convite');

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Não foi possível enviar o e-mail.');

        (new BrevoTransport('test-key'))->send($email);
    }
}

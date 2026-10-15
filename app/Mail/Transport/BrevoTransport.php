<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $sender = $this->address($email->getFrom()[0] ?? null);
        $to = $this->addresses($email->getTo());

        if ($sender === null || $to === []) {
            throw new TransportException('O e-mail precisa de remetente e destinatário.');
        }

        $payload = [
            'sender' => $sender,
            'to' => $to,
            'subject' => $email->getSubject() ?? '',
        ];

        if ($cc = $this->addresses($email->getCc())) {
            $payload['cc'] = $cc;
        }

        if ($bcc = $this->addresses($email->getBcc())) {
            $payload['bcc'] = $bcc;
        }

        if ($replyTo = $this->addresses($email->getReplyTo())) {
            $payload['replyTo'] = $replyTo[0];
        }

        $html = $email->getHtmlBody();
        $text = $email->getTextBody();

        if (is_string($html) && $html !== '') {
            $payload['htmlContent'] = $html;
        }

        if (is_string($text) && $text !== '') {
            $payload['textContent'] = $text;
        }

        if (! isset($payload['htmlContent']) && ! isset($payload['textContent'])) {
            throw new TransportException('O e-mail precisa de conteúdo HTML ou texto.');
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            Log::error('Falha ao enviar e-mail pelo Brevo.', [
                'status' => $response->status(),
                'response' => $response->json() ?: $response->body(),
            ]);

            throw new TransportException('Não foi possível enviar o e-mail.');
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }

    private function address(?Address $address): ?array
    {
        if ($address === null) {
            return null;
        }

        $payload = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $payload['name'] = $address->getName();
        }

        return $payload;
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, array{email: string, name?: string}>
     */
    private function addresses(array $addresses): array
    {
        return array_values(array_filter(array_map(
            fn(Address $address) => $this->address($address),
            $addresses,
        )));
    }
}

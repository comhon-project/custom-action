<?php

namespace App\Actions;

use Comhon\CustomAction\Actions\Email\DTOs\CustomMailable;

class SendDispatchTrackingEmail extends SendManualSimpleEmail
{
    /**
     * @var list<array{to: mixed, cc: array<mixed>, bcc: array<mixed>, subject: string, body: string}>
     */
    public static array $dispatched = [];

    public ?string $name = null;

    protected static function getCommonContextSchema(): array
    {
        return ['name' => 'string'];
    }

    public function asynchronously(): static
    {
        $this->sendAsynchronously = true;

        return $this;
    }

    protected function emailDispatched(CustomMailable $email): void
    {
        static::$dispatched[] = [
            'to' => $email->to,
            'cc' => $email->cc,
            'bcc' => $email->bcc,
            'subject' => $email->mailable->envelope()->subject,
            'body' => $email->mailable->content()->htmlString,
        ];
    }
}

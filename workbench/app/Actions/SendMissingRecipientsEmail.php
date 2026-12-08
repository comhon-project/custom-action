<?php

namespace App\Actions;

use Comhon\CustomAction\Actions\Email\DTOs\EmailData;

class SendMissingRecipientsEmail extends SendManualSimpleEmail
{
    /**
     * @var (\Closure(EmailData, bool): array<mixed>)|null
     */
    public static ?\Closure $onMissingRecipients = null;

    /**
     * @var list<bool> the simulating argument of each hook call
     */
    public static array $calls = [];

    protected function handleMissingRecipients(EmailData $emailData, bool $simulating): array
    {
        static::$calls[] = $simulating;

        return static::$onMissingRecipients
            ? (static::$onMissingRecipients)($emailData, $simulating)
            : parent::handleMissingRecipients($emailData, $simulating);
    }
}

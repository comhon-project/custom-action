<?php

namespace Comhon\CustomAction\Actions\Email\DTOs;

use Comhon\CustomAction\Actions\Email\Support\EmailHelper;
use Illuminate\Mail\Mailables\Address;

class EmailData
{
    /**
     * @var array<string, array<string, mixed>> mail infos by locale
     */
    public array $localizedMailInfosCache = [];

    /**
     * @var array<mixed>
     */
    public array $to = [];

    /**
     * @var array<mixed>
     */
    public array $cc = [];

    /**
     * @var array<mixed>
     */
    public array $bcc = [];

    /**
     * @param  array<string, mixed>  $context
     * @param  array<'to'|'cc'|'bcc', mixed>  $recipients
     */
    public function __construct(
        public array $context,
        array $recipients,
        public ?Address $from = null,
    ) {
        $this->to = EmailHelper::makeRecipientArrayList($recipients['to'] ?? null);
        $this->cc = EmailHelper::makeRecipientArrayList($recipients['cc'] ?? null);
        $this->bcc = EmailHelper::makeRecipientArrayList($recipients['bcc'] ?? null);
    }
}

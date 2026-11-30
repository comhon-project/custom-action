<?php

namespace Comhon\CustomAction\Actions\Email\DTOs;

use Comhon\CustomAction\Actions\Email\Mailable\Custom;
use Illuminate\Mail\Mailables\Address;

class CustomMailable
{
    /**
     * @param  Address|list<Address>  $to  several addresses if recipients are grouped in one mail
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    public function __construct(
        public Custom $mailable,
        public Address|array $to,
        public array $cc = [],
        public array $bcc = [],
    ) {}
}

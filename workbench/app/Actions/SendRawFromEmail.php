<?php

namespace App\Actions;

use Illuminate\Mail\Mailables\Address;

/**
 * Returns its sender as is, without normalizing it.
 */
class SendRawFromEmail extends SendDispatchTrackingEmail
{
    public static ?Address $rawFrom = null;

    protected function getFrom(): ?Address
    {
        return static::$rawFrom;
    }
}

<?php

declare(strict_types=1);

namespace Comhon\CustomAction\Actions\Email;

use Comhon\CustomAction\Actions\Email\DTOs\CustomMailable;
use Comhon\CustomAction\Actions\Email\DTOs\EmailData;
use Comhon\CustomAction\Actions\Email\Exceptions\SendEmailActionException;
use Comhon\CustomAction\Actions\Email\Mailable\Custom;
use Comhon\CustomAction\Actions\Email\Support\EmailHelper;
use Comhon\CustomAction\Actions\InteractWithContextTrait;
use Comhon\CustomAction\Actions\InteractWithSettingsTrait;
use Comhon\CustomAction\Context\ContextHelper;
use Comhon\CustomAction\Contracts\CustomActionInterface;
use Comhon\CustomAction\Contracts\ExposeContextInterface;
use Comhon\CustomAction\Contracts\HasContextKeysIgnoredForScopedSettingInterface;
use Comhon\CustomAction\Contracts\HasRenderableContextInterface;
use Comhon\CustomAction\Contracts\HasTimezonePreferenceInterface;
use Comhon\CustomAction\Contracts\HasTranslatableContextInterface;
use Comhon\CustomAction\Contracts\MailableEntityInterface;
use Comhon\CustomAction\Contracts\SimulatableInterface;
use Comhon\CustomAction\Models\LocalizedSetting;
use Comhon\CustomAction\Rules\RuleHelper;
use Comhon\TemplateRenderer\RenderContext;
use Comhon\TemplateRenderer\RenderOptions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Attachable;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

abstract class AbstractSendEmail implements CustomActionInterface, ExposeContextInterface, HasContextKeysIgnoredForScopedSettingInterface, SimulatableInterface
{
    use Dispatchable,
        InteractsWithQueue,
        InteractWithContextTrait,
        InteractWithSettingsTrait,
        Queueable,
        SerializesModels;

    const RECIPIENT_TYPES = ['to', 'cc', 'bcc'];

    private static string|\Closure|null $defaultTimeZone;

    private static string|\Closure|null $groupedTimeZone;

    /**
     * Indicates if each mail should be sent asynchronously.
     *
     * @var bool
     */
    protected $sendAsynchronously = false;

    /**
     * Indicates if mails should be sent only once the current database transaction is committed
     * (mails are still built immediately, only the sending is deferred).
     *
     * @var bool
     */
    protected $sendAfterCommit = false;

    /**
     * Get email sender.
     *
     * should return an address only if you want another sender
     * than the the default one defined on the application config
     */
    abstract protected function getFrom(): ?Address;

    /**
     * Get email recipents
     *
     * @return array<'to'|'cc'|'bcc', mixed> recipients by recipient type
     */
    abstract protected function getRecipients(): array;

    /**
     * Get email subject.
     *
     * returned subject can be a text template that will be processed to do some replacements
     */
    abstract protected function getSubject(LocalizedSetting $localizedSetting): string;

    /**
     * Get email body
     *
     * returned body can be a html template that will be processed to do some replacements
     */
    abstract protected function getBody(LocalizedSetting $localizedSetting): string;

    /**
     * Get email attachements
     *
     * @return iterable<string|Attachable|Attachment>|null
     */
    abstract protected function getAttachments(LocalizedSetting $localizedSetting): ?iterable;

    /**
     * Called after each email is handed to the mailer (to be sent, or queued when asynchronous).
     */
    protected function emailDispatched(CustomMailable $email): void {}

    /**
     * Called when there is no `to` recipient, to decide what to do.
     *
     * By default, an exception is thrown. Override it to throw your own exception,
     * to return fallback recipients, or to return an empty array to send (or simulate) nothing.
     *
     * @param  bool  $simulating  true if called from simulate(), false if called from handle()
     * @return array<mixed> the recipients to use instead
     *
     * @throws SendEmailActionException
     */
    protected function handleMissingRecipients(EmailData $emailData, bool $simulating): array
    {
        throw new SendEmailActionException($this->getSetting(), 'there is no mail recipients defined');
    }

    /**
     * Send mails only once the current database transaction is committed.
     */
    public function sendAfterCommit(bool $sendAfterCommit = true): static
    {
        $this->sendAfterCommit = $sendAfterCommit;

        return $this;
    }

    public static function registerDefaultTimeZone(string|\Closure|null $timeZone): void
    {
        self::$defaultTimeZone = $timeZone;
    }

    public static function registerGroupedTimeZone(string|\Closure|null $timeZone): void
    {
        self::$groupedTimeZone = $timeZone;
    }

    /**
     * Get action context schema.
     *
     * Common context + recipient specific context
     */
    final public static function getContextSchema(): array
    {
        return [
            ...static::getCommonContextSchema() ?? [],
            'to' => ['nullable', RuleHelper::getRuleName('is').':mailable-entity'],
            'default_timezone' => 'string',
            'preferred_timezone' => 'string',
        ];
    }

    public static function getContextKeysIgnoredForScopedSetting(): array
    {
        return ['to', 'default_timezone', 'preferred_timezone'];
    }

    /**
     * Get action common context schema.
     *
     * Common context is the context that is the same for all recipients
     *
     * @return array<string, mixed>|null
     */
    protected static function getCommonContextSchema(): ?array
    {
        return [];
    }

    /**
     * Determine whether an email should be sent to each recipient
     * individually or as a single email to all recipients.
     */
    protected function shouldGroupRecipients(): bool
    {
        return false;
    }

    /**
     * Determine which locale should be used when sending grouped emails.
     */
    protected function getGroupedLocale(): string
    {
        return App::getLocale();
    }

    /**
     * Determine the preferred time zone to use during template rendering when sending grouped emails.
     */
    protected function getGroupedTimezone(): string
    {
        if (! isset(self::$groupedTimeZone)) {
            return $this->getDefaultTimezone();
        }

        return self::$groupedTimeZone instanceof \Closure
            ? (self::$groupedTimeZone)()
            : self::$groupedTimeZone;
    }

    /**
     * Determine the default timezone to use during template rendering.
     */
    protected function getDefaultTimezone(?string $preferredTimezone = null): string
    {
        if (! isset(self::$defaultTimeZone)) {
            return config('app.timezone');
        }

        return self::$defaultTimeZone instanceof \Closure
            ? (self::$defaultTimeZone)($preferredTimezone)
            : self::$defaultTimeZone;
    }

    private function buildEmailDataConainer(): EmailData
    {
        $emailData = new EmailData(
            $this->getExposedValidatedContext(false),
            $this->getRecipients(),
            $this->getFrom(),
        );
        if ($emailData->from) {
            EmailHelper::validateAddresses([$emailData->from]);
        }

        return $emailData;
    }

    /**
     * Make the replacements closure, called at render time once the locale and timezones are resolved.
     *
     * The closure is static and only captures the context and class names,
     * so it can be serialized with the mail when it is queued.
     *
     * @param  array<string, mixed>  $context
     * @param  class-string[]  $contextClasses
     */
    private static function makeReplacements(array $context, array $contextClasses): \Closure
    {
        $renderableClasses = array_values(array_filter(
            $contextClasses,
            fn ($class) => is_subclass_of($class, HasRenderableContextInterface::class),
        ));
        $translatableClasses = array_values(array_filter(
            $contextClasses,
            fn ($class) => is_subclass_of($class, HasTranslatableContextInterface::class),
        ));

        return static function (RenderContext $renderContext) use ($context, $renderableClasses, $translatableClasses): array {
            foreach ($renderableClasses as $class) {
                $context = $class::getRenderableContext($context, $renderContext);
            }
            foreach ($translatableClasses as $class) {
                ContextHelper::setTranslationValues($context, $class::getTranslatableContext());
            }

            return $context;
        };
    }

    /**
     * @return array<mixed> the recipients, or a single collection of all recipients if they are grouped
     */
    private function getTos(EmailData $emailData, bool $simulating): array
    {
        $tos = $emailData->to;

        if (empty($tos)) {
            $tos = EmailHelper::makeRecipientArrayList($this->handleMissingRecipients($emailData, $simulating));
        }

        if (! empty($tos)) {
            $groupRecipients = $this->shouldGroupRecipients() && count($tos) > 1;
            if ($groupRecipients) {
                $tos = [collect($tos)];
            }
        }

        return $tos;
    }

    /**
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     * @param  bool  $prepare  if true, the mail is fully built now (templates rendered, attachments resolved)
     */
    private function buildCustomMailable(EmailData $emailData, mixed $to, array $cc, array $bcc, bool $prepare = false): CustomMailable
    {
        // if $to is a collection, that means there are several recipients for one mail.
        if ($to instanceof Collection) {
            $localizedSetting = $this->getLocalizedSettingOrFail($this->getGroupedLocale());
            $normalizedTo = $this->normalizeAddresses($to);
            $preferredTimezone = $this->getGroupedTimezone();
        } else {
            $localable = is_array($to) || $to instanceof HasLocalePreference;
            $localizedSetting = $this->getLocalizedSettingOrFail($localable ? $to : null);
            $normalizedTo = $this->normalizeAddress($to);

            $emailData->context['to'] = $to instanceof MailableEntityInterface
                ? $to->getExposableValues()
                : ['email' => $normalizedTo->address, 'name' => $normalizedTo->name];

            $preferredTimezone = $to instanceof HasTimezonePreferenceInterface
                ? $to->preferredTimezone()
                : null;
        }

        $locale = $localizedSetting->locale;
        if (! isset($emailData->localizedMailInfosCache[$locale])) {
            $mailInfos = $this->getLocalizedMailInfos($localizedSetting, $emailData->from);
            if ($prepare) {
                // resolved once per locale, so attachments are loaded once for all mails
                $mailInfos['attachments'] = EmailHelper::resolveAttachments($mailInfos['attachments'] ?? []);
            }
            $emailData->localizedMailInfosCache[$locale] = $mailInfos;
        }

        $mailable = new Custom(
            $emailData->localizedMailInfosCache[$locale],
            self::makeReplacements($emailData->context, array_map(get_class(...), $this->getContextObjects())),
            new RenderOptions(
                locale: $locale,
                timezone: $this->getDefaultTimezone($preferredTimezone),
                preferredTimezone: $preferredTimezone,
            ),
        );
        if ($prepare) {
            $mailable->prerender();
        }

        return new CustomMailable($mailable, $normalizedTo, $cc, $bcc);
    }

    /**
     * @return array{from: Address|null, subject: string, body: string, attachments: iterable<string|Attachable|Attachment>|null}
     */
    final protected function getLocalizedMailInfos(LocalizedSetting $localizedSetting, ?Address $from): array
    {
        return [
            'from' => $from,
            'subject' => $this->getSubject($localizedSetting),
            'body' => $this->getBody($localizedSetting),
            'attachments' => $this->getAttachments($localizedSetting),
        ];
    }

    /**
     * @param  iterable<mixed>  $values
     * @return list<Address>
     */
    final protected function normalizeAddresses(iterable $values): array
    {
        return EmailHelper::normalizeAddresses($values);
    }

    final protected function normalizeAddress(mixed $value): Address
    {
        return EmailHelper::normalizeAddress($value);
    }

    public function handle(): void
    {
        $sendMethod = $this->sendAsynchronously ? 'queue' : 'send';
        $emailData = $this->buildEmailDataConainer();
        $cc = EmailHelper::normalizeAddresses($emailData->cc);
        $bcc = EmailHelper::normalizeAddresses($emailData->bcc);

        // asynchronous mails are rendered by the queue worker
        $prepare = ! $this->sendAsynchronously;

        foreach ($this->getTos($emailData, false) as $to) {
            $customMailable = $this->buildCustomMailable($emailData, $to, $cc, $bcc, $prepare);

            $send = function () use ($customMailable, $sendMethod) {
                Mail::to($customMailable->to)
                    ->cc($customMailable->cc)
                    ->bcc($customMailable->bcc)
                    ->$sendMethod($customMailable->mailable);

                $this->emailDispatched($customMailable);
            };

            if ($this->sendAfterCommit) {
                DB::afterCommit($send);
            } else {
                $send();
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function simulate(): array
    {
        $simulations = [];
        $emailData = $this->buildEmailDataConainer();
        $cc = EmailHelper::normalizeAddresses($emailData->cc);
        $bcc = EmailHelper::normalizeAddresses($emailData->bcc);

        foreach ($this->getTos($emailData, true) as $to) {
            $customMailable = $this->buildCustomMailable($emailData, $to, $cc, $bcc);

            $simulations[] = [
                'to' => $customMailable->to,
                'cc' => $customMailable->cc,
                'bcc' => $customMailable->bcc,
                'from' => $customMailable->mailable->envelope()->from,
                'subject' => $customMailable->mailable->envelope()->subject,
                'body' => $customMailable->mailable->content()->htmlString,
            ];
        }

        return $simulations;
    }
}

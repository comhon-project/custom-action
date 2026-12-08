# Upgrading

## To 19.0

### Address validation

Email addresses (`from`, `to`, `cc`, `bcc`) are now validated as soon as they are built, whatever the way the emails are handled. An invalid address throws a `Symfony\Component\Mime\Exception\RfcComplianceException`:

- emails sent asynchronously: the action now fails immediately (before, the job failed in the queue worker),
- simulations: `simulate()` now fails (before, it succeeded),
- `EmailHelper::normalizeAddress()` and `EmailHelper::normalizeAddresses()` now throw this exception for an invalid address.

## To 18.0

### Native types

Native types have been added to methods and properties that your classes may override or redeclare. Add the same types to your overrides:
- `AbstractSendEmail`: `handle(): void`, `simulate(): array`, `registerDefaultTimeZone(): void`, `registerGroupedTimeZone(): void`.
- `AbstractSendManualEmail`: properties `$to`, `$cc`, `$bcc` and `$from` are typed `mixed`.
- `CallableFromEventTrait` and `CallableManuallyTrait`: `buildFakeInstance(): static`.
- `InteractWithContextTrait`: property `$contextCache` is typed `array`.
- `ModelResolver`: `register(): void`, `bind(): void`.
- `RuleHelper::getSettingsRules()` and `ActionService::getLocalizedSettingsRules()`: `string $prefix`.
- `QueuedEventActionDispatcher`: property `$afterCommit` is typed `bool`.
- Controllers: all actions declare their return type (`JsonResource`, `AnonymousResourceCollection` or `Response`).

### Event actions constructor

`CallableFromEventInterface` now declares the constructor `__construct(Action $action, CustomEventInterface $event)`, the one defined by `CallableFromEventTrait`.
If your event actions override this constructor or implement the interface without the trait, their constructor must be compatible with this signature.

### Settings cache

`getSetting()` now has a `bool $useCache = true` parameter (see [settings cache](docs/Settings.md#settings-cache)).
If your actions override `getSetting()`, add this parameter to their signature.

`getLocalizedSetting()` and `getLocalizedSettingOrFail()` called with `useCache: false` now also ignore the cached setting and context:
the setting is selected again with the current context (before, the cached setting was used).

If your actions declare their own `$setting` or `$contextCache` property, rename it:
`$setting` is now typed `?Setting` and `$contextCache` is now protected.

## To 17.1

### Errors of event actions

When an event is dispatched inside a database transaction, each synchronous action it triggers is now executed in a savepoint (see [errors](docs/Actions-Triggered-From-Events.md#errors)):

- if an action fails, the changes it made in the database are now rolled back (before, they were committed with the transaction),
- if the transaction is lost while an action is executed (deadlock, lost connection), the exception is now thrown back to the code that dispatched the event (before, it was caught and an `EventActionError` event was dispatched).

### Email subjects

The subject of emails (actions extending `AbstractSendEmail`) is now plain text: the HTML escaping applied by the template renderer is removed (before, `O'Brien & Co` was sent as `O&#039;Brien &amp; Co`).
The subject returned by a simulation is not escaped anymore: escape it if you display it as HTML.

## To 17.0 (template-renderer 2.x)

custom-action now requires `comhon-project/template-renderer` 2.x.
If your application uses template-renderer directly (e.g. `Template::render()` with a locale and timezones, `Template::getRenderer()`, custom drivers registered with `Template::extend()`),
follow the [template-renderer upgrade guide](https://github.com/comhon-project/template-renderer/blob/main/UPGRADING.md).

### Custom mailable

If you instantiate `Comhon\CustomAction\Actions\Email\Mailable\Custom` yourself, the locale and timezones are now given with a `RenderOptions` object,
and the replacements can also be a closure that receives the render context:

```php
use Comhon\TemplateRenderer\RenderOptions;

// before
new Custom($mail, $replacements, 'fr', 'Europe/Paris', 'Asia/Tokyo');

// after
new Custom($mail, $replacements, new RenderOptions('fr', 'Europe/Paris', 'Asia/Tokyo'));
```

### Translatable context in emails

In emails (actions extending `AbstractSendEmail`), the translatable context is now applied at render time:

- When the action is triggered from an event, the translatable context of the event and the one of the action are applied to the merged context.
  Before, each one was only applied to its own context before the merge: a translatable key declared by the event is now also translatable when the action overrides its value,
  and a translatable key declared by the action now also applies to a value exposed by the event.
- `getTranslatableContext()` is called statically, without argument.

Templates are unchanged: `{{ value.translate() }}` still gives the translated value.

### Queued emails

Emails queued before the upgrade can't be rendered after it: let your queues be processed before deploying.

Queued emails now contain a closure signed with your application key: if you change `APP_KEY`, emails queued before the change can't be sent.

<?php

namespace Tests\Feature\SendEmail;

use App\Actions\SendDispatchTrackingEmail;
use App\Actions\SendRawFromEmail;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Comhon\CustomAction\Models\DefaultSetting;
use Comhon\CustomAction\Models\LocalizedSetting;
use Comhon\CustomAction\Models\ManualAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Tests\SetUpWithModelRegistrationTrait;
use Tests\TestCase;

class AddressValidationTest extends TestCase
{
    use RefreshDatabase;
    use SetUpWithModelRegistrationTrait {
        setUp as setUpWithModelRegistration;
    }

    protected function setUp(): void
    {
        $this->setUpWithModelRegistration();

        CustomActionModelResolver::bind('send-dispatch-tracking-email', SendDispatchTrackingEmail::class);
        CustomActionModelResolver::bind('send-raw-from-email', SendRawFromEmail::class);
        SendRawFromEmail::$rawFrom = null;

        foreach (['send-dispatch-tracking-email', 'send-raw-from-email'] as $type) {
            ManualAction::factory(['type' => $type])
                ->has(
                    DefaultSetting::factory(['settings' => []])->has(
                        LocalizedSetting::factory([
                            'locale' => 'en',
                            'settings' => ['subject' => 'subject', 'body' => 'body'],
                        ]),
                        'localizedSettings',
                    ),
                    'defaultSetting'
                )->create();
        }
    }

    /**
     * @template T of SendDispatchTrackingEmail
     *
     * @param  class-string<T>  $class
     * @return T
     */
    private function makeAction(string $class = SendDispatchTrackingEmail::class): SendDispatchTrackingEmail
    {
        $action = new $class;
        $action->name = 'john';

        return $action;
    }

    protected function tearDown(): void
    {
        SendRawFromEmail::$rawFrom = null;

        parent::tearDown();
    }

    /**
     * @return array<string, array{\Closure(SendDispatchTrackingEmail): mixed}>
     */
    public static function providerExecution(): array
    {
        return [
            'synchronous' => [fn (SendDispatchTrackingEmail $action) => $action->handle()],
            'asynchronous' => [fn (SendDispatchTrackingEmail $action) => $action->asynchronously()->handle()],
            'simulation' => [fn (SendDispatchTrackingEmail $action) => $action->simulate()],
        ];
    }

    /**
     * @return array<string, array{\Closure(SendDispatchTrackingEmail): SendDispatchTrackingEmail}>
     */
    public static function providerInvalidAddress(): array
    {
        return [
            'to' => [fn (SendDispatchTrackingEmail $action) => $action->to('invalid')],
            'grouped to' => [fn (SendDispatchTrackingEmail $action) => $action->to(['one@gmail.com', 'invalid'])->groupRecipients(true)],
            'cc' => [fn (SendDispatchTrackingEmail $action) => $action->to('one@gmail.com')->cc('invalid')],
            'bcc' => [fn (SendDispatchTrackingEmail $action) => $action->to('one@gmail.com')->bcc('invalid')],
            'from' => [fn (SendDispatchTrackingEmail $action) => $action->to('one@gmail.com')->from('invalid')],
        ];
    }

    /**
     * @return iterable<string, array{\Closure, \Closure}>
     */
    public static function providerInvalidAddressExecution(): iterable
    {
        foreach (static::providerInvalidAddress() as $addressName => [$configure]) {
            foreach (static::providerExecution() as $executionName => [$execute]) {
                yield "$addressName, $executionName" => [$configure, $execute];
            }
        }
    }

    #[DataProvider('providerInvalidAddressExecution')]
    public function test_invalid_address_fails_in_the_action(\Closure $configure, \Closure $execute)
    {
        Mail::fake();

        try {
            $execute($configure($this->makeAction()));
            $this->fail('exception expected');
        } catch (RfcComplianceException) {
        }

        Mail::assertNothingOutgoing();
    }

    #[DataProvider('providerExecution')]
    public function test_from_not_normalized_is_validated(\Closure $execute)
    {
        SendRawFromEmail::$rawFrom = new Address('invalid');
        Mail::fake();

        $this->expectException(RfcComplianceException::class);

        $execute($this->makeAction(SendRawFromEmail::class)->to('one@gmail.com'));
    }

    #[DataProvider('providerExecution')]
    public function test_valid_addresses_succeed(\Closure $execute)
    {
        Mail::fake();
        $this->expectNotToPerformAssertions();

        $execute($this->makeAction()->to('one@gmail.com')->cc('cc@gmail.com')->bcc('bcc@gmail.com')->from('from@gmail.com'));
    }
}

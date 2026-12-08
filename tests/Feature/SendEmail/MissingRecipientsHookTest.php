<?php

namespace Tests\Feature\SendEmail;

use App\Actions\SendMissingRecipientsEmail;
use Comhon\CustomAction\Actions\Email\Exceptions\SendEmailActionException;
use Comhon\CustomAction\Actions\Email\Mailable\Custom;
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

class MissingRecipientsHookTest extends TestCase
{
    use RefreshDatabase;
    use SetUpWithModelRegistrationTrait {
        setUp as setUpWithModelRegistration;
    }

    protected function setUp(): void
    {
        $this->setUpWithModelRegistration();

        CustomActionModelResolver::bind('send-missing-recipients-email', SendMissingRecipientsEmail::class);
        SendMissingRecipientsEmail::$onMissingRecipients = null;
        SendMissingRecipientsEmail::$calls = [];

        ManualAction::factory(['type' => 'send-missing-recipients-email'])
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

    protected function tearDown(): void
    {
        SendMissingRecipientsEmail::$onMissingRecipients = null;
        SendMissingRecipientsEmail::$calls = [];

        parent::tearDown();
    }

    public static function providerSimulating(): array
    {
        return [[false], [true]];
    }

    private function execute(SendMissingRecipientsEmail $action, bool $simulating): ?array
    {
        if ($simulating) {
            return $action->simulate();
        }
        $action->handle();

        return null;
    }

    #[DataProvider('providerSimulating')]
    public function test_default_hook_throws_exception($simulating)
    {
        Mail::fake();

        try {
            $this->execute(new SendMissingRecipientsEmail, $simulating);
            $this->fail('exception expected');
        } catch (SendEmailActionException $e) {
            $this->assertEquals('there is no mail recipients defined', $e->getMessage());
        }

        $this->assertEquals([$simulating], SendMissingRecipientsEmail::$calls);
        Mail::assertNothingOutgoing();
    }

    public function test_hook_not_called_with_recipients()
    {
        Mail::fake();

        (new SendMissingRecipientsEmail)->to('one@gmail.com')->handle();

        Mail::assertSent(Custom::class, 1);
        $this->assertEquals([], SendMissingRecipientsEmail::$calls);
    }

    #[DataProvider('providerSimulating')]
    public function test_hook_returning_empty_array_sends_nothing($simulating)
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn () => [];
        Mail::fake();

        // cc are ignored, as there is no email to send
        $result = $this->execute((new SendMissingRecipientsEmail)->cc('cc@gmail.com'), $simulating);

        $this->assertEquals([$simulating], SendMissingRecipientsEmail::$calls);
        Mail::assertNothingOutgoing();
        if ($simulating) {
            $this->assertEquals([], $result);
        }
    }

    #[DataProvider('providerSimulating')]
    public function test_hook_returning_empty_array_still_validates_addresses($simulating)
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn () => [];

        $this->expectException(RfcComplianceException::class);

        $this->execute((new SendMissingRecipientsEmail)->cc('invalid'), $simulating);
    }

    public function test_hook_can_throw_its_own_exception()
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn () => throw new \LogicException('custom');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('custom');

        (new SendMissingRecipientsEmail)->handle();
    }

    #[DataProvider('providerSimulating')]
    public function test_hook_returning_fallback_recipients($simulating)
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn ($emailData) => $emailData->cc;
        Mail::fake();

        $result = $this->execute((new SendMissingRecipientsEmail)->cc(['one@gmail.com', 'two@gmail.com']), $simulating);

        if ($simulating) {
            Mail::assertNothingOutgoing();
            $this->assertEquals(['one@gmail.com', 'two@gmail.com'], array_map(fn ($simulation) => $simulation['to']->address, $result));
        } else {
            Mail::assertSent(Custom::class, 2);
            Mail::assertSent(Custom::class, fn (Custom $mail) => $mail->hasTo('one@gmail.com') && $mail->hasCc('two@gmail.com'));
        }
    }

    public function test_hook_returning_single_recipient()
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn () => ['email' => 'admin@gmail.com', 'name' => 'Admin'];

        $simulations = (new SendMissingRecipientsEmail)->simulate();

        $this->assertCount(1, $simulations);
        $this->assertEquals(new Address('admin@gmail.com', 'Admin'), $simulations[0]['to']);
    }

    public function test_hook_fallback_recipients_are_grouped()
    {
        SendMissingRecipientsEmail::$onMissingRecipients = fn () => ['one@gmail.com', 'two@gmail.com'];

        $simulations = (new SendMissingRecipientsEmail)->groupRecipients(true)->simulate();

        $this->assertCount(1, $simulations);
        $this->assertEquals(
            ['one@gmail.com', 'two@gmail.com'],
            array_map(fn (Address $address) => $address->address, $simulations[0]['to']),
        );
    }
}

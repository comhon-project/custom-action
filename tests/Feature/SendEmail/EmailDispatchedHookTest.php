<?php

namespace Tests\Feature\SendEmail;

use App\Actions\SendDispatchTrackingEmail;
use Comhon\CustomAction\Actions\Email\Mailable\Custom;
use Comhon\CustomAction\Facades\CustomActionModelResolver;
use Comhon\CustomAction\Models\DefaultSetting;
use Comhon\CustomAction\Models\LocalizedSetting;
use Comhon\CustomAction\Models\ManualAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\SetUpWithModelRegistrationTrait;
use Tests\TestCase;

class EmailDispatchedHookTest extends TestCase
{
    use RefreshDatabase;
    use SetUpWithModelRegistrationTrait {
        setUp as setUpWithModelRegistration;
    }

    protected function setUp(): void
    {
        $this->setUpWithModelRegistration();

        CustomActionModelResolver::bind('send-dispatch-tracking-email', SendDispatchTrackingEmail::class);
        SendDispatchTrackingEmail::$dispatched = [];

        ManualAction::factory(['type' => 'send-dispatch-tracking-email'])
            ->has(
                DefaultSetting::factory(['settings' => []])->has(
                    LocalizedSetting::factory([
                        'locale' => 'en',
                        'settings' => ['subject' => 'subject {{ name }}', 'body' => 'body {{ name }}'],
                    ]),
                    'localizedSettings',
                ),
                'defaultSetting'
            )->create();
    }

    private function makeAction(): SendDispatchTrackingEmail
    {
        $action = new SendDispatchTrackingEmail;
        $action->name = 'john';

        return $action;
    }

    public function test_hook_called_after_each_email_is_sent()
    {
        Mail::fake();

        $this->makeAction()->to(['one@gmail.com', 'two@gmail.com'])->cc('cc@gmail.com')->bcc('bcc@gmail.com')->handle();

        Mail::assertSent(Custom::class, 2);
        $this->assertCount(2, SendDispatchTrackingEmail::$dispatched);
        foreach (['one@gmail.com', 'two@gmail.com'] as $index => $email) {
            $dispatched = SendDispatchTrackingEmail::$dispatched[$index];
            $this->assertEquals($email, $dispatched['to']->address);
            $this->assertEquals(['cc@gmail.com'], array_map(fn (Address $address) => $address->address, $dispatched['cc']));
            $this->assertEquals(['bcc@gmail.com'], array_map(fn (Address $address) => $address->address, $dispatched['bcc']));
            $this->assertEquals('subject john', $dispatched['subject']);
            $this->assertEquals('body john', $dispatched['body']);
        }
    }

    public function test_hook_called_after_each_email_is_queued()
    {
        Mail::fake();

        $this->makeAction()->to(['one@gmail.com', 'two@gmail.com'])->asynchronously()->handle();

        Mail::assertQueued(Custom::class, 2);
        $this->assertCount(2, SendDispatchTrackingEmail::$dispatched);
        $this->assertEquals('subject john', SendDispatchTrackingEmail::$dispatched[0]['subject']);
    }

    public function test_hook_called_with_real_queue_and_mailer()
    {
        // real queue and mailer: the queued mail is serialized, then sent
        config(['queue.default' => 'sync', 'mail.default' => 'array']);

        $this->makeAction()->to('one@gmail.com')->asynchronously()->handle();

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertCount(1, SendDispatchTrackingEmail::$dispatched);
        $this->assertEquals($messages[0]->getOriginalMessage()->getSubject(), SendDispatchTrackingEmail::$dispatched[0]['subject']);
    }

    public function test_hook_called_once_for_grouped_recipients()
    {
        Mail::fake();

        $this->makeAction()->to(['one@gmail.com', 'two@gmail.com'])->groupRecipients(true)->handle();

        $this->assertCount(1, SendDispatchTrackingEmail::$dispatched);
        $this->assertEquals(
            ['one@gmail.com', 'two@gmail.com'],
            array_map(fn (Address $address) => $address->address, SendDispatchTrackingEmail::$dispatched[0]['to']),
        );
    }

    public function test_hook_called_after_commit_with_send_after_commit()
    {
        Mail::fake();

        DB::transaction(function () {
            $this->makeAction()->to('one@gmail.com')->sendAfterCommit()->handle();

            $this->assertCount(0, SendDispatchTrackingEmail::$dispatched);
        });

        $this->assertCount(1, SendDispatchTrackingEmail::$dispatched);
    }

    public function test_hook_not_called_if_transaction_is_rolled_back()
    {
        Mail::fake();

        DB::beginTransaction();
        $this->makeAction()->to('one@gmail.com')->sendAfterCommit()->handle();
        DB::rollBack();

        Mail::assertNothingSent();
        $this->assertCount(0, SendDispatchTrackingEmail::$dispatched);
    }
}

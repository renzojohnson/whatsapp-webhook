<?php

/**
 * WhatsApp Webhook
 *
 * @package   RenzoJohnson\WhatsAppWebhook
 * @author    Renzo Johnson <hello@renzojohnson.com>
 * @copyright 2026 Renzo Johnson
 * @license   MIT
 * @link      https://renzojohnson.com
 */

declare(strict_types=1);

namespace RenzoJohnson\WhatsAppWebhook\Tests;

use PHPUnit\Framework\TestCase;
use RenzoJohnson\WhatsAppWebhook\MessageType;
use RenzoJohnson\WhatsAppWebhook\Notification\MessageNotification;
use RenzoJohnson\WhatsAppWebhook\Notification\StatusNotification;
use RenzoJohnson\WhatsAppWebhook\StatusType;
use RenzoJohnson\WhatsAppWebhook\WebhookException;
use RenzoJohnson\WhatsAppWebhook\WebhookHandler;

final class WebhookHandlerTest extends TestCase
{
    private WebhookHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new WebhookHandler();
    }

    // --- Signature Verification ---

    public function testVerifySignatureWithValidHmac(): void
    {
        $handler = new WebhookHandler('my-app-secret');
        $body = '{"test":"data"}';
        $hash = hash_hmac('sha256', $body, 'my-app-secret');

        $this->assertTrue($handler->verifySignature($body, 'sha256=' . $hash));
    }

    public function testVerifySignatureWithInvalidHmac(): void
    {
        $handler = new WebhookHandler('my-app-secret');

        $this->assertFalse($handler->verifySignature('body', 'sha256=invalid'));
    }

    public function testVerifySignatureWithMissingPrefix(): void
    {
        $handler = new WebhookHandler('my-app-secret');

        $this->assertFalse($handler->verifySignature('body', 'nope'));
    }

    public function testVerifySignatureWithNoSecret(): void
    {
        $this->assertTrue($this->handler->verifySignature('body', 'anything'));
    }

    // --- Verification Challenge ---

    public function testHandleVerificationWithValidToken(): void
    {
        $result = $this->handler->handleVerification([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'my-token',
            'hub_challenge' => 'challenge-string',
        ], 'my-token');

        $this->assertSame('challenge-string', $result);
    }

    public function testHandleVerificationWithInvalidToken(): void
    {
        $result = $this->handler->handleVerification([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong-token',
            'hub_challenge' => 'challenge-string',
        ], 'my-token');

        $this->assertNull($result);
    }

    public function testHandleVerificationWithWrongMode(): void
    {
        $result = $this->handler->handleVerification([
            'hub_mode' => 'unsubscribe',
            'hub_verify_token' => 'my-token',
            'hub_challenge' => 'challenge-string',
        ], 'my-token');

        $this->assertNull($result);
    }

    // --- Parse Text Message ---

    public function testParseTextMessage(): void
    {
        $payload = $this->buildMessagePayload('text', [
            'text' => ['body' => 'Hello World'],
        ]);

        $notifications = $this->handler->parse($payload);

        $this->assertCount(1, $notifications);
        $msg = $notifications[0];
        $this->assertInstanceOf(MessageNotification::class, $msg);
        $this->assertSame(MessageType::Text, $msg->type);
        $this->assertSame('Hello World', $msg->text());
        $this->assertSame('16315551234', $msg->from);
        $this->assertSame('wamid.TEST123', $msg->id);
        $this->assertTrue($msg->isText());
        $this->assertFalse($msg->isMedia());
    }

    // --- Parse Image Message ---

    public function testParseImageMessage(): void
    {
        $payload = $this->buildMessagePayload('image', [
            'image' => [
                'id' => 'img-123',
                'mime_type' => 'image/jpeg',
                'caption' => 'My photo',
            ],
        ]);

        $notifications = $this->handler->parse($payload);

        $msg = $notifications[0];
        $this->assertSame(MessageType::Image, $msg->type);
        $this->assertSame('img-123', $msg->mediaId());
        $this->assertSame('image/jpeg', $msg->mediaMimeType());
        $this->assertSame('My photo', $msg->caption());
        $this->assertTrue($msg->isMedia());
    }

    // --- Parse Document Message ---

    public function testParseDocumentMessage(): void
    {
        $payload = $this->buildMessagePayload('document', [
            'document' => [
                'id' => 'doc-456',
                'mime_type' => 'application/pdf',
                'filename' => 'invoice.pdf',
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertSame('doc-456', $msg->mediaId());
        $this->assertSame('invoice.pdf', $msg->filename());
    }

    // --- Parse Location Message ---

    public function testParseLocationMessage(): void
    {
        $payload = $this->buildMessagePayload('location', [
            'location' => [
                'latitude' => 28.5383,
                'longitude' => -81.3792,
                'name' => 'Orlando',
                'address' => 'Orlando, FL',
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertTrue($msg->isLocation());
        $this->assertEqualsWithDelta(28.5383, $msg->latitude(), 0.0001);
        $this->assertEqualsWithDelta(-81.3792, $msg->longitude(), 0.0001);
        $this->assertSame('Orlando', $msg->locationName());
        $this->assertSame('Orlando, FL', $msg->locationAddress());
    }

    // --- Parse Button Reply ---

    public function testParseButtonMessage(): void
    {
        $payload = $this->buildMessagePayload('button', [
            'button' => [
                'text' => 'Yes',
                'payload' => 'yes-payload',
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertSame(MessageType::Button, $msg->type);
        $this->assertSame('Yes', $msg->buttonText());
        $this->assertSame('yes-payload', $msg->buttonPayload());
    }

    // --- Parse Interactive Button Reply ---

    public function testParseInteractiveButtonReply(): void
    {
        $payload = $this->buildMessagePayload('interactive', [
            'interactive' => [
                'type' => 'button_reply',
                'button_reply' => [
                    'id' => 'btn-1',
                    'title' => 'Confirm',
                ],
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertTrue($msg->isInteractive());
        $this->assertSame('button_reply', $msg->interactiveType());
        $this->assertSame('btn-1', $msg->interactiveButtonId());
        $this->assertSame('Confirm', $msg->interactiveButtonTitle());
    }

    // --- Parse Interactive List Reply ---

    public function testParseInteractiveListReply(): void
    {
        $payload = $this->buildMessagePayload('interactive', [
            'interactive' => [
                'type' => 'list_reply',
                'list_reply' => [
                    'id' => 'list-1',
                    'title' => 'Option A',
                    'description' => 'First option',
                ],
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertSame('list_reply', $msg->interactiveType());
        $this->assertSame('list-1', $msg->interactiveListId());
        $this->assertSame('Option A', $msg->interactiveListTitle());
        $this->assertSame('First option', $msg->interactiveListDescription());
    }

    // --- Parse Reaction ---

    public function testParseReactionMessage(): void
    {
        $payload = $this->buildMessagePayload('reaction', [
            'reaction' => [
                'message_id' => 'wamid.ORIGINAL',
                'emoji' => "\u{1F44D}",
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertTrue($msg->isReaction());
        $this->assertSame('wamid.ORIGINAL', $msg->reactionMessageId());
    }

    // --- Parse Forwarded Message ---

    public function testParseForwardedMessage(): void
    {
        $payload = $this->buildMessagePayload('text', [
            'text' => ['body' => 'Forwarded text'],
            'context' => [
                'from' => '16505551234',
                'id' => 'wamid.CONTEXT',
                'forwarded' => true,
                'frequently_forwarded' => true,
            ],
        ]);

        $msg = $this->handler->parse($payload)[0];
        $this->assertTrue($msg->isForwarded());
        $this->assertTrue($msg->isFrequentlyForwarded());
        $this->assertSame('wamid.CONTEXT', $msg->contextMessageId());
        $this->assertSame('16505551234', $msg->contextFrom());
    }

    // --- Parse Status Notification ---

    public function testParseStatusDelivered(): void
    {
        $payload = $this->buildStatusPayload('delivered');

        $notifications = $this->handler->parse($payload);

        $this->assertCount(1, $notifications);
        $status = $notifications[0];
        $this->assertInstanceOf(StatusNotification::class, $status);
        $this->assertTrue($status->isSent());
        $this->assertTrue($status->isDelivered());
        $this->assertFalse($status->isRead());
        $this->assertFalse($status->isFailed());
    }

    public function testParseStatusRead(): void
    {
        $status = $this->handler->parse($this->buildStatusPayload('read'))[0];
        $this->assertTrue($status->isRead());
        $this->assertTrue($status->isDelivered());
        $this->assertTrue($status->isSent());
    }

    public function testParseStatusFailed(): void
    {
        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'WABA_ID',
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550001111',
                            'phone_number_id' => 'PHONE_ID',
                        ],
                        'statuses' => [[
                            'id' => 'wamid.FAIL',
                            'status' => 'failed',
                            'timestamp' => '1669233778',
                            'recipient_id' => '16315551234',
                            'errors' => [[
                                'code' => 131053,
                                'title' => 'Media upload error',
                            ]],
                        ]],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ]);

        $status = $this->handler->parse($payload)[0];
        $this->assertTrue($status->isFailed());
        $this->assertTrue($status->hasErrors());
        $this->assertSame(131053, $status->errorCode());
        $this->assertSame('Media upload error', $status->errorTitle());
    }

    // --- Parse Status with Pricing ---

    public function testParseStatusWithPricing(): void
    {
        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'WABA_ID',
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550001111',
                            'phone_number_id' => 'PHONE_ID',
                        ],
                        'statuses' => [[
                            'id' => 'wamid.PRICED',
                            'status' => 'delivered',
                            'timestamp' => '1690327464',
                            'recipient_id' => '16315551234',
                            'conversation' => [
                                'id' => 'CONV_ID',
                                'origin' => ['type' => 'marketing'],
                            ],
                            'pricing' => [
                                'billable' => true,
                                'pricing_model' => 'CBP',
                                'category' => 'marketing',
                            ],
                        ]],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ]);

        $status = $this->handler->parse($payload)[0];
        $this->assertTrue($status->isBillable());
        $this->assertSame('marketing', $status->pricingCategory());
        $this->assertSame('CBP', $status->pricingModel());
        $this->assertSame('CONV_ID', $status->conversationId());
        $this->assertSame('marketing', $status->conversationOrigin());
    }

    // --- Listeners ---

    public function testOnMessageListenerDispatches(): void
    {
        $received = null;

        $this->handler->onMessage(MessageType::Text, function (MessageNotification $msg) use (&$received) {
            $received = $msg;
        });

        $this->handler->handle($this->buildMessagePayload('text', [
            'text' => ['body' => 'Listener test'],
        ]));

        $this->assertNotNull($received);
        $this->assertSame('Listener test', $received->text());
    }

    public function testOnAnyMessageListenerDispatches(): void
    {
        $count = 0;

        $this->handler->onAnyMessage(function () use (&$count) {
            $count++;
        });

        $this->handler->handle($this->buildMessagePayload('text', [
            'text' => ['body' => 'Test'],
        ]));

        $this->assertSame(1, $count);
    }

    public function testOnStatusListenerDispatches(): void
    {
        $received = null;

        $this->handler->onStatus(StatusType::Delivered, function (StatusNotification $s) use (&$received) {
            $received = $s;
        });

        $this->handler->handle($this->buildStatusPayload('delivered'));

        $this->assertNotNull($received);
        $this->assertTrue($received->isDelivered());
    }

    public function testOnAnyStatusListenerDispatches(): void
    {
        $count = 0;

        $this->handler->onAnyStatus(function () use (&$count) {
            $count++;
        });

        $this->handler->handle($this->buildStatusPayload('sent'));

        $this->assertSame(1, $count);
    }

    public function testListenerNotCalledForWrongType(): void
    {
        $called = false;

        $this->handler->onMessage(MessageType::Image, function () use (&$called) {
            $called = true;
        });

        $this->handler->handle($this->buildMessagePayload('text', [
            'text' => ['body' => 'Not an image'],
        ]));

        $this->assertFalse($called);
    }

    // --- Fluent Interface ---

    public function testFluentInterface(): void
    {
        $result = $this->handler
            ->onMessage(MessageType::Text, function () {})
            ->onAnyMessage(function () {})
            ->onStatus(StatusType::Read, function () {})
            ->onAnyStatus(function () {});

        $this->assertSame($this->handler, $result);
    }

    // --- Error Handling ---

    public function testParseInvalidJsonThrows(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Invalid JSON');

        $this->handler->parse('not json');
    }

    public function testParseWrongObjectTypeThrows(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Invalid webhook object type');

        $this->handler->parse('{"object":"instagram"}');
    }

    public function testParseEmptyEntryThrows(): void
    {
        $this->expectException(WebhookException::class);
        $this->expectExceptionMessage('Empty webhook entry');

        $this->handler->parse('{"object":"whatsapp_business_account","entry":[]}');
    }

    public function testParseAcceptsArray(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'WABA_ID',
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550001111',
                            'phone_number_id' => 'PHONE_ID',
                        ],
                        'messages' => [[
                            'from' => '16315551234',
                            'id' => 'wamid.ARR',
                            'timestamp' => '1669233778',
                            'type' => 'text',
                            'text' => ['body' => 'Array input'],
                        ]],
                        'contacts' => [[
                            'profile' => ['name' => 'Test'],
                            'wa_id' => '16315551234',
                        ]],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ];

        $notifications = $this->handler->parse($payload);
        $this->assertCount(1, $notifications);
        $this->assertSame('Array input', $notifications[0]->text());
    }

    // --- Contact Info ---

    public function testContactInfo(): void
    {
        $msg = $this->handler->parse($this->buildMessagePayload('text', [
            'text' => ['body' => 'Hi'],
        ]))[0];

        $this->assertSame('16315551234', $msg->contact->waId);
        $this->assertSame('Test User', $msg->contact->name);
        $this->assertSame('PHONE_NUMBER_ID', $msg->phoneNumberId);
        $this->assertSame('15550001111', $msg->displayPhoneNumber);
    }

    // --- Summary ---

    public function testMessageSummary(): void
    {
        $msg = $this->handler->parse($this->buildMessagePayload('text', [
            'text' => ['body' => 'Hello'],
        ]))[0];

        $summary = $msg->getSummary();
        $this->assertStringContainsString('text', $summary);
        $this->assertStringContainsString('16315551234', $summary);
        $this->assertStringContainsString('Hello', $summary);
    }

    public function testStatusSummary(): void
    {
        $status = $this->handler->parse($this->buildStatusPayload('delivered'))[0];
        $summary = $status->getSummary();
        $this->assertStringContainsString('delivered', $summary);
        $this->assertStringContainsString('16315551234', $summary);
    }

    // --- Helpers ---

    /**
     * @param array<string, mixed> $extra
     */
    private function buildMessagePayload(string $type, array $extra): string
    {
        $message = array_merge([
            'from' => '16315551234',
            'id' => 'wamid.TEST123',
            'timestamp' => '1669233778',
            'type' => $type,
        ], $extra);

        return json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'WABA_ID',
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550001111',
                            'phone_number_id' => 'PHONE_NUMBER_ID',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => 'Test User'],
                            'wa_id' => '16315551234',
                        ]],
                        'messages' => [$message],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ]);
    }

    private function buildStatusPayload(string $status): string
    {
        return json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'WABA_ID',
                'changes' => [[
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15550001111',
                            'phone_number_id' => 'PHONE_NUMBER_ID',
                        ],
                        'statuses' => [[
                            'id' => 'wamid.STATUS1',
                            'status' => $status,
                            'timestamp' => '1669233778',
                            'recipient_id' => '16315551234',
                        ]],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ]);
    }
}

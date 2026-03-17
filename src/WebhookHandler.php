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

namespace RenzoJohnson\WhatsAppWebhook;

use RenzoJohnson\WhatsAppWebhook\Notification\Contact;
use RenzoJohnson\WhatsAppWebhook\Notification\MessageNotification;
use RenzoJohnson\WhatsAppWebhook\Notification\StatusNotification;

final class WebhookHandler
{
    private string $appSecret;

    /** @var array<string, list<callable>> */
    private array $messageListeners = [];

    /** @var list<callable> */
    private array $anyMessageListeners = [];

    /** @var array<string, list<callable>> */
    private array $statusListeners = [];

    /** @var list<callable> */
    private array $anyStatusListeners = [];

    public function __construct(string $appSecret = '')
    {
        $this->appSecret = $appSecret;
    }

    /**
     * Verify the X-Hub-Signature-256 header against the raw payload body.
     */
    public function verifySignature(string $rawBody, string $signatureHeader): bool
    {
        if ($this->appSecret === '') {
            return true;
        }

        if (!str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $this->appSecret);
        $actual = substr($signatureHeader, 7);

        return hash_equals($expected, $actual);
    }

    /**
     * Handle Meta's webhook verification challenge (GET request).
     *
     * @param array<string, string> $queryParams Typically $_GET
     */
    public function handleVerification(array $queryParams, string $verifyToken): ?string
    {
        $mode = $queryParams['hub_mode'] ?? '';
        $token = $queryParams['hub_verify_token'] ?? '';
        $challenge = $queryParams['hub_challenge'] ?? '';

        if ($mode === 'subscribe' && hash_equals($verifyToken, $token)) {
            return $challenge;
        }

        return null;
    }

    /**
     * Register a listener for a specific message type.
     */
    public function onMessage(MessageType $type, callable $listener): self
    {
        $this->messageListeners[$type->value][] = $listener;

        return $this;
    }

    /**
     * Register a listener for all message types.
     */
    public function onAnyMessage(callable $listener): self
    {
        $this->anyMessageListeners[] = $listener;

        return $this;
    }

    /**
     * Register a listener for a specific status type.
     */
    public function onStatus(StatusType $type, callable $listener): self
    {
        $this->statusListeners[$type->value][] = $listener;

        return $this;
    }

    /**
     * Register a listener for all status types.
     */
    public function onAnyStatus(callable $listener): self
    {
        $this->anyStatusListeners[] = $listener;

        return $this;
    }

    /**
     * Parse a raw JSON string or decoded array into notifications and dispatch to listeners.
     *
     * @param string|array<string, mixed> $payload Raw JSON string or decoded array
     * @return list<MessageNotification|StatusNotification>
     */
    public function handle(string|array $payload): array
    {
        $notifications = $this->parse($payload);

        foreach ($notifications as $notification) {
            $this->dispatch($notification);
        }

        return $notifications;
    }

    /**
     * Parse without dispatching to listeners.
     *
     * @param string|array<string, mixed> $payload Raw JSON string or decoded array
     * @return list<MessageNotification|StatusNotification>
     */
    public function parse(string|array $payload): array
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);

            if (!is_array($decoded)) {
                throw new WebhookException('Invalid JSON payload.');
            }

            $payload = $decoded;
        }

        if (($payload['object'] ?? '') !== 'whatsapp_business_account') {
            throw new WebhookException('Invalid webhook object type.');
        }

        $entries = $payload['entry'] ?? [];

        if ($entries === []) {
            throw new WebhookException('Empty webhook entry.');
        }

        $notifications = [];

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];
                $metadata = $value['metadata'] ?? [];

                $notifications = array_merge(
                    $notifications,
                    $this->parseMessages($value, $metadata),
                    $this->parseStatuses($value, $metadata),
                );
            }
        }

        return $notifications;
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $metadata
     * @return list<MessageNotification>
     */
    private function parseMessages(array $value, array $metadata): array
    {
        $messages = $value['messages'] ?? [];
        $contacts = $value['contacts'] ?? [];

        if ($messages === []) {
            return [];
        }

        $contact = isset($contacts[0])
            ? Contact::fromPayload($contacts[0])
            : new Contact('', '');

        $notifications = [];

        foreach ($messages as $message) {
            $notifications[] = MessageNotification::fromPayload($message, $contact, $metadata);
        }

        return $notifications;
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $metadata
     * @return list<StatusNotification>
     */
    private function parseStatuses(array $value, array $metadata): array
    {
        $statuses = $value['statuses'] ?? [];

        if ($statuses === []) {
            return [];
        }

        $notifications = [];

        foreach ($statuses as $status) {
            $notifications[] = StatusNotification::fromPayload($status, $metadata);
        }

        return $notifications;
    }

    private function dispatch(MessageNotification|StatusNotification $notification): void
    {
        if ($notification instanceof MessageNotification) {
            foreach ($this->anyMessageListeners as $listener) {
                $listener($notification);
            }

            foreach ($this->messageListeners[$notification->type->value] ?? [] as $listener) {
                $listener($notification);
            }
        }

        if ($notification instanceof StatusNotification) {
            foreach ($this->anyStatusListeners as $listener) {
                $listener($notification);
            }

            foreach ($this->statusListeners[$notification->status->value] ?? [] as $listener) {
                $listener($notification);
            }
        }
    }
}

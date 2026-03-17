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

namespace RenzoJohnson\WhatsAppWebhook\Notification;

use RenzoJohnson\WhatsAppWebhook\StatusType;

final readonly class StatusNotification
{
    /**
     * @param array<int, array<string, mixed>> $errors
     * @param array<string, mixed> $pricing
     * @param array<string, mixed> $conversation
     */
    public function __construct(
        public string $id,
        public string $recipientId,
        public StatusType $status,
        public string $timestamp,
        public string $phoneNumberId,
        public string $displayPhoneNumber,
        private array $errors = [],
        private array $pricing = [],
        private array $conversation = [],
    ) {
    }

    /**
     * @param array<string, mixed> $statusData
     * @param array<string, mixed> $metadata
     */
    public static function fromPayload(array $statusData, array $metadata): self
    {
        return new self(
            id: $statusData['id'] ?? '',
            recipientId: $statusData['recipient_id'] ?? '',
            status: StatusType::fromString($statusData['status'] ?? 'failed'),
            timestamp: (string) ($statusData['timestamp'] ?? ''),
            phoneNumberId: $metadata['phone_number_id'] ?? '',
            displayPhoneNumber: $metadata['display_phone_number'] ?? '',
            errors: $statusData['errors'] ?? [],
            pricing: $statusData['pricing'] ?? [],
            conversation: $statusData['conversation'] ?? [],
        );
    }

    public function isSent(): bool
    {
        return $this->status->isSent();
    }

    public function isDelivered(): bool
    {
        return $this->status->isDelivered();
    }

    public function isRead(): bool
    {
        return $this->status->isRead();
    }

    public function isFailed(): bool
    {
        return $this->status === StatusType::Failed;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function errorCode(): ?int
    {
        return isset($this->errors[0]['code']) ? (int) $this->errors[0]['code'] : null;
    }

    public function errorTitle(): ?string
    {
        return $this->errors[0]['title'] ?? null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function conversationId(): ?string
    {
        return $this->conversation['id'] ?? null;
    }

    public function conversationOrigin(): ?string
    {
        return $this->conversation['origin']['type'] ?? null;
    }

    public function isBusinessInitiated(): bool
    {
        return ($this->conversation['origin']['type'] ?? '') === 'business_initiated';
    }

    public function isCustomerInitiated(): bool
    {
        return ($this->conversation['origin']['type'] ?? '') === 'user_initiated';
    }

    public function isBillable(): bool
    {
        return (bool) ($this->pricing['billable'] ?? false);
    }

    public function pricingCategory(): ?string
    {
        return $this->pricing['category'] ?? null;
    }

    public function pricingModel(): ?string
    {
        return $this->pricing['pricing_model'] ?? null;
    }

    public function getSummary(): string
    {
        $detail = $this->hasErrors()
            ? sprintf('error %d: %s', $this->errorCode() ?? 0, $this->errorTitle() ?? 'unknown')
            : $this->status->value;

        return sprintf(
            '[%s] status %s — recipient %s (%s)',
            date('Y-m-d H:i:s', (int) $this->timestamp),
            $this->status->value,
            $this->recipientId,
            $detail
        );
    }
}

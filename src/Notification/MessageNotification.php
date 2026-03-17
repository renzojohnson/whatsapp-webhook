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

use RenzoJohnson\WhatsAppWebhook\MessageType;

final readonly class MessageNotification
{
    /**
     * @param array<string, mixed> $data Raw message data from the webhook payload
     */
    public function __construct(
        public string $id,
        public string $from,
        public string $timestamp,
        public MessageType $type,
        public Contact $contact,
        public string $phoneNumberId,
        public string $displayPhoneNumber,
        private array $data,
    ) {
    }

    /**
     * @param array<string, mixed> $message
     * @param array<string, mixed> $metadata
     */
    public static function fromPayload(array $message, Contact $contact, array $metadata): self
    {
        return new self(
            id: $message['id'] ?? '',
            from: $message['from'] ?? '',
            timestamp: (string) ($message['timestamp'] ?? ''),
            type: MessageType::fromString($message['type'] ?? 'unknown'),
            contact: $contact,
            phoneNumberId: $metadata['phone_number_id'] ?? '',
            displayPhoneNumber: $metadata['display_phone_number'] ?? '',
            data: $message,
        );
    }

    public function text(): ?string
    {
        return $this->data['text']['body'] ?? null;
    }

    public function mediaId(): ?string
    {
        $key = $this->type->value;

        return $this->data[$key]['id'] ?? null;
    }

    public function mediaMimeType(): ?string
    {
        $key = $this->type->value;

        return $this->data[$key]['mime_type'] ?? null;
    }

    public function caption(): ?string
    {
        $key = $this->type->value;

        return $this->data[$key]['caption'] ?? null;
    }

    public function filename(): ?string
    {
        return $this->data['document']['filename'] ?? null;
    }

    public function latitude(): ?float
    {
        return isset($this->data['location']['latitude'])
            ? (float) $this->data['location']['latitude']
            : null;
    }

    public function longitude(): ?float
    {
        return isset($this->data['location']['longitude'])
            ? (float) $this->data['location']['longitude']
            : null;
    }

    public function locationName(): ?string
    {
        return $this->data['location']['name'] ?? null;
    }

    public function locationAddress(): ?string
    {
        return $this->data['location']['address'] ?? null;
    }

    public function buttonText(): ?string
    {
        return $this->data['button']['text'] ?? null;
    }

    public function buttonPayload(): ?string
    {
        return $this->data['button']['payload'] ?? null;
    }

    public function interactiveType(): ?string
    {
        return $this->data['interactive']['type'] ?? null;
    }

    public function interactiveButtonId(): ?string
    {
        return $this->data['interactive']['button_reply']['id'] ?? null;
    }

    public function interactiveButtonTitle(): ?string
    {
        return $this->data['interactive']['button_reply']['title'] ?? null;
    }

    public function interactiveListId(): ?string
    {
        return $this->data['interactive']['list_reply']['id'] ?? null;
    }

    public function interactiveListTitle(): ?string
    {
        return $this->data['interactive']['list_reply']['title'] ?? null;
    }

    public function interactiveListDescription(): ?string
    {
        return $this->data['interactive']['list_reply']['description'] ?? null;
    }

    public function reactionEmoji(): ?string
    {
        return $this->data['reaction']['emoji'] ?? null;
    }

    public function reactionMessageId(): ?string
    {
        return $this->data['reaction']['message_id'] ?? null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function contacts(): array
    {
        return $this->data['contacts'] ?? [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function orderProducts(): array
    {
        return $this->data['order']['product_items'] ?? [];
    }

    public function contextMessageId(): ?string
    {
        return $this->data['context']['id'] ?? null;
    }

    public function contextFrom(): ?string
    {
        return $this->data['context']['from'] ?? null;
    }

    public function isForwarded(): bool
    {
        return (bool) ($this->data['context']['forwarded'] ?? false);
    }

    public function isFrequentlyForwarded(): bool
    {
        return (bool) ($this->data['context']['frequently_forwarded'] ?? false);
    }

    public function isText(): bool
    {
        return $this->type === MessageType::Text;
    }

    public function isMedia(): bool
    {
        return in_array($this->type, [
            MessageType::Image,
            MessageType::Video,
            MessageType::Audio,
            MessageType::Document,
            MessageType::Sticker,
        ], true);
    }

    public function isInteractive(): bool
    {
        return $this->type === MessageType::Interactive;
    }

    public function isReaction(): bool
    {
        return $this->type === MessageType::Reaction;
    }

    public function isLocation(): bool
    {
        return $this->type === MessageType::Location;
    }

    /**
     * @return array<string, mixed>
     */
    public function rawData(): array
    {
        return $this->data;
    }

    public function getSummary(): string
    {
        $detail = match ($this->type) {
            MessageType::Text => $this->text() ?? '',
            MessageType::Image, MessageType::Video, MessageType::Audio,
            MessageType::Document, MessageType::Sticker => $this->mediaId() ?? '',
            MessageType::Location => sprintf('%.4f,%.4f', $this->latitude(), $this->longitude()),
            MessageType::Button => $this->buttonText() ?? '',
            MessageType::Reaction => $this->reactionEmoji() ?? '',
            default => '',
        };

        $preview = mb_strlen($detail) > 50 ? mb_substr($detail, 0, 50) . '...' : $detail;

        return sprintf(
            '[%s] %s from %s: %s',
            date('Y-m-d H:i:s', (int) $this->timestamp),
            $this->type->value,
            $this->from,
            $preview
        );
    }
}

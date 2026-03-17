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

final readonly class Contact
{
    public function __construct(
        public string $waId,
        public string $name,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromPayload(array $data): self
    {
        return new self(
            waId: $data['wa_id'] ?? '',
            name: $data['profile']['name'] ?? '',
        );
    }
}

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

enum StatusType: string
{
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public static function fromString(string $status): self
    {
        return self::tryFrom($status) ?? self::Failed;
    }

    public function isSent(): bool
    {
        return match ($this) {
            self::Sent, self::Delivered, self::Read => true,
            self::Failed => false,
        };
    }

    public function isDelivered(): bool
    {
        return match ($this) {
            self::Delivered, self::Read => true,
            self::Sent, self::Failed => false,
        };
    }

    public function isRead(): bool
    {
        return $this === self::Read;
    }
}

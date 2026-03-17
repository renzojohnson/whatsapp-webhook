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

enum MessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Document = 'document';
    case Sticker = 'sticker';
    case Location = 'location';
    case Contacts = 'contacts';
    case Button = 'button';
    case Interactive = 'interactive';
    case Reaction = 'reaction';
    case Order = 'order';
    case System = 'system';
    case Unknown = 'unknown';

    public static function fromString(string $type): self
    {
        return self::tryFrom($type) ?? self::Unknown;
    }
}

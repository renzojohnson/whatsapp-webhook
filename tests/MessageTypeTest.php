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

final class MessageTypeTest extends TestCase
{
    public function testAllCasesExist(): void
    {
        $this->assertCount(14, MessageType::cases());
    }

    public function testFromStringWithValidType(): void
    {
        $this->assertSame(MessageType::Text, MessageType::fromString('text'));
        $this->assertSame(MessageType::Image, MessageType::fromString('image'));
        $this->assertSame(MessageType::Video, MessageType::fromString('video'));
        $this->assertSame(MessageType::Audio, MessageType::fromString('audio'));
        $this->assertSame(MessageType::Document, MessageType::fromString('document'));
        $this->assertSame(MessageType::Sticker, MessageType::fromString('sticker'));
        $this->assertSame(MessageType::Location, MessageType::fromString('location'));
        $this->assertSame(MessageType::Contacts, MessageType::fromString('contacts'));
        $this->assertSame(MessageType::Button, MessageType::fromString('button'));
        $this->assertSame(MessageType::Interactive, MessageType::fromString('interactive'));
        $this->assertSame(MessageType::Reaction, MessageType::fromString('reaction'));
        $this->assertSame(MessageType::Order, MessageType::fromString('order'));
        $this->assertSame(MessageType::System, MessageType::fromString('system'));
    }

    public function testFromStringWithUnknownType(): void
    {
        $this->assertSame(MessageType::Unknown, MessageType::fromString('nonexistent'));
    }

    public function testBackedValues(): void
    {
        $this->assertSame('text', MessageType::Text->value);
        $this->assertSame('interactive', MessageType::Interactive->value);
    }
}

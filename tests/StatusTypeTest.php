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
use RenzoJohnson\WhatsAppWebhook\StatusType;

final class StatusTypeTest extends TestCase
{
    public function testAllCasesExist(): void
    {
        $this->assertCount(4, StatusType::cases());
    }

    public function testSentImpliesOnlySent(): void
    {
        $this->assertTrue(StatusType::Sent->isSent());
        $this->assertFalse(StatusType::Sent->isDelivered());
        $this->assertFalse(StatusType::Sent->isRead());
    }

    public function testDeliveredImpliesSent(): void
    {
        $this->assertTrue(StatusType::Delivered->isSent());
        $this->assertTrue(StatusType::Delivered->isDelivered());
        $this->assertFalse(StatusType::Delivered->isRead());
    }

    public function testReadImpliesAll(): void
    {
        $this->assertTrue(StatusType::Read->isSent());
        $this->assertTrue(StatusType::Read->isDelivered());
        $this->assertTrue(StatusType::Read->isRead());
    }

    public function testFailedImpliesNone(): void
    {
        $this->assertFalse(StatusType::Failed->isSent());
        $this->assertFalse(StatusType::Failed->isDelivered());
        $this->assertFalse(StatusType::Failed->isRead());
    }

    public function testFromStringWithUnknown(): void
    {
        $this->assertSame(StatusType::Failed, StatusType::fromString('bogus'));
    }
}

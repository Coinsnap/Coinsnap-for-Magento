<?php
declare(strict_types=1);

namespace Coinsnap\Payment\Test\Unit;

use Coinsnap\Payment\Model\Webhook\Connection;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Model/Webhook/Connection.php';

// A payment starts only when the webhook registered for the provider, store and URL in use is stored with its
// secret: without it the shop is never told that the invoice was paid. Stored state only, no API call.
class PaymentNeedsWebhookTest extends TestCase
{
    public function testAStoredWebhookWithItsSecretIsConnected(): void
    {
        // The record as registerWebhook() has stored it since 1.2.0: sites that are connected keep working.
        $this->assertTrue(Connection::isConnected(['id' => 'wh1', 'secret' => 'whsec', 'url' => 'https://shop.example/coinsnap/standard/webhook']));
    }

    public function testNothingStoredIsNotConnected(): void
    {
        $this->assertFalse(Connection::isConnected([]));
    }

    public function testARecordWithoutSecretOrIdIsNotConnected(): void
    {
        $this->assertFalse(Connection::isConnected(['id' => 'wh1', 'secret' => '']));
        $this->assertFalse(Connection::isConnected(['id' => 'wh1']));
        $this->assertFalse(Connection::isConnected(['secret' => 'whsec']));
        $this->assertFalse(Connection::isConnected(['id' => ['x'], 'secret' => ['y']]));
    }

    public function testThePaymentPageIsRefusedBeforeAnyInvoiceIsCreated(): void
    {
        // Payment.php needs Magento, so the order of the steps in getCoinsnapUrl() is checked in its source:
        // webhook registration, then the connection check that fails the checkout, then the amount check and the invoice.
        $source = (string) file_get_contents(__DIR__ . '/../../Model/Payment.php');
        $method = substr($source, (int) strpos($source, 'public function getCoinsnapUrl()'));
        $register = strpos($method, '$this->updateWebhookUrl();');
        $check = strpos($method, 'Connection::isConnected($this->storedWebhook())');
        $fail = strpos($method, '$this->failCheckout($order', (int) $check);
        $amount = strpos($method, '$this->checkAmount(');
        $invoice = strpos($method, '->createInvoice(');
        $this->assertNotFalse($check, 'getCoinsnapUrl() checks the stored webhook');
        $this->assertTrue($register < $check && $check < $fail && $fail < $amount && $amount < $invoice);
    }
}

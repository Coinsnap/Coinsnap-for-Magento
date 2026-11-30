<?php
declare(strict_types=1);

namespace Coinsnap\Payment\Test\Unit;

use Coinsnap\Client\Invoice;
use Coinsnap\Http\ClientInterface;
use Coinsnap\Http\Response;
use Coinsnap\Http\ResponseInterface;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Model/library/loader.php';

// The rates service (coingecko): answers with the given status and counts the requests.
class RatesHttpClient implements ClientInterface
{
    public int $requests = 0;

    public function __construct(private int $status)
    {
    }

    public function request(string $method, string $url, array $headers = [], string $body = ''): ResponseInterface
    {
        $this->requests++;
        return new Response($this->status, $this->status === 200 ? '{"rates":{"btc":{"value":1},"eur":{"value":80000}}}' : '{}', []);
    }
}

// With Coinsnap as the provider the amount check must not depend on the rates service: Coinsnap converts the
// amount itself. Before, a rates service that was down or rate-limited made every Coinsnap payment fail.
class RatesIndependentTest extends TestCase
{
    /** @dataProvider failingRates */
    public function testCoinsnapCheckNeedsNoRates(int $status): void
    {
        $http = new RatesHttpClient($status);
        $client = new Invoice('https://app.coinsnap.io', 'key', $http);

        $this->assertTrue($client->checkPaymentData(10.0, 'EUR')['result']);
        $calculation = $client->checkPaymentData(0, 'EUR', 'coinsnap', 'calculation');
        $this->assertTrue($calculation['result']);
        $this->assertSame(0.01, $calculation['min_value']);
        $this->assertSame('amountError', $client->checkPaymentData(0.001, 'EUR')['error']);
        $this->assertSame('currencyError', $client->checkPaymentData(10.0, 'XYZ')['error']);
        $this->assertSame(0, $http->requests, 'no request to the rates service');
    }

    public static function failingRates(): array
    {
        return ['rate limited' => [429], 'server error' => [500]];
    }

    public function testBtcpayStillLoadsTheRates(): void
    {
        $http = new RatesHttpClient(200);
        $result = (new Invoice('https://btcpay.example', 'key', $http))->checkPaymentData(10.0, 'EUR', 'lightning');

        $this->assertTrue($result['result']);
        $this->assertGreaterThan(0, $result['rate']);
        $this->assertSame(1, $http->requests);
    }

    public function testBtcpayWithoutRatesIsStillRefused(): void
    {
        $result = (new Invoice('https://btcpay.example', 'key', new RatesHttpClient(429)))->checkPaymentData(10.0, 'EUR', 'lightning');

        $this->assertFalse($result['result']);
    }
}

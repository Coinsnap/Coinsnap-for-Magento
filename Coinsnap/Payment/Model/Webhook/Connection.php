<?php
declare(strict_types=1);

namespace Coinsnap\Payment\Model\Webhook;

// Whether the stored webhook record (of the provider, store and URL in use) can confirm payments.
class Connection
{
    // Stored state only, no API call: the record must hold the webhook's id and its secret.
    public static function isConnected(array $stored): bool
    {
        return is_string($stored['id'] ?? null) && $stored['id'] !== ''
            && is_string($stored['secret'] ?? null) && $stored['secret'] !== '';
    }
}

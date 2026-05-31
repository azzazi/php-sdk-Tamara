<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Tamara\Client;
use Tamara\Configuration;
use Tamara\Model\Checkout\PaymentOptionsAvailability;
use Tamara\Model\Money;
use Tamara\Request\Checkout\CheckPaymentOptionsAvailabilityRequest;

// -------------------------------------------------------------------
// Configuration – supply via environment variables or edit the defaults
// -------------------------------------------------------------------
$apiUrl   = getenv('TAMARA_API_URL')   ?: 'https://api-sandbox.tamara.co';
$apiToken = getenv('TAMARA_API_TOKEN') ?: '';

if (empty($apiToken)) {
    fwrite(STDERR, "Error: TAMARA_API_TOKEN environment variable is required.\n");
    fwrite(STDERR, "Usage: TAMARA_API_TOKEN=<token> php " . basename(__FILE__) . " [country] [amount] [currency] [phone]\n");
    exit(1);
}

// -------------------------------------------------------------------
// Parameters – accept from CLI args or fall back to sensible defaults
// -------------------------------------------------------------------
$country     = $argv[1] ?? 'SA';
$orderAmount = (float) ($argv[2] ?? 500.00);
$currency    = $argv[3] ?? 'SAR';
$phoneNumber = $argv[4] ?? '+966500000001';
$isVip       = true;

echo "=== Check Payment Options Availability ===\n";
echo "Country      : {$country}\n";
echo "Order Value  : {$orderAmount} {$currency}\n";
echo "Phone Number : {$phoneNumber}\n";
echo "Is VIP       : " . ($isVip ? 'Yes' : 'No') . "\n";
echo "API URL      : {$apiUrl}\n";
echo str_repeat('-', 45) . "\n";

// -------------------------------------------------------------------
// Build the request
// -------------------------------------------------------------------
$orderValue = new Money($orderAmount, $currency);
$paymentOptions = new PaymentOptionsAvailability($country, $orderValue, $phoneNumber, $isVip);
$request = new CheckPaymentOptionsAvailabilityRequest($paymentOptions);

// -------------------------------------------------------------------
// Send the request
// -------------------------------------------------------------------
$configuration = Configuration::create($apiUrl, $apiToken);
$client = Client::create($configuration);

try {
    $response = $client->checkPaymentOptionsAvailability($request);
} catch (\Exception $e) {
    fwrite(STDERR, "Request failed: " . $e->getMessage() . "\n");
    exit(1);
}

// -------------------------------------------------------------------
// Handle the response
// -------------------------------------------------------------------
echo "HTTP Status  : " . $response->getStatusCode() . "\n";

if (!$response->isSuccess()) {
    echo "Error        : " . $response->getMessage() . "\n";

    $errors = $response->getErrors();
    if (!empty($errors)) {
        echo "Details      :\n";
        foreach ($errors as $field => $messages) {
            if (is_array($messages)) {
                foreach ($messages as $msg) {
                    echo "  - [{$field}] {$msg}\n";
                }
            } else {
                echo "  - {$messages}\n";
            }
        }
    }

    exit(1);
}

echo "\nResults:\n";
echo "  Has Available Payment Options : "
    . ($response->hasAvailablePaymentOptions() ? 'Yes' : 'No') . "\n";
echo "  Single Checkout Enabled       : "
    . ($response->isSingleCheckoutEnabled() ? 'Yes' : 'No') . "\n";

$labels = $response->getAvailablePaymentLabels();
if (!empty($labels)) {
    echo "  Available Payment Labels      :\n";
    foreach ($labels as $label) {
        if (is_array($label)) {
            echo "    - " . json_encode($label) . "\n";
        } else {
            echo "    - {$label}\n";
        }
    }
} else {
    echo "  Available Payment Labels      : (none)\n";
}

echo "\nDone.\n";

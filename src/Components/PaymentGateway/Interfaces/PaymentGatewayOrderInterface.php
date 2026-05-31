<?php

namespace Simsoft\Commerce\Components\PaymentGateway\Interfaces;

interface PaymentGatewayOrderInterface
{
    public function getPaymentURL(): string;
    public function getCancelPaymentURL(): string;
    public function getCurrencyCode(): string;
    public function getTotalPrice(): float;

    public function getTaxAmount(): float;

    public function saveTransactionReference(string $gateway, string $gatewayReference): bool;

    public function transactionStatus(): PaymentGatewayTransactionInterface;
}
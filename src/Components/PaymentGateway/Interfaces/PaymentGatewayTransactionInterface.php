<?php

namespace Simsoft\Commerce\Components\PaymentGateway\Interfaces;

interface PaymentGatewayTransactionInterface
{
    public function getGatewayCode(): ?string;
    public function getGatewayReference(): ?string;
    public function complete(?string $reference = null, ?string $gatewayTxn = null, ?string $message = null): bool;
    public function cancel(?string $reference = null, ?string $gatewayTxn = null, ?string $message = null): bool;
    public function error(?string $reference = null, ?string $gatewayTxn = null, ?string $message = null): bool;
}
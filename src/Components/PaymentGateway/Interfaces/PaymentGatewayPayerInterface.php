<?php

namespace Simsoft\Commerce\Components\PaymentGateway\Interfaces;

interface PaymentGatewayPayerInterface
{
    public function getName(): ?string;
    public function getEmail(): ?string;

    public function getCompanyName(): ?string;
    public function getMobileNumber(): ?string;
}
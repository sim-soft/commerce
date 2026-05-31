<?php

namespace Simsoft\Commerce\Components\PaymentGateway\Interfaces;

interface PaymentGatewayAddressInterface
{
    public function getAddress(): ?string;
    public function getStreet(): ?string;
    public function getPostalCode(): ?string;
    public function getState(): ?string;
    public function getCountryCode(): ?string;
    public function getCity(): ?string;
}
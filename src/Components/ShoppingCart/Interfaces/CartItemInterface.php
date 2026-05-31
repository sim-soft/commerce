<?php

namespace Simsoft\Commerce\Components\ShoppingCart\Interfaces;

/**
 * CartItemInterface.
 */
interface CartItemInterface
{
    /**
     * Get item's SKU
     *
     * @return string
     */
    public function getSKU(): string;

    /**
     * Get item's unit price.
     *
     * @return float
     */
    public function getUnitPrice(): float;

    /**
     * Get item name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Maximum allowed quantity.
     *
     * Should return quantity > 0.
     * Return -1 for unlimited.
     *
     * @return int
     */
    public function maxAllowedQuantity(): int;

}
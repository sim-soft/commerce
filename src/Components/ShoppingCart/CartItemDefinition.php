<?php

namespace Simsoft\Commerce\Components\ShoppingCart;

use Exception;
use Simsoft\Commerce\Components\ShoppingCart\Interfaces\CartItemInterface;

/**
 * CartItemDefinition class.
 *
 * @method string getSKU()
 * @method string getName()
 * @method int maxAllowedQuantity()
 */
final class CartItemDefinition
{
    /** @var int Item quantity. */
    protected int $quantity = 0;

    /** @var float Unit price. */
    protected float $unitPrice;

    /** @var bool The item is selected. Default: false. */
    protected bool $isSelected = false;

    /**
     * Constructor.
     */
    public function __construct(readonly public CartItemInterface $item)
    {
        $this->quantity = 0;
        $this->unitPrice = $this->item->getUnitPrice();
    }

    /**
     * Flag this item selected.
     *
     * @param bool $selected Select current item. Default: true.
     * @return void
     */
    public function select(bool $selected = true): void
    {
        $this->isSelected = $selected;
    }

    /**
     * Check if this item is selected.
     *
     * @return bool
     */
    public function isSelected(): bool
    {
        return $this->isSelected;
    }

    /**
     * Set item quantity.
     *
     * @param int $qty Item's quantity.
     * @return void
     * @throws Exception
     */
    public function setQuantity(int $qty): void
    {
        if ($qty < 0) {
            throw new Exception('Item quantity should not less than 0.');
        }

        $this->quantity = $qty;
    }

    /**
     * Get item quantity.
     *
     * @return int
     */
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /**
     * Set unit price.
     *
     * @param float $unitPrice The unit price.
     * @return void
     */
    public function setUnitPrice(float $unitPrice): void
    {
        $this->unitPrice = $unitPrice;
    }

    /**
     * Get unit price.
     *
     * May apply cart component method.
     *
     * @return float
     */
    public function getUnitPrice(): float
    {
        return $this->unitPrice ??= $this->item->getUnitPrice();
    }

    /**
     * Get item amount.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->getUnitPrice() * $this->getQuantity();
    }

    /**
     * Magic method call item object method.
     *
     * @param string $name
     * @param array $arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments): mixed
    {
        if(method_exists($this->item, $name)) {
            return call_user_func_array([$this->item, $name], $arguments);
        }

        return null;
    }
}
<?php

namespace Simsoft\Commerce\Components\ShoppingCart;

/**
 * CartComponent abstract class.
 */
abstract class CartComponent
{
    /** @var string Component ID. */
    protected string $id = '';

    /** @var bool Is cart item component. Default: false. */
    protected bool $isItem = false;

    /** @var bool Is a cart component. Default: false. */
    protected bool $isCart = false;

    /** @var bool Is a tax component. Default: false */
    protected bool $isTax = false;

    /** @var float|null Component value. Default: null */
    protected ?float $value = null;

    /**
     * Component name.
     *
     * @return string
     */
    final public function getId(): string
    {
        return $this->id ?: get_class($this);
    }

    /**
     * This is an item component.
     *
     * @return bool
     */
    final public function isItem(): bool
    {
        return $this->isItem;
    }

    /**
     * This is a cart.
     *
     * @return bool
     */
    final public function isCart(): bool
    {
        return $this->isCart;
    }

    /**
     * This is a tax component.
     *
     * @return bool
     */
    final public function isTax(): bool
    {
        return $this->isTax;
    }

    /**
     * Get component value.
     *
     * @return float|null
     */
    final public function getValue(): ?float
    {
        return $this->value;
    }

    /**
     * Process cart item.
     *
     * @param CartItemDefinition $cartItem
     * @return void The final item unit price.
     */
    public function item(CartItemDefinition &$cartItem): void
    {

    }

    /**
     * Process cart.
     *
     * @param Cart $cart
     * @return void
     */
    public function cart(Cart &$cart): void
    {

    }

    /**
     * Component description.
     *
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return null;
    }

    /**
     * Component label.
     *
     * @return string
     */
    abstract public function getLabel(): string;
}
<?php

namespace Simsoft\Commerce\Components\ShoppingCart;

use Exception;
use Simsoft\Commerce\Components\ShoppingCart\Interfaces\CartItemInterface;
use Simsoft\Utils\Traits\MacroAble;

/**
 * Cart class.
 *
 */
class Cart
{
    use MacroAble;

    /** @var CartItemDefinition[] Cart items */
    protected array $items = [];

    /** @var int Maximum item can be added. Default: -1 means infinite. */
    protected int $max = -1;

    /** @var int|null Cart items count */
    protected ?int $itemCount = 0;

    /** @var float|null Cart subtotal. Total items prices only. */
    protected ?float $subTotal = null;

    /** @var float|null Cart grand total. Total cart prices. Included charges, discounts, etc. */
    protected ?float $grandTotal = null;

    /** @var float|null Total tax amount. */
    protected ?float $totalTax = null;

    /** @var bool Subsequence calculation should apply to selected items only. Default: false. */
    protected bool $selectedOnly = false;

    /** @var string[] Selected items' SKU */
    protected array $selected = [];

    /** @var CartComponent[] Cart components  */
    protected array $components = [];

    /** @var string Storage name for cart. */
    protected string $storageName = 'cart';

    /** @var array Store anything. */
    protected array $storages = [];

    /**
     * Constructor.
     *
     * @throws Exception
     */
    public function __construct()
    {
        $this->init();
    }

    /**
     * Initiate cart.
     *
     * @return void
     * @throws Exception
     */
    public function init(): void
    {
        //$this->destroy();
        $this->load();
    }

    /**
     * Reset the cart states.
     *
     * Available type options: 'all', 'total', 'components'.
     * 'components': remove all components from cart.
     * 'total': reset all cart calculation to original state.
     * 'all': reset everything to original state.
     *
     * @param string $type State to be reset. Default: all.
     * @return $this
     * @throws Exception
     */
    public function reset(string $type = 'all'): static
    {
        if ($type === 'total') {
            $this->subTotal = null;
            $this->grandTotal = null;
            $this->totalTax = null;
        } elseif ($type === 'components') {
            $this->resetComponents();
        } else { // all
            $this->selectedOnly = false;
            $this->subTotal = null;
            $this->grandTotal = null;
            $this->totalTax = null;

            $this->items = [];
            $this->selected = [];
            $this->itemCount = 0;
            $this->max = -1;

            $this->storages = [];
            $this->resetComponents();
        }
        return $this;
    }

    /**
     * Ensure the subsequence calculation on selected items only.
     *
     * @param bool $enabled
     * @return $this
     */
    public function selectedOnly(bool $enabled = true): static
    {
        $this->selectedOnly = $enabled;
        return $this;
    }

    /**
     * Check if the cart is empty.
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    /**
     * Add item to cart.
     *
     * @param CartItemInterface $item
     * @param int $quantity Quantity to be added.
     * @return bool
     * @throws Exception
     */
    public function add(CartItemInterface $item, int $quantity = 1): bool
    {
        if ($this->max > 0
            && ($this->itemCount + $quantity) > $this->max
        ) {
            throw new Exception('Exceed maximum allowed items.');
        }

        $sku = $item->getSKU();

        $cartItem = array_key_exists($sku, $this->items)? $this->items[$sku]: new CartItemDefinition($item);
        $itemQty = $cartItem->getQuantity() + $quantity;
        if ($itemQty > 0) {
            $maxQty = $item->maxAllowedQuantity();
            if ($maxQty > 0 && $itemQty > $maxQty) {
                throw new Exception($item->getName() . ": Allowed maximum $maxQty unit");
            }

            $cartItem->setQuantity($itemQty);
            $this->items[$sku] = $cartItem;
            $this->itemCount += $quantity;
        } else {
            if (array_key_exists($sku, $this->items)) {
                $this->itemCount -= $this->items[$sku]->getQuantity();
            }
            unset($this->items[$sku], $this->selected[$sku]);
        }

        return $this->reset('total')->save();
    }

    /**
     * Remove item from cart.
     *
     * @param string $sku
     * @param int $quantity Quantity to be removed.
     * @return bool
     * @throws Exception
     */
    public function remove(string $sku, int $quantity = 1): bool
    {
        $itemQty = array_key_exists($sku, $this->items) ? $this->items[$sku]->getQuantity() : 0;
        $itemQty -= $quantity;

        if($itemQty > 0) {
            $this->items[$sku]->setQuantity($itemQty);
            $this->itemCount -= $quantity;
        } else {
            if (array_key_exists($sku, $this->items)) {
                $this->itemCount -= $this->items[$sku]->getQuantity();
            }
            unset($this->items[$sku], $this->selected[$sku]);
        }

        return $this->reset('total')->save();
    }

    /**
     * Select items by SKUs.
     *
     * @param bool|string[] $SKUs Set selected SKUs. If false given, deselected all items.
     * @return bool
     */
    public function select(array|bool $SKUs): bool
    {
        if ($SKUs === false) {
            $this->selected = [];
        } elseif (is_array($SKUs)) {
            $selected = array_keys(array_intersect_key($this->items, array_flip($SKUs)));
            $this->selected = array_combine($selected, $selected);
        }

        return true;
    }

    /**
     * Check if the cart has selected items.
     *
     * @return bool
     */
    public function hasSelected(): bool
    {
        return !empty($this->selected);
    }

    /**
     * Get all selected SKUs.
     *
     * @param bool $returnItems Return selected items, else return selected SKUs only. Default: false.
     * @return string[]|CartItemDefinition[]
     * @throws Exception
     */
    public function getSelected(bool $returnItems = false): iterable
    {
        return $returnItems
            ? $this->getItems(true)
            : $this->selected;
    }

    /**
     * Check if the given SKU are selected items.
     *
     * @param string $SKU The SKU to be checked.
     * @return bool
     */
    public function isSelected(string $SKU): bool
    {
        return array_key_exists($SKU, $this->selected);
    }

    /**
     * Get countable items for subsequence calculations.
     *
     * @param bool $selectedOnly Get selected items only. Default: false.
     * @return CartItemDefinition[]
     */
    protected function getCountableItems(bool $selectedOnly = false): array
    {
        return ($this->selectedOnly || $selectedOnly) ? array_intersect_key($this->items, array_flip($this->selected)) : $this->items;
    }

    /**
     * Get cart items
     *
     * @param bool $selectedOnly Return selected items only. Default: false
     * @return CartItemDefinition[]
     * @throws Exception
     */
    public function getItems(bool $selectedOnly = false): iterable
    {
        foreach($this->getCountableItems($selectedOnly) as $sku => $item) {
            $item->select($this->isSelected($item->getSKU()));
            yield $sku => $item;
        }
    }

    /**
     * Get cart item by SKU.
     *
     * @param string $sku The SKU of the cart item.
     * @return CartItemDefinition|null
     */
    public function getItem(string $sku): ?CartItemDefinition
    {
        return $this->items[$sku] ?? null;
    }

    /**
     * Count cart items.
     *
     * @param bool $selectedOnly. Count selected items only. Default: false.
     * @return int
     */
    public function getItemsCount(bool $selectedOnly = false): int
    {
        if ($this->selectedOnly || $selectedOnly) {
            $count = 0;
            foreach($this->getCountableItems($selectedOnly) as $item) {
                $count += $item->getQuantity();
            }
            return $count;
        }

        if ($this->itemCount === null) {
            $this->itemCount = 0;
            foreach($this->getCountableItems($selectedOnly) as $item) {
                $this->itemCount += $item->getQuantity();
            }
        }
        return $this->itemCount;
    }

    /**
     * Clear all cart items.
     *
     * @param bool $selectedOnly Clear selected items only. Default: false.
     * @return bool
     * @throws Exception
     */
    public function clear(bool $selectedOnly = false): bool
    {
        if ($this->selectedOnly || $selectedOnly) {
            foreach($this->getCountableItems($selectedOnly) as $sku => $item) {
                $this->itemCount -= $item->getQuantity();
                unset($this->items[$sku]);
            }
        } else {
            $this->items = [];
            $this->itemCount = 0;
        }

        $this->selected = [];
        return $this->reset('total')->save();
    }

    /**
     * Get subtotal/ gross total/ net total. The sum of all items' price.
     *
     * @param bool $selectedOnly . Calculate subtotal for selected items only. Default: false.
     * @return float
     * @throws Exception
     */
    public function getSubTotal(bool $selectedOnly = false): float
    {
        if ($this->subTotal === null) {
            $this->compute($selectedOnly);
        }
        return $this->subTotal;
    }

    /**
     * Get total tax amount.
     *
     * @param bool $selectedOnly Calculate tax amount for selected items only. Default: false.
     * @return float
     * @throws Exception
     */
    public function getTaxAmount(bool $selectedOnly = false): float
    {
        if ($this->totalTax === null) {
            $this->compute($selectedOnly);
        }
        return $this->totalTax;
    }

    /**
     * Get grand total/ nett total. The sum after deduction/ addition charges.
     *
     * @param bool $selectedOnly . Calculate grand total for selected items only. Default: false.
     * @return float
     * @throws Exception
     */
    public function getGrandTotal(bool $selectedOnly = false): float
    {
        if ($this->grandTotal === null) {
            $this->compute($selectedOnly);
        }
        return $this->grandTotal;
    }

    /**
     * Reset components.
     *
     * @param string|null $name Reset the named component.
     * @return $this
     */
    public function resetComponents(?string $name = null): static
    {
        if ($name === null) {
            $this->components = [];
        } else {
            unset($this->components[$name]);
        }

        return $this;
    }

    /**
     * Add component to cart.
     *
     * @param CartComponent $component Cart component.
     * @return $this
     */
    public function addComponent(CartComponent $component): static
    {
        $this->components[$component->getId()] = $component;
        return $this;
    }

    /**
     * Get cart components by type.
     *
     * Get components by type. Type: 'all', 'item', 'cart', 'tax'
     * 'tax': Return all tax components.
     * 'item': Return all components that can be applied to cart items.
     * 'cart': Return all components that can affect the cart calculation.
     * 'all': Return all components.
     *
     * @param string $type By type. Default: 'all'.
     * @return CartComponent[]
     * @throws Exception
     */
    public function getComponents(string $type = 'all'): array
    {
        return match($type) {
            'item' => array_filter($this->components, function(CartComponent $component) { return $component->isItem(); }),
            'cart' => array_filter($this->components, function(CartComponent $component) { return $component->isCart(); }),
            'tax' => array_filter($this->components, function(CartComponent $component) { return $component->isTax(); }),
            'all' => $this->components,
            default => throw new Exception("Unidentified type: $type"),
        };
    }

    /**
     * Get price breakdown.
     *
     * If return summarized is enabled. [text label => float value/ null] will be returned.
     * Else it will return all cart components.
     * If compute() was not called before, will return empty array.
     *
     * @param bool $summarized Returned summarized pairs. Default: false.
     * @return array
     * @throws Exception
     */
    public function getPriceBreakdown(bool $summarized = false): array
    {
        if ($this->grandTotal === null) {
            return [];
        }

        if ($summarized) {
            $components = [];
            foreach($this->getComponents('cart') as $component) {
                $components[$component->getLabel()] = $component->getValue();
            }
            return $components;
        }

        return $this->getComponents('cart');
    }

    /**
     * Execute components.
     *
     * @param bool $selectedOnly. Execute components on selected items only. Default: false.
     * @return $this
     * @throws Exception
     */
    public function compute(bool $selectedOnly = false): static
    {
        $this->subTotal = 0.00;
        foreach($this->getItems($selectedOnly) as $item) {
            foreach($this->components as $component) {
                if ($component->isItem()) {
                    $this->components[$component->getId()]->item($item);
                }
            }
            $this->subTotal += $item->getAmount();  // calculating subtotal.
        }

        $totalPriceBreakdown = 0.00;
        $this->totalTax = 0.00;
        foreach($this->components as $component) {
            if ($component->isCart()) {
                $component->cart($this);
                $value = $component->getValue();
                $totalPriceBreakdown += $value;
                if($component->isTax()) {
                    $this->totalTax += $value;  // calculating total tax
                }
                $this->components[$component->getId()] = $component;
            }
        }

        $this->grandTotal = $this->subTotal + $totalPriceBreakdown; // calculating grand total.

        return $this;
    }

    /**
     * Store additional object to the cart.
     *
     * @param string $name Name of the object.
     * @param mixed $object Anything to be stored.
     * @return $this
     */
    public function store(string $name, mixed $object): static
    {
        $this->storages[$name] = $object;
        return $this;
    }

    /**
     * Get the stored object by name.
     *
     * If name is null, return all storage items.
     *
     * @param string|null $name Name of the stored object.
     * @param mixed|null $default Default object if applicable.
     * @return mixed
     */
    public function get(?string $name = null, mixed $default = null): mixed
    {
        if ($name === null) {
            return $this->storages;
        }

        return $this->storages[$name] ?? $default;
    }

    /**
     * Save cart into repository.
     *
     * @return bool
     * @throws Exception
     */
    public function save(): bool
    {
        if ($this->grandTotal === null) {
            $_SESSION[$this->storageName] = serialize($this);
            return true;
        }

        throw new Exception('Should not perform save after compute() is called.');
    }

    /**
     * Load and populate cart from repository
     *
     * @return $this
     * @throws Exception
     */
    public function load(): static
    {
        if(array_key_exists($this->storageName, $_SESSION)) {
            $this->reset();

            /** @var static $cart */
            $cart = unserialize($_SESSION[$this->storageName]);
            $this->storages = $cart->get();
            $this->selected = $cart->getSelected();
            $this->components = $cart->getComponents();
            $this->items = iterator_to_array($cart->getItems());
            $this->itemCount = $cart->getItemsCount();
        }
        return $this;
    }

    /**
     * Destroy the cart. Restore to its original state.
     *
     * @return bool
     * @throws Exception
     */
    public function destroy(): bool
    {
        unset($_SESSION[$this->storageName]);
        $this->reset();
        return true;
    }
}
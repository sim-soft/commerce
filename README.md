```php
use Simsoft\Commerce\Components\ShoppingCart\Cart;use Simsoft\Commerce\Components\ShoppingCart\CartComponent;use Simsoft\Commerce\Components\ShoppingCart\Interfaces\CartItemInterface;

class Product implements CartItemInterface
{
    public function __construct(
        protected string $sku, 
        protected string $name, 
        protected float $unitPrice,
        protected int $maxAllowedQuantity = -1
    ) {
    }

    public function getSKU(): string
    {   
        return $this->sku;
    }
    
    public function getName(): string
    {
        return $this->name;
    }
    
    public function getUnitPrice() : float
    {
        return $this->unitPrice;
    }
    
    public function maxAllowedQuantity(): int
    {
        return $this->maxAllowedQuantity;
    }
}

class Discount extends CartComponent
{
    /** @var string Set component id. */
    protected string $id = 'cart-discount';
    
    /** @var bool This component is used for calculating the cart grand total.
     *  If $isCart is true, method cart() will be executed.  
     */
    protected bool $isCart = true; 
    
    public function getLabel() : string
    {
        return 'Discount 10%';
    }
    
    public function cart(Cart &$cart): void
    {
        // Set the component final value.
        $this->value = -($cart->getSubTotal() * 10 / 100); 
    }    
}

$cart = new Cart();
$cart->add(new Product('A0001', 'Product A', 29.99));        // default add qty 1
$cart->add(new Product('B0002', 'Product B', 19.99), 2);     // add qty 2
$cart->add(new Product('C0003', 'Product C', 9.99));

$cart->addComponent(new Discount());
$cart->compute();

foreach($cart->getItems() as $item) {
    echo  $item->getSKU() . ' '
            $item->getName() . ' '
            $item->getUnitPrice() . ' '
            'Qty: ' . $item->getQuantity() . ' '
            $item->getAmount() . PHP_EOL;
}

echo 'Subtotal: ' . $cart->getSubTotal() . PHP_EOL ;
foreach($cart->getPriceBreakdown() as $component) {
    echo $component->getLabel() . ' : ' . $component->getValue() . PHP_EOL;
}
echo 'Grand Total: ' . $cart->getGrandTotal() . PHP_EOL;

// output
A0001  Product A  29.99  Qty:1   29.99
B0002  Product B  19.99  Qty:2   39.80
C0003  Product C   9.99  Qty:1    9.99

Subtotal: 79.78
Discount 10% : -7.98
Grand Total: 71.80
```
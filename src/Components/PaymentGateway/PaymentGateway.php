<?php

namespace Simsoft\Commerce\Components\PaymentGateway;

use App\Modules\Order\Models\Order;
use Omnipay\Common\CreditCard;
use Omnipay\Omnipay;
use Simsoft\Commerce\Components\PaymentGateway\Interfaces\PaymentGatewayAddressInterface;
use Simsoft\Commerce\Components\PaymentGateway\Interfaces\PaymentGatewayOrderInterface;
use Simsoft\Commerce\Components\PaymentGateway\Interfaces\PaymentGatewayPayerInterface;

/**
 * PaymentGateway service class
 */
class PaymentGateway
{
    /** @var array Cart items */
    protected array $items = [];

    protected ?PaymentGatewayPayerInterface $customer = null;
    protected ?PaymentGatewayAddressInterface $address = null;
    protected CreditCard $card;

    protected string $selectedGateway = '';

    public function __construct(protected array $config)
    {
        $this->card = new CreditCard();

        $this->items = [];
    }

    public function getOptions(): iterable
    {
        foreach($this->config['gateways'] as $gateway => $config) {
            if ($config['enable'] ?? false) {
                yield $gateway => $config['name'];
            }
        }
    }

    public function use(string $gateway): static
    {
        $this->selectedGateway = $gateway;
        return $this;
    }

    public function validate(): bool
    {
        return in_array($this->selectedGateway, array_keys($this->config['gateways']));
    }

    public function setCustomer(PaymentGatewayPayerInterface $customer): static
    {
        $this->customer = $customer;
        $this->card->setName($this->customer->getName());
        $this->card->setEmail($this->customer->getEmail());
        $this->card->setCompany($this->customer->getCompanyName());
        $this->card->setPhone($this->customer->getMobileNumber());
        return $this;
    }

    public function setAddress(PaymentGatewayAddressInterface $address): static
    {
        $this->address = $address;
        $this->card->setAddress1($this->address->getAddress());
        $this->card->setAddress2($this->address->getStreet());
        $this->card->setPostcode($this->address->getPostalCode());
        $this->card->setState($this->address->getState());
        $this->card->setCountry($this->address->getCountryCode());
        //$this->card->setCity($this->address->getCity());
        return $this;
    }

    public function addItem(string $name, string $description, int $quantity, float $price): void
    {
        $this->items[] = [
            'name' => $name,
            'description' => $description,
            'quantity' => $quantity,
            'price' => $price,
        ];
    }

    protected function getGatewayConfig(string $gateway = null): array
    {
        return $this->config['gateways'][$gateway ?? $this->selectedGateway] ?? [];
    }

    /**
     * @param PaymentGatewayOrderInterface $order
     * @return void
     */
    public function purchase(PaymentGatewayOrderInterface $order): void
    {
        $config = $this->getGatewayConfig();
        $gateway = Omnipay::create($config['class']);

        /** @var Order $order */
        $params = array_merge(
            $gateway->getDefaultParameters(),
            $config['config'],
            [
                'returnUrl' => $order->getPaymentURL(),
                'cancelUrl' => $order->getCancelPaymentURL(),
                'currency' => $order->getCurrencyCode(),
                'amount' => $order->getTotalPrice(),
                'taxAmount' => $order->getTaxAmount(),
                'items' => $this->items,
            ]
        );

        if (!$this->customer?->isNew() || !$this->address?->isNew()) {
            $params['card'] = $this->card->getParameters();
        }

        $response = $gateway->purchase($params)->send();
        if ($response->isRedirect()) {
            $order->saveTransactionReference($this->selectedGateway, $response->getTransactionReference());
            $response->redirect();
        } elseif ($response->isCancelled()) {
            $transaction = $order->transactionStatus();
            $transaction->cancel(
                reference: $response->getTransactionReference(),
                gatewayTxn: $response->getTransactionId(),
                message: $response->getMessage(),
            );
        } else {
            exit($response->getMessage());
        }
    }


    public function completePurchase(PaymentGatewayOrderInterface $order): void
    {
        $transaction = $order->transactionStatus();
        $this->use($transaction->getGatewayCode());

        $config = $this->getGatewayConfig();
        $gateway = Omnipay::create($config['class']);
        $params = array_merge(
            $gateway->getDefaultParameters(),
            $config['config'],
            [
                'currency' => $order->getCurrencyCode(),
                'amount' => $order->getTotalPrice(),
            ]
        );

        $response = $gateway->completePurchase($params)->send();
        if ($response->isSuccessful()) {
            $transaction->complete(
                reference: $response->getTransactionReference(),
                gatewayTxn: $response->getTransactionId(),
                message: $response->getMessage(),
            );
        } else {
            $transaction->error(
                reference: $response->getTransactionReference(),
                gatewayTxn: $response->getTransactionId(),
                message: $response->getMessage(),
            );
        }
    }

    public function cancel(PaymentGatewayOrderInterface $order): void
    {
        $transaction = $order->transactionStatus();
        $transaction->cancel(
            reference: $transaction->getGatewayReference(),
        );
    }
}
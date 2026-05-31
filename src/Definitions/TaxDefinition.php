<?php

namespace Simsoft\Commerce\Definitions;

use DateTime;

abstract class TaxDefinition
{
    /** @var bool Use inclusive argument to determine is the amount given should be inclusive taxes or exclusive taxes.
     * Exclusive Tax: 100 + 10% = 100 + 10
     * Inclusive Tax: 100 + 10% = 90.91 + 9.09
     */
    protected bool $inclusive = false;

    /** @var float Percentage used for calculating tax.  */
    protected float $percentage = 10.00;

    /** @var float|null Calculated tax amount. */
    private ?float $taxAmount = null;

    /** @var float|null Calculated amount. */
    private ?float $grossAmount = null;

    /** @var float|null Calculated taxed amount. */
    private ?float $netAmount = null;

    /**
     * Get tax's code.
     *
     * @return string
     */
    abstract public function getCode(): string;

    /**
     * Get tax's label.
     *
     * @return string
     */
    abstract public function getLabel(): string;

    /**
     * Get tax's description.
     *
     * @return string|null
     */
    abstract public function getDescription(): ?string;

    /**
     * Constructor
     *
     * Use inclusive argument to determine is the amount given should be inclusive taxes or exclusive taxes.
     * Exclusive Tax: 100 + 10% = 100 + 10
     * Inclusive Tax: 100 + 10% = 90.91 + 9.09
     *
     * @param float $amount The amount used to calculate tax.
     * @param DateTime|null $taxDate
     * @param int $precision Returned amount precision. Default: 2.
     * @param bool $inclusive Is the amount provided tax inclusive? Default: false (Exclusive)
     */
    public function __construct(
        protected float $amount = 0.00,
        protected ?DateTime $taxDate = null,
        protected int $precision = 2,
        bool $inclusive = false
    ) {
        $this->inclusive = $inclusive;
        $this->init();
    }

    /**
     * Initiate Tax
     *
     * @return void
     */
    protected function init(): void
    {

    }

    /**
     * Is this tax definition using inclusive.
     *
     * @return bool
     */
    public function isInclusive(): bool
    {
        return $this->inclusive;
    }

    /**
     * Get tax percentage by year.
     *
     * @return float
     */
    public function getPercentage(): float
    {
        return $this->percentage;
    }

    /**
     * Set tax date.
     *
     * @param DateTime $taxDate Tax date.
     * @return $this
     */
    public function setTaxDate(DateTime $taxDate): static
    {
        $this->taxDate = $taxDate;
        return $this;
    }

    /**
     * Set new amount.
     *
     * @param float $amount Amount to be calculated.
     * @return $this
     */
    public function setAmount(float $amount): static
    {
        $this->taxAmount = null;
        $this->grossAmount = null;
        $this->netAmount = null;
        $this->amount = $amount;

        return $this;
    }

    /**
     * Get tax value.
     *
     * @param bool $inclusive Is the amount provided tax inclusive? Default: false (Exclusive)
     * @return float
     */
    public function getTaxAmount(?bool $inclusive = null): float
    {
        if ($inclusive !== null) {
            $this->inclusive = $inclusive;
        }

        if ($this->taxAmount === null) {
            $this->taxAmount = $this->inclusive
                ? $this->amount - $this->getGrossAmount()
                : $this->amount * ($this->getPercentage() / 100);
        }
        return round($this->taxAmount, $this->precision);
    }

    /**
     * Get gross amount (Amount before tax).
     *
     * @param bool $inclusive Is the amount provided tax inclusive? Default: false (Exclusive)
     * @return float
     */
    public function getGrossAmount(?bool $inclusive = null): float
    {
        if ($inclusive !== null) {
            $this->inclusive = $inclusive;
        }

        if ($this->grossAmount === null) {
            $this->grossAmount = $this->inclusive
                ? ($this->amount * 100) / (100 + $this->getPercentage())
                : $this->amount;
        }
        return round($this->grossAmount, $this->precision);
    }

    /**
     * Get net amount (Amount after tax).
     *
     * @param bool $inclusive Is the amount provided tax inclusive? Default: false (Exclusive)
     * @return float
     */
    public function getNetAmount(?bool $inclusive = null): float
    {
        if ($inclusive !== null) {
            $this->inclusive = $inclusive;
        }

        if ($this->netAmount === null) {
            $this->netAmount = $this->inclusive ? $this->amount : ($this->amount + $this->getTaxAmount());
        }
        return round($this->netAmount, $this->precision);
    }
}
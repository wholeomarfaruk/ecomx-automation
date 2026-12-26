<?php

namespace App\Livewire\Concerns;

use App\Exceptions\Sales\CouponNotApplicableException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Services\CouponShippingService;
use App\Services\OfferService;
use App\Support\PhoneNumber;

/**
 * Coupon box for the storefront checkouts. Only the applied *code* is kept
 * between requests: what it's worth is worked out again on every render and
 * when the order is placed, so it always follows the current cart, delivery
 * charge, payment method and offers.
 *
 * The using component provides offerContext() — see OfferService::evaluate().
 */
trait AppliesCoupon
{
    public string $couponCode = '';

    public ?string $appliedCoupon = null;

    /** render() does the checking (couponForSummary()) and drops a code that doesn't apply. */
    public function applyCoupon(): void
    {
        $this->resetErrorBag(['couponCode', 'placeOrder']);

        $this->couponCode = strtoupper(trim($this->couponCode));

        if ($this->couponCode === '') {
            $this->addError('couponCode', 'Enter a coupon code.');

            return;
        }

        $this->appliedCoupon = $this->couponCode;
    }

    public function removeCoupon(): void
    {
        $this->resetErrorBag(['couponCode', 'placeOrder']);
        $this->reset(['couponCode', 'appliedCoupon']);
    }

    /**
     * What the applied coupon takes off this cart, on top of $offers.
     *
     * @return array{coupon: Coupon, discount: float, shipping_discount: float, lines: array<int, float>}|null null = no coupon applied
     *
     * @throws CouponNotApplicableException
     */
    protected function resolveCoupon(Cart $cart, array $offers, ?Customer $customer, float $deliveryCharge): ?array
    {
        if (! $this->appliedCoupon) {
            return null;
        }

        $coupon = app(CouponShippingService::class)->validate($this->appliedCoupon, (float) $cart->subtotal, $customer);

        if (! $customer && $coupon->customers()->exists()) {
            throw CouponNotApplicableException::customerUnknown();
        }

        return ['coupon' => $coupon]
            + app(OfferService::class)->applyCoupon($coupon, $cart, $offers, $this->offerContext($customer, $deliveryCharge));
    }

    /** resolveCoupon() for the order summary: a coupon that no longer applies is dropped with the reason shown. */
    protected function couponForSummary(Cart $cart, array $offers, float $deliveryCharge): ?array
    {
        try {
            return $this->resolveCoupon($cart, $offers, $this->appliedCoupon ? $this->couponCustomer() : null, $deliveryCharge);
        } catch (CouponNotApplicableException $e) {
            $this->appliedCoupon = null;
            $this->addError('couponCode', $e->getMessage());

            return null;
        }
    }

    /**
     * Run first inside the order transaction: locks the coupon so two orders
     * can't both take its last use, and rejects it before the customer is
     * created/logged in — a rollback wouldn't undo that login.
     *
     * @throws CouponNotApplicableException
     */
    protected function lockAndCheckCoupon(Cart $cart, float $deliveryCharge): void
    {
        if (! $this->appliedCoupon) {
            return;
        }

        Coupon::where('code', $this->appliedCoupon)->lockForUpdate()->first();

        $customer = $this->couponCustomer();
        $offers = app(OfferService::class)->evaluate($cart, $this->offerContext($customer, $deliveryCharge));

        $this->resolveCoupon($cart, $offers, $customer, $deliveryCharge);
    }

    /**
     * Records the coupon on the order. Its item discount is already in the
     * order lines, so it gets an order_offers row like any offer's (the admin
     * order editor relies on that); its delivery part is in shipping_discount.
     */
    protected function recordCoupon(Order $order, array $applied): void
    {
        $coupon = $applied['coupon'];

        if ($applied['discount'] > 0) {
            $order->offers()->create([
                'promotion_id' => $coupon->promotion_id,
                'offer_id' => null,
                'name' => "Coupon {$coupon->code}",
                'discount_amount' => $applied['discount'],
                'shipping_discount' => 0,
            ]);
        }

        $coupon->usages()->create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'discount_amount' => $applied['discount'] + $applied['shipping_discount'],
            'used_at' => now(),
        ]);
    }

    /** Who the order will belong to, as far as known yet — same matching as findOrCreateCustomer(). */
    private function couponCustomer(): ?Customer
    {
        if (auth()->check() && auth()->user()->customer) {
            return auth()->user()->customer;
        }

        $phone = trim($this->phone) !== '' ? PhoneNumber::national($this->phone) : '';

        return $phone !== '' ? Customer::where('phone', $phone)->first() : null;
    }
}

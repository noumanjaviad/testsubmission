<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;

class OrderService
{
    public function __construct(
        protected AffiliateService $affiliateService
    ) {}

    /**
     * Process an order and log any commissions.
     * This should create a new affiliate if the customer_email is not already associated with one.
     * This method should also ignore duplicates based on order_id.
     *
     * @param  array{order_id: string, subtotal_price: float, merchant_domain: string, discount_code: string, customer_email: string, customer_name: string} $data
     * @return void
     */
    public function processOrder(array $data)
    {
        // Check for duplicate orders based on external_order_id
        $existingOrder = Order::where('external_order_id', $data['order_id'])->first();
        if ($existingOrder) {
            return; // Ignore duplicates
        }

        // Find merchant by domain
        $merchant = Merchant::where('domain', $data['merchant_domain'])->first();
        if (!$merchant) {
            return; // No merchant found for this domain
        }

        // Find affiliate by discount code
        $affiliate = null;
        if (!empty($data['discount_code'])) {
            $affiliate = Affiliate::where('discount_code', $data['discount_code'])
                                 ->where('merchant_id', $merchant->id)
                                 ->first();
        }

        // If no affiliate found but merchant allows turning customers into affiliates
        if (!$affiliate && $merchant->turn_customers_into_affiliates && !empty($data['customer_email']) && !empty($data['customer_name'])) {
            $affiliate = $this->affiliateService->register(
                $merchant,
                $data['customer_email'],
                $data['customer_name'],
                $merchant->default_commission_rate
            );
        }

        // Calculate commission
        $commissionOwed = 0;
        if ($affiliate) {
            $commissionOwed = $data['subtotal_price'] * $affiliate->commission_rate;
        }

        // Create order
        Order::create([
            'external_order_id' => $data['order_id'],
            'merchant_id' => $merchant->id,
            'affiliate_id' => $affiliate ? $affiliate->id : null,
            'subtotal' => $data['subtotal_price'],
            'commission_owed' => $commissionOwed,
            'discount_code' => $data['discount_code'] ?? null,
            'customer_email' => $data['customer_email'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
        ]);
    }
}

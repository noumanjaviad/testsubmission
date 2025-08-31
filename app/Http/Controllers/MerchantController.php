<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use App\Services\MerchantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MerchantController extends Controller
{
    public function __construct(
        protected MerchantService $merchantService
    ) {}

    /**
     * Useful order statistics for the merchant API.
     * 
     * @param Request $request Will include a from and to date
     * @return JsonResponse Should be in the form {count: total number of orders in range, commission_owed: amount of unpaid commissions for orders with an affiliate, revenue: sum order subtotals}
     */
    public function orderStats(Request $request): JsonResponse
    {
        // Get the authenticated merchant user
        $merchant = $request->user()->merchant;

        // Get date range from request
        $from = $request->input('from');
        $to = $request->input('to');

        // Query orders for this merchant within the date range
        $ordersQuery = $merchant->orders()
                               ->whereBetween('created_at', [$from, $to]);

        // Get total count of orders
        $count = $ordersQuery->count();

        // Get total revenue (sum of subtotals)
        $revenue = $ordersQuery->sum('subtotal');

        // Get commission owed only for orders with affiliates (not null affiliate_id)
        $commissionsOwed = $ordersQuery->whereNotNull('affiliate_id')
                                     ->sum('commission_owed');

        return response()->json([
            'count' => $count,
            'revenue' => $revenue,
            'commissions_owed' => $commissionsOwed
        ]);
    }
}

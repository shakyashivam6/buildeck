<?php

namespace App\Http\Controllers\Admin\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderHistoryController extends Controller
{
    /**
     * Display the paginated order history with search and date filters.
     */
    public function index(Request $request): Response
    {
        $query = Order::with([
            'user:id,name,email,mobile',
            'items.product:id,name,sku',
            'items.vendor:id,vendor_name',
            'items.uom:id,name,symbol',
            'latestPaymentTransaction:id,order_id,gateway,cf_order_id,status,paid_at',
        ])->withCount('items');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('delivery_mobile', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.vendor', function ($vendorQuery) use ($search): void {
                        $vendorQuery->where('vendor_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->string('from_date')->toString());
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->string('to_date')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        $statsQuery = clone $query;
        $summary = [
            'total_orders' => (clone $statsQuery)->count(),
            'paid_orders' => (clone $statsQuery)->where('payment_status', 'paid')->count(),
            'total_revenue' => (float) (clone $statsQuery)->where('payment_status', 'paid')->sum('grand_total'),
        ];

        $orders = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Admin/Orders/History/index', [
            'orders' => $orders,
            'summary' => $summary,
            'filters' => $request->only(['search', 'from_date', 'to_date', 'payment_status']),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Models\CheckoutRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutRuleController extends Controller
{
    /**
     * Display the checkout rule configuration page.
     */
    public function index(): Response
    {
        $rule = CheckoutRule::current()->load('updatedBy:id,name');

        return Inertia::render('Admin/Master/CheckoutRule/index', [
            'checkoutRule' => [
                'id' => $rule->id,
                'platform_fee' => (float) $rule->platform_fee,
                'is_platform_fee_waived' => (bool) $rule->is_platform_fee_waived,
                'waive_off_label' => $rule->waive_off_label ?? 'Waived Off',
                'updated_at' => $rule->updated_at?->toDateTimeString(),
                'updated_by_name' => $rule->updatedBy?->name,
            ],
        ]);
    }

    /**
     * Update the checkout rule configuration.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_platform_fee_waived' => ['required', 'boolean'],
            'waive_off_label' => ['nullable', 'string', 'max:100'],
        ]);

        $rule = CheckoutRule::current();
        $rule->update([
            'platform_fee' => round((float) $validated['platform_fee'], 2),
            'is_platform_fee_waived' => (bool) $validated['is_platform_fee_waived'],
            'waive_off_label' => ($validated['waive_off_label'] ?? '') !== '' ? $validated['waive_off_label'] : 'Waived Off',
            'updated_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Checkout rule updated successfully!');
    }
}

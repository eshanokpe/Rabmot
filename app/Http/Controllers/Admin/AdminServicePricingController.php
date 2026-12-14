<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminServicePricingController extends Controller
{
    public function index()
    {
        $items = Service::latest()->paginate(20);

        return view('admin.pages.services.index', compact('items'));
    }

    public function create()
    {
        $catalogue = Service::catalogue();
        // Current price per service, so the form can show it as soon as one is picked.
        $currentPrices = Service::whereIn('name', $catalogue)->pluck('price', 'name');

        return view('admin.pages.services.create', compact('catalogue', 'currentPrices'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateService($request);
        $validated['commission_eligible'] = $request->boolean('commission_eligible');
        $adminId = Auth::guard('admin')->user()->id;

        // A service that already has a price is updated, never duplicated, and only
        // after the admin has seen the old and new price side by side.
        $existing = Service::where('name', $validated['name'])->first();
        if ($existing) {
            if (!$request->boolean('confirmed')) {
                return $this->confirmPriceChange($existing, $validated, route('admin.services.store'), 'POST', route('admin.services.create'));
            }

            $oldPrice = $existing->price;
            $existing->update($validated + ['updated_by' => $adminId]);

            return redirect()->route('admin.services.index')->with('success', $this->priceChangedMessage($existing, $oldPrice));
        }

        Service::create($validated + ['created_by' => $adminId, 'updated_by' => $adminId]);

        return redirect()->route('admin.services.index')->with('success', 'Service created successfully.');
    }

    public function edit($id)
    {
        $item = Service::find(decrypt($id));

        if (!$item) {
            return redirect()->route('admin.services.index')->with('error', 'Service not found.');
        }

        return view('admin.pages.services.edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        $item = Service::find(decrypt($id));

        if (!$item) {
            return redirect()->route('admin.services.index')->with('error', 'Service not found.');
        }

        // The service itself can't be renamed here; only its price and settings change.
        $request->merge(['name' => $item->name]);
        $validated = $this->validateService($request, false);
        $validated['commission_eligible'] = $request->boolean('commission_eligible');

        $priceChanged = round((float) $validated['price'], 2) !== round((float) $item->price, 2);
        if ($priceChanged && !$request->boolean('confirmed')) {
            return $this->confirmPriceChange($item, $validated, route('admin.services.update', ['id' => $id]), 'PUT', route('admin.services.edit', ['id' => $id]));
        }

        $oldPrice = $item->price;
        $item->update($validated + ['updated_by' => Auth::guard('admin')->user()->id]);

        return redirect()->route('admin.services.index')->with('success',
            $priceChanged ? $this->priceChangedMessage($item, $oldPrice) : 'Service updated successfully.');
    }

    public function toggleStatus($id)
    {
        $item = Service::find(decrypt($id));

        if (!$item) {
            return redirect()->route('admin.services.index')->with('error', 'Service not found.');
        }

        $item->status = $item->status === 'active' ? 'inactive' : 'active';
        $item->updated_by = Auth::guard('admin')->user()->id;
        $item->save();

        return redirect()->back()->with('success', 'Service ' . ($item->status === 'active' ? 'enabled' : 'disabled') . ' successfully.');
    }

    /** Show the "you are about to change this price" screen before anything is saved. */
    private function confirmPriceChange(Service $item, array $data, string $action, string $method, string $backUrl)
    {
        return view('admin.pages.services.confirm', compact('item', 'data', 'action', 'method', 'backUrl'));
    }

    private function priceChangedMessage(Service $item, $oldPrice): string
    {
        return sprintf('Price for %s updated from ₦%s to ₦%s.', $item->name, number_format($oldPrice, 2), number_format($item->price, 2));
    }

    private function validateService(Request $request, bool $mustBeInCatalogue = true): array
    {
        return $request->validate([
            // New entries must be one of the services Rabmot offers.
            'name' => $mustBeInCatalogue
                ? ['required', 'string', \Illuminate\Validation\Rule::in(Service::catalogue())]
                : 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'commission_rate_override' => 'nullable|numeric|min:0|max:100',
            'effective_date' => 'nullable|date',
        ], [
            'name.in' => 'Please choose a service from the list.',
        ]);
    }
}

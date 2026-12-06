<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\Store;
use App\Models\StoreCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = StoreCategory::orderBy('sort_order')->get();

        $stores = Store::with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->string('search') . '%'))
            ->orderByDesc('is_open')
            ->get();

        return response()->json([
            'categories' => $categories,
            'stores' => $stores,
        ]);
    }

   public function products(Request $request, Store $store): JsonResponse
    {
        $store->load([
            'category',
            'productCategories' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'products' => fn ($q) => $q
                ->with('productCategory:id,name_ar')
                ->where('is_available', true)
                ->when(
                    $request->filled('product_category_id'),
                    fn ($query) => $query->where('product_category_id', $request->integer('product_category_id'))
                ),
        ]);

        return response()->json([
            'store' => $store,
        ]);
    }

    public function addresses(Request $request): JsonResponse
    {
        return response()->json([
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'street_details' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_default' => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address = CustomerAddress::create([
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return response()->json(['address' => $address], 201);
    }
}
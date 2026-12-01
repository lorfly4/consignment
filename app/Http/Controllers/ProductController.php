<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['supplier', 'inventories'])
            ->when($request->filled('q'), fn ($query) => $query->where(function ($subQuery) use ($request) {
                $subQuery->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('sku', 'like', '%'.$request->string('q').'%')
                    ->orWhere('barcode', 'like', '%'.$request->string('q').'%');
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product, 'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('products.form', ['product' => $product, 'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('products.index')->with('success', 'Data barang berhasil diperbarui.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'sku' => ['required', 'string', 'max:80', 'unique:products,sku,'.$product?->id],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode,'.$product?->id],
            'selling_price' => ['required', 'integer', 'min:1'],
            'commission_type' => ['required', 'in:inherit,percent,fixed'],
            'commission_value' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}

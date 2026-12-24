<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin product management endpoints guarded by tenant isolation and permissions.
 */
class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:products-create')->only(['create', 'store']);
        $this->middleware('permission:products-update')->only(['edit', 'update']);
        $this->middleware('permission:products-delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $query = Product::query()
            ->when($request->user()?->business_id, fn ($q, $b) => $q->where('business_id', $b))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($sub) use ($search) {
                    $sub->where('product_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->orderBy('product_name');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $query->get(),
            ]);
        }

        $products = $query->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'business_id' => 'required|integer|exists:businesses,id',
            'product_name' => 'required_without:name|nullable|string|max:190',
            'name' => 'required_without:product_name|nullable|string|max:190',
            'product_code' => 'nullable|string|max:60',
            'sku' => 'nullable|string|max:60',
            'barcode' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
            'unit_id' => 'nullable|integer',
            'purchase_without_tax' => 'nullable|numeric',
            'purchase_with_tax' => 'nullable|numeric',
            'sales_price' => 'nullable|numeric',
            'price' => 'nullable|numeric',
            'stock' => 'nullable|integer',
        ]);

        $payload = $request->only([
            'business_id',
            'product_name',
            'name',
            'product_code',
            'category_id',
            'unit_id',
            'purchase_without_tax',
            'purchase_with_tax',
            'sales_price',
            'price',
            'stock',
        ]);
        if (empty($payload['product_name']) && ! empty($payload['name'])) {
            $payload['product_name'] = $payload['name'];
        } elseif (empty($payload['name']) && ! empty($payload['product_name'])) {
            $payload['name'] = $payload['product_name'];
        }

        $product = Product::create($payload);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Product created successfully.'),
                'data' => $product,
            ], 201);
        }

        return redirect()->route('admin.products.index')->with('success', __('Product created successfully.'));
    }

    public function show(Request $request, string $id)
    {
        $product = $this->findScopedProduct($request, $id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $product,
            ]);
        }

        return redirect()->route('admin.products.index', ['search' => $product->product_name]);
    }

    public function edit(Request $request, string $id)
    {
        $product = $this->findScopedProduct($request, $id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $product,
            ]);
        }

        return view('admin.products.create', compact('product'));
    }

    public function update(Request $request, string $id)
    {
        $product = $this->findScopedProduct($request, $id);

        $data = $request->only([
            'product_name',
            'name',
            'product_code',
            'category_id',
            'unit_id',
            'purchase_without_tax',
            'purchase_with_tax',
            'sales_price',
            'price',
            'stock',
        ]);
        $product->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Product updated successfully.'),
                'data' => $product,
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', __('Product updated successfully.'));
    }

    public function destroy(Request $request, string $id)
    {
        $product = $this->findScopedProduct($request, $id);
        $product->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Product deleted successfully.'),
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', __('Product deleted successfully.'));
    }

    public function export(Request $request): StreamedResponse
    {
        $products = Product::query()
            ->when($request->user()?->business_id, fn ($q, $b) => $q->where('business_id', $b))
            ->orderBy('product_name')
            ->get();

        return response()->streamDownload(function () use ($products) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Code', 'Name', 'Purchase Price', 'Sales Price', 'Stock']);
            foreach ($products as $product) {
                fputcsv($out, [
                    $product->id,
                    $product->product_code ?? '',
                    $product->product_name ?? $product->name ?? '',
                    $product->purchase_with_tax ?? $product->purchase_without_tax ?? 0,
                    $product->sales_price ?? $product->price ?? 0,
                    $product->stock ?? 0,
                ]);
            }
            fclose($out);
        }, 'products.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function findScopedProduct(Request $request, string $id): Product
    {
        return Product::query()
            ->when($request->user()?->business_id, fn ($q, $b) => $q->where('business_id', $b))
            ->findOrFail($id);
    }
}

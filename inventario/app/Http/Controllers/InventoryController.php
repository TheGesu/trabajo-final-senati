<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'stock' => 'nullable|in:bajo']);
        $query = trim($filters['q'] ?? '');
        $low = ($filters['stock'] ?? '') === 'bajo';
        $products = Product::query()
            ->when($query !== '', fn ($builder) => $builder->where(function ($where) use ($query) {
                $term = '%'.$query.'%';
                $where->where('name', 'like', $term)->orWhere('sku', 'like', $term);
            }))
            ->when($low, fn ($builder) => $builder->whereColumn('stock', '<=', 'low_stock_threshold'))
            ->orderBy('name')->paginate(12)->withQueryString();
        $summary = Product::query()->selectRaw(
            'COUNT(*) AS products, COALESCE(SUM(stock), 0) AS units,
             COALESCE(SUM(CASE WHEN stock <= low_stock_threshold THEN 1 ELSE 0 END), 0) AS low'
        )->first();
        $movements = DB::table('movements')->join('products', 'products.id', '=', 'movements.product_id')
            ->select('movements.*', 'products.name')->latest('movements.id')->limit(8)->get();

        return view('inventory', compact('products', 'summary', 'movements', 'query', 'low'));
    }

    public function create(Request $request): RedirectResponse
    {
        $sku = $request->input('sku');
        if (is_string($sku)) {
            $request->merge(['sku' => strtoupper(trim($sku))]);
        }
        $product = $request->validate([
            'sku' => 'required|alpha_dash:ascii|max:40|unique:products,sku',
            'name' => 'required|string|max:120',
            'low_stock_threshold' => 'required|integer|min:0|max:1000000',
        ]);
        try {
            Product::create($product);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['sku' => 'Ese SKU ya está registrado.']);
        }

        return back()->with('status', 'Producto registrado.');
    }

    public function move(Request $request, Product $product): RedirectResponse
    {
        $movement = $request->validateWithBag('movement', [
            'kind' => 'required|in:entrada,salida',
            'quantity' => 'required|integer|min:1|max:1000000',
            'note' => 'nullable|string|max:180',
        ]);
        $quantity = (int) $movement['quantity'];
        DB::transaction(function () use ($product, $movement, $quantity) {
            $departure = $movement['kind'] === 'salida';
            $row = Product::query()->whereKey($product->id);
            $updated = $departure
                ? $row->where('stock', '>=', $quantity)->decrement('stock', $quantity)
                : $row->where('stock', '<=', 1000000000 - $quantity)->increment('stock', $quantity);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'quantity' => $departure ? 'La salida supera el stock disponible.' : 'La entrada supera el límite de stock.',
                ])->errorBag('movement');
            }

            DB::table('movements')->insert([
                'product_id' => $product->id,
                'kind' => $movement['kind'],
                'quantity' => $quantity,
                'note' => $movement['note'] ?? null,
            ]);
        }, 3);

        return back()->with('status', 'Movimiento registrado.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;


class SalesController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_id' => 'required|integer|exists:locations,id',
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'nullable|numeric|min:0',
        ]);

        // 1) Verificamos stock disponible en esa ubicación
        $stock = Stock::firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'location_id' => $validated['location_id'],
            ],
            [
                'quantity' => 0
            ]
        );

        if ($stock->quantity < $validated['quantity']) {
            return response()->json([
                'error' => 'Stock insuficiente para vender.',
                'available_units' => $stock->quantity,
                'requested_units' => $validated['quantity'],
            ], 400);
        }

        // 2) Crear la venta
        $sale = Sale::create([
            'user_id' => null, // luego lo conectamos al login
            'location_id' => $validated['location_id'],
            'total' => 0
        ]);

        // 3) Calcular subtotal y total
        $price = $validated['price'] ?? null;
        $subtotal = null;

        if ($price !== null) {
            $subtotal = $price * $validated['quantity'];
        }

        // 4) Crear item
        $item = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'price' => $price,
            'subtotal' => $subtotal
        ]);

        // 5) Descontar stock
        $stock->quantity -= $validated['quantity'];
        $stock->save();

        // 6) Actualizar total si hay precio
        if ($subtotal !== null) {
            $sale->total = $subtotal;
            $sale->save();
        }

        return response()->json([
            'message' => 'Venta registrada correctamente ✅',
            'sale' => $sale,
            'item' => $item,
            'stock_after' => $stock
        ]);
    }

    public function storeMultiple(Request $request)
    {
        $validated = $request->validate([
            'location_id' => 'required|integer|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);

        $locationId = (int) $validated['location_id'];
        $items = $validated['items'];

        return DB::transaction(function () use ($locationId, $items) {

            // 1) Validar stock para todos los items antes de crear la venta
            foreach ($items as $item) {
                $stock = Stock::firstOrCreate(
                    [
                        'product_id' => $item['product_id'],
                        'location_id' => $locationId,
                    ],
                    ['quantity' => 0]
                );

                if ($stock->quantity < $item['quantity']) {
                    return response()->json([
                        'error' => 'Stock insuficiente para vender.',
                        'product_id' => $item['product_id'],
                        'available_units' => $stock->quantity,
                        'requested_units' => $item['quantity'],
                    ], 400);
                }
            }

            // 2) Crear la venta
            $sale = Sale::create([
                'user_id' => null,
                'location_id' => $locationId,
                'total' => 0
            ]);

            $total = 0;
            $createdItems = [];

            // 3) Crear items + descontar stock
            foreach ($items as $item) {
                $price = $item['price'] ?? null;
                $subtotal = null;

                if ($price !== null) {
                    $subtotal = $price * $item['quantity'];
                    $total += $subtotal;
                }

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $subtotal
                ]);

                $createdItems[] = $saleItem;

                // descontar stock
                $stock = Stock::where('product_id', $item['product_id'])
                    ->where('location_id', $locationId)
                    ->firstOrFail();

                $stock->quantity -= $item['quantity'];
                $stock->save();
            }

            // 4) Actualizar total
            $sale->total = $total;
            $sale->save();

            return response()->json([
                'message' => 'Venta múltiple registrada correctamente ✅',
                'sale' => $sale,
                'items' => $createdItems
            ]);
        });
    }



    public function index(Request $request)
    {
        // opcional: filtrar por location_id (tienda)
        $locationId = $request->query('location_id');

        $query = \App\Models\Sale::query()
            ->with(['items.product']) // cargamos items y producto
            ->orderBy('id', 'desc');

        if ($locationId !== null) {
            $query->where('location_id', (int) $locationId);
        }

        $sales = $query->get();

        return response()->json([
            'data' => $sales
        ]);
    }
}

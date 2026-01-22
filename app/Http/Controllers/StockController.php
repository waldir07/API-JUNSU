<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Stock;

class StockController extends Controller
{
    public function index(Request $request)
    {
        // 1) Leemos el location_id que viene por la URL:
        // /api/stock?location_id=1
        $locationId = $request->query(key: 'location_id');

        if ($locationId === null) {
            return response()->json(data: [
                'error' => 'Falta el parámetro location_id. Ej: /api/stock?location_id=1'
            ], status: 400);
        }

        $locationId = (int) $locationId;

        // 3) Buscamos en la tabla stocks por esa ubicación
        // y además traemos info del producto (sku y name)
        $stocks = Stock::where('location_id', $locationId)
            ->with('product:id,sku,name')
            ->get();

        // 4) Devolvemos el resultado en JSON
        return response()->json([
            'location_id' => (int) $locationId,
            'data' => $stocks
        ]);
    }

    public function entry(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'location_id' => 'required|integer|exists:locations,id',

            // Puedes mandar UNO de estos:
            'quantity' => 'nullable|integer|min:1', // unidades
            'boxes' => 'nullable|integer|min:1',    // cajones
        ]);

        // Validación extra: obligamos a que venga quantity o boxes
        if (empty($validated['quantity']) && empty($validated['boxes'])) {
            return response()->json([
                'error' => 'Debes enviar "quantity" (unidades) o "boxes" (cajones).'
            ], 400);
        }

        // Traemos el producto para saber cuántas unidades tiene por cajón
        $product = \App\Models\Product::findOrFail($validated['product_id']);
        $unitsPerBox = (int) ($product->units_per_box ?? 1);

        // Calculamos unidades finales
        $units = 0;

        if (!empty($validated['quantity'])) {
            $units += (int) $validated['quantity'];
        }

        if (!empty($validated['boxes'])) {
            $units += (int) $validated['boxes'] * $unitsPerBox;
        }

        // Creamos o buscamos el stock
        $stock = Stock::firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'location_id' => $validated['location_id'],
            ],
            [
                'quantity' => 0
            ]
        );


        // Sumamos unidades
        $stock->quantity += $units;
        $stock->save();

        return response()->json([
            'message' => 'Entrada registrada correctamente ✅',
            'info' => [
                'units_per_box' => $unitsPerBox,
                'units_added' => $units,
            ],
            'data' => $stock
        ]);
    }

    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'from_location_id' => 'required|integer|exists:locations,id',
            'to_location_id' => 'required|integer|exists:locations,id',

            // Puedes mandar UNO de estos:
            'quantity' => 'nullable|integer|min:1', // unidades
            'boxes' => 'nullable|integer|min:1',    // cajones
        ]);

        // Debe venir quantity o boxes
        if (empty($validated['quantity']) && empty($validated['boxes'])) {
            return response()->json([
                'error' => 'Debes enviar "quantity" (unidades) o "boxes" (cajones).'
            ], 400);
        }

        // No permitimos transferir a la misma ubicación
        if ($validated['from_location_id'] == $validated['to_location_id']) {
            return response()->json([
                'error' => 'from_location_id y to_location_id no pueden ser iguales.'
            ], 400);
        }

        // Traemos el producto para saber units_per_box
        $product = \App\Models\Product::findOrFail($validated['product_id']);
        $unitsPerBox = (int) ($product->units_per_box ?? 1);

        // Calculamos unidades totales
        $units = 0;

        if (!empty($validated['quantity'])) {
            $units += (int) $validated['quantity'];
        }

        if (!empty($validated['boxes'])) {
            $units += (int) $validated['boxes'] * $unitsPerBox;
        }

        // 1) Stock origen (debe existir y tener suficiente)
        $fromStock = Stock::firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'location_id' => $validated['from_location_id'],
            ],
            [
                'quantity' => 0
            ]
        );


        if ($fromStock->quantity < $units) {
            return response()->json([
                'error' => 'Stock insuficiente en la ubicación origen.',
                'available_units' => $fromStock->quantity,
                'requested_units' => $units,
            ], 400);
        }

        // 2) Stock destino (si no existe, lo creamos)
        $toStock = Stock::firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'location_id' => $validated['to_location_id'],
            ],
            [
                'quantity' => 0
            ]
        );


        // 3) Ejecutamos transferencia
        $fromStock->quantity -= $units;
        $fromStock->save();

        $toStock->quantity += $units;
        $toStock->save();

        return response()->json([
            'message' => 'Transferencia registrada correctamente ✅',
            'info' => [
                'units_per_box' => $unitsPerBox,
                'units_moved' => $units,
            ],
            'from' => $fromStock,
            'to' => $toStock,
        ]);
    }

    public function transform(Request $request)
    {
        $validated = $request->validate([
            'from_product_id' => 'required|integer|exists:products,id',
            'to_product_id' => 'required|integer|exists:products,id',

            'from_location_id' => 'required|integer|exists:locations,id',
            'to_location_id' => 'required|integer|exists:locations,id',

            'quantity' => 'nullable|integer|min:1',
            'boxes' => 'nullable|integer|min:1',
        ]);

        if (empty($validated['quantity']) && empty($validated['boxes'])) {
            return response()->json([
                'error' => 'Debes enviar "quantity" (unidades) o "boxes" (cajones).'
            ], 400);
        }

        $fromProduct = \App\Models\Product::findOrFail($validated['from_product_id']);
        $toProduct = \App\Models\Product::findOrFail($validated['to_product_id']);

        $unitsPerBox = (int) ($fromProduct->units_per_box ?? 1);

        $units = 0;

        if (!empty($validated['quantity'])) {
            $units += (int) $validated['quantity'];
        }

        if (!empty($validated['boxes'])) {
            $units += (int) $validated['boxes'] * $unitsPerBox;
        }

        $fromStock = Stock::firstOrCreate(
            [
                'product_id' => $validated['from_product_id'],
                'location_id' => $validated['from_location_id'],
            ],
            [
                'quantity' => 0
            ]
        );

        if ($fromStock->quantity < $units) {
            return response()->json([
                'error' => 'Stock insuficiente en el origen para transformar.',
                'available_units' => $fromStock->quantity,
                'requested_units' => $units,
            ], 400);
        }

        $toStock = Stock::firstOrCreate(
            [
                'product_id' => $validated['to_product_id'],
                'location_id' => $validated['to_location_id'],
            ],
            [
                'quantity' => 0
            ]
        );

        $fromStock->quantity -= $units;
        $fromStock->save();

        $toStock->quantity += $units;
        $toStock->save();

        return response()->json([
            'message' => 'Transformación registrada correctamente ✅',
            'info' => [
                'units_per_box_used' => $unitsPerBox,
                'units_transformed' => $units,
                'from_sku' => $fromProduct->sku,
                'to_sku' => $toProduct->sku,
            ],
            'from' => $fromStock,
            'to' => $toStock,
        ]);
    }

    
}

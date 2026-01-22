<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::select('id', 'sku', 'name')->orderBy('sku')->get();

        return response()->json([
            'data' => $products
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::cached();

        // Hanya produk aktif; eager load agar tidak N+1 dan aman dari preventLazyLoading.
        $products = Product::query()
            ->active()
            ->with(['primaryImage', 'category'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('home', compact('categories', 'products'));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Daftar kategori untuk area customer, di-cache 1 jam.
     */
    public static function cached()
    {
        return Cache::remember('categories', 3600, function () {
            return static::orderBy('name')->get();
        });
    }

    /**
     * Hapus cache daftar kategori. Panggil setiap kali data kategori berubah.
     */
    public static function forgetCached(): void
    {
        Cache::forget('categories');
    }
}

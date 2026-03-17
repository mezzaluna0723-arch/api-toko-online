<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /**
     * index: Menampilkan semua data produk beserta kategorinya
     */
    public function index()
    {
        // Mengambil produk terbaru beserta data kategorinya (Eager Loading)
        $products = Product::with('category')->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar Data Produk',
            'data'    => $products
        ], 200);
    }

    /**
     * store: Menyimpan produk baru dengan gambar
     */
    public function store(Request $request)
    {
        // Validasi data
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name'        => 'required',
            'price'       => 'required|numeric',
            'stock'       => 'required|numeric',
            'description' => 'nullable',
            // Gunakan 'nullable' jika Thunder Client kamu masih error upload, 
            // atau tetap 'required' jika sudah bisa upload file.
            'image'       => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Proses Upload Gambar
        $image = $request->file('image');
        $image->storeAs('public/products', $image->hashName());

        // Simpan ke database
        $product = Product::create([
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'price'       => $request->price,
            'stock'       => $request->stock,
            'description' => $request->description,
            'image'       => $image->hashName(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Produk Berhasil Ditambahkan',
            'data'    => $product
        ], 201);
    }

    /**
     * show: Menampilkan satu produk secara spesifik
     */
    public function show($id)
    {
        $product = Product::with('category')->find($id);

        if ($product) {
            return response()->json([
                'success' => true,
                'message' => 'Detail Produk',
                'data'    => $product
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Produk Tidak Ditemukan'
        ], 404);
    }

    /**
     * update: Memperbarui data produk
     */
    public function update(Request $request, $id)
    {
        $product = Product::find($id);
        if (!$product) return response()->json(['message' => 'Data tidak ditemukan'], 404);

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name'        => 'required',
            'price'       => 'required|numeric',
            'stock'       => 'required|numeric',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($validator->fails()) return response()->json($validator->errors(), 422);

        // Jika ada upload gambar baru
        if ($request->hasFile('image')) {
            // Hapus gambar lama
            Storage::delete('public/products/' . basename($product->image));

            // Upload gambar baru
            $image = $request->file('image');
            $image->storeAs('public/products', $image->hashName());

            $product->update([
                'category_id' => $request->category_id,
                'name'        => $request->name,
                'price'       => $request->price,
                'stock'       => $request->stock,
                'description' => $request->description,
                'image'       => $image->hashName(),
            ]);
        } else {
            // Update data tanpa mengganti gambar
            $product->update($request->except('image'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Produk Berhasil Diupdate',
            'data'    => $product
        ], 200);
    }

    /**
     * destroy: Menghapus produk dan file gambarnya
     */
    public function destroy($id)
    {
        $product = Product::find($id);

        if ($product) {
            // Hapus file gambar dari folder storage
            Storage::delete('public/products/' . basename($product->image));
            
            // Hapus data dari database
            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Produk Berhasil Dihapus'
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Data Tidak Ditemukan'
        ], 404);
    }
}
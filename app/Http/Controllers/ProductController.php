<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductRequest;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const FIELDS = ['id', 'sku', 'name', 'stock'];

    private const NOT_FOUND = 'Barang tidak ditemukan.';

    public function index(): JsonResponse
    {
        return response()->json(Product::orderBy('sku')->get(self::FIELDS));
    }

    public function store(SaveProductRequest $request): JsonResponse
    {
        return $this->save(new Product, $request, 201);
    }

    public function update(SaveProductRequest $request, int $id): JsonResponse
    {
        return $this->save(Product::find($id) ?? abort(404, self::NOT_FOUND), $request, 200);
    }

    public function destroy(int $id): Response
    {
        DB::transaction(function () use ($id) {
            // Kunci barang agar tidak ada penerimaan baru di antara pengecekan dan penghapusan.
            $product = Product::lockForUpdate()->find($id) ?? abort(404, self::NOT_FOUND);

            if ($product->receiptItems()->exists()) {
                abort(409, 'Barang tidak bisa dihapus karena sudah punya riwayat.');
            }

            $product->delete();
        });

        return response()->noContent();
    }

    private function save(Product $product, SaveProductRequest $request, int $status): JsonResponse
    {
        try {
            // Hanya sku dan name. Stok berubah lewat GoodsReceiptService.
            DB::transaction(fn () => $product->fill($request->validated())->save());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['sku' => SaveProductRequest::SKU_USED]);
        }

        return response()->json($product->only(self::FIELDS), $status);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoodsReceiptRequest;
use App\Models\GoodsReceipt;
use App\Services\GoodsReceiptService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class GoodsReceiptController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            GoodsReceipt::with('items.product:id,sku,name')->orderByDesc('id')->paginate(10)
        );
    }

    public function store(StoreGoodsReceiptRequest $request, GoodsReceiptService $service): JsonResponse
    {
        try {
            $receipt = $service->receive(
                $request->integer('product_id'),
                $request->integer('qty'),
                $request->validated('reference_no'),
                $request->validated('note'),
            );
        } catch (UniqueConstraintViolationException) {
            // Referensi yang sama tersimpan oleh request lain setelah validasi lolos.
            throw ValidationException::withMessages(['reference_no' => StoreGoodsReceiptRequest::REFERENCE_USED]);
        }

        return response()->json($receipt, 201);
    }

    public function void(int $id, GoodsReceiptService $service): JsonResponse
    {
        return response()->json($service->void($id));
    }
}

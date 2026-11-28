<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\MoneyExpense;
use App\Models\MoneySpace;
use App\Money\ReceiptImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The photo of an expense's receipt, one per expense.
 */
class ReceiptController extends Controller
{
    public function show(MoneySpace $space, MoneyExpense $expense): HttpResponse
    {
        $receipt = $expense->receipt;
        abort_if($receipt === null, 404);

        return response($receipt->image, 200, [
            'Content-Type' => $receipt->mime_type,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }

    public function store(Request $request, MoneySpace $space, MoneyExpense $expense, ReceiptImage $images): Response
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'max:15360'],
        ]);

        $expense->receipt()->updateOrCreate([], [
            'mime_type' => ReceiptImage::MIME_TYPE,
            'image' => $images->fromFile($request->file('image')->getRealPath()),
        ]);

        return response()->noContent();
    }

    public function destroy(MoneySpace $space, MoneyExpense $expense): Response
    {
        $expense->receipt()->delete();

        return response()->noContent();
    }
}

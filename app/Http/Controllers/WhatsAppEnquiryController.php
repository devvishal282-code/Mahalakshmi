<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppEnquiryController extends Controller
{
    public function store(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->status === 'active' && $product->show_marketplace, 404);

        AdminNotification::query()->create([
            'product_id' => $product->id,
            'type' => 'whatsapp_enquiry',
            'title' => 'New WhatsApp enquiry',
            'message' => "A customer opened WhatsApp enquiry for {$product->name}.",
            'data' => [
                'product_name' => $product->name,
                'product_url' => route('products.show', $product),
            ],
        ]);

        return response()->json(['message' => 'Enquiry recorded.'], 201);
    }
}

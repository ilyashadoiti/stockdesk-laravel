<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockDeskController extends Controller
{
    public function snapshot(): JsonResponse
    {
        $products = DB::table('products')->select('id','sku','name','category','price_cents','stock')->orderBy('sku')->get();
        $orders = DB::table('orders as o')
            ->leftJoin('order_items as i','i.order_id','=','o.id')
            ->select('o.id','o.customer_label','o.total_cents','o.status','o.created_at')
            ->selectRaw('COALESCE(SUM(i.quantity),0) as item_count')
            ->groupBy('o.id','o.customer_label','o.total_cents','o.status','o.created_at')
            ->orderByDesc('o.id')->limit(20)->get();
        return response()->json([
            'currency' => 'MAD',
            'products' => $products,
            'orders' => $orders,
            'summary' => [
                'products' => $products->count(),
                'units' => (int) $products->sum('stock'),
                'low_stock' => $products->where('stock','<=',5)->count(),
                'draft_total_cents' => (int) DB::table('orders')->sum('total_cents'),
                'draft_orders' => (int) DB::table('orders')->count(),
            ],
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $input = $request->validate([
            'customer_label' => ['required','string','min:2','max:80','regex:/^[\pL\pN ._-]+$/u'],
            'items' => ['required','array','list','min:1','max:6'],
            'items.*' => ['required','array:product_id,quantity'],
            'items.*.product_id' => ['required','integer','distinct','exists:products,id'],
            'items.*.quantity' => ['required','integer','min:1','max:20'],
        ]);

        $order = DB::transaction(function () use ($input) {
            $now = now();
            $total = 0;
            $rows = [];
            // Fixed lock order + atomic stock checks; all inventory changes roll back
            // if any item fails. Prices come from SQL, never from the client.
            $items = collect($input['items'])->sortBy('product_id')->values();
            foreach ($items as $index => $item) {
                $quantity = (int) $item['quantity'];
                $product = DB::table('products')->where('id',$item['product_id'])->lockForUpdate()->first();
                if (!$product) {
                    throw ValidationException::withMessages(['items'=>'A selected product is no longer available.']);
                }
                $updated = DB::table('products')->where('id',$product->id)->where('stock','>=',$quantity)
                    ->decrement('stock',$quantity,['updated_at'=>$now]);
                if ($updated !== 1) {
                    throw ValidationException::withMessages(['items'=>"Not enough stock for {$product->name}."]);
                }
                $price = (int) $product->price_cents;
                $total += $price * $quantity;
                $rows[] = [
                    'product_id'=>$product->id, 'quantity'=>$quantity, 'unit_price_cents'=>$price,
                    'created_at'=>$now, 'updated_at'=>$now,
                ];
            }

            $id = DB::table('orders')->insertGetId([
                'customer_label'=>trim($input['customer_label']),
                'total_cents'=>$total, 'status'=>'draft',
                'created_at'=>$now, 'updated_at'=>$now,
            ]);
            DB::table('order_items')->insert(array_map(fn ($row) => $row+['order_id'=>$id], $rows));
            return ['id'=>$id,'customer_label'=>trim($input['customer_label']),'total_cents'=>$total,'status'=>'draft','currency'=>'MAD'];
        });

        return response()->json(['message'=>'Demo draft created. Stock updated; no payment collected.','order'=>$order],201);
    }
}

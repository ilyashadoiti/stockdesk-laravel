<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fictitious products; re-seeding never resets stock.
        $now = now();
        $items = [
            ['sku'=>'AT-001','name'=>'Everyday notebook','category'=>'Stationery','price_cents'=>4500,'stock'=>48],
            ['sku'=>'AT-002','name'=>'Studio pencil set','category'=>'Stationery','price_cents'=>6500,'stock'=>24],
            ['sku'=>'AT-003','name'=>'Canvas tote','category'=>'Accessories','price_cents'=>8900,'stock'=>16],
            ['sku'=>'AT-004','name'=>'Travel organizer','category'=>'Accessories','price_cents'=>14900,'stock'=>5],
            ['sku'=>'AT-005','name'=>'Desk lamp','category'=>'Workspace','price_cents'=>24900,'stock'=>8],
            ['sku'=>'AT-006','name'=>'Felt desk mat','category'=>'Workspace','price_cents'=>11900,'stock'=>3],
        ];
        foreach ($items as $item) {
            DB::table('products')->insertOrIgnore($item+['created_at'=>$now,'updated_at'=>$now]);
        }
    }
}

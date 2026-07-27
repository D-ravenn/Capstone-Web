<?php

use App\Enums\InventoryTransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            // Total stock recorded via opening/stock-in; consumption only reduces current_stock.
            $table->decimal('recorded_stock', 12, 2)->default(0)->after('current_stock');
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $items = DB::table('inventory_items')->select('id', 'current_stock')->get();
            foreach ($items as $item) {
                $stockIn = (float) DB::table('inventory_transactions')
                    ->where('inventory_item_id', $item->id)
                    ->where('type', InventoryTransactionType::StockIn->value)
                    ->sum('quantity');
                $recorded = max((float) $item->current_stock, $stockIn);
                DB::table('inventory_items')
                    ->where('id', $item->id)
                    ->update(['recorded_stock' => $recorded]);
            }
        } else {
            DB::statement("
                UPDATE inventory_items
                SET recorded_stock = GREATEST(
                    current_stock,
                    COALESCE((
                        SELECT SUM(inventory_transactions.quantity)
                        FROM inventory_transactions
                        WHERE inventory_transactions.inventory_item_id = inventory_items.id
                          AND inventory_transactions.type = 'stock_in'
                    ), 0)
                )
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('recorded_stock');
        });
    }
};

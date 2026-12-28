<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations, keeping the oldest row of each customer's product before the index forbids repeats.
     */
    public function up(): void
    {
        DB::table('compare_items')
            ->select('customer_id', 'product_id', DB::raw('MIN(id) as kept_id'))
            ->groupBy('customer_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(fn ($duplicate) => DB::table('compare_items')
                ->where('customer_id', $duplicate->customer_id)
                ->where('product_id', $duplicate->product_id)
                ->where('id', '<>', $duplicate->kept_id)
                ->delete());

        Schema::table('compare_items', function (Blueprint $table): void {
            $table->unique(['customer_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations, rebuilding the customer foreign key MySQL may have moved onto the unique index.
     */
    public function down(): void
    {
        Schema::table('compare_items', function (Blueprint $table): void {
            $table->dropForeign(['customer_id']);

            $table->dropUnique(['customer_id', 'product_id']);

            $table->foreign('customer_id')->references('id')->on('customers')->onUpdate('cascade')->onDelete('cascade');
        });
    }
};

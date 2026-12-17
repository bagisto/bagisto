<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_customer_group_prices', function (Blueprint $table): void {
            $table->string('unique_id')->nullable()->unique();
        });

        DB::table('product_customer_group_prices')
            ->update(['unique_id' => DB::raw(db_grammar()->concatWs('|', 'qty', 'product_id', 'customer_group_id'))]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_customer_group_prices', function (Blueprint $table): void {
            $table->dropColumn('unique_id');
        });
    }
};

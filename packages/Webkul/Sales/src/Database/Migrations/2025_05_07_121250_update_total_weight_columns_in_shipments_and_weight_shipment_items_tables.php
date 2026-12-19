<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->decimal('total_weight', 12, 4)->nullable()->change();
        });

        Schema::table('shipment_items', function (Blueprint $table): void {
            $table->decimal('weight', 12, 4)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('shipment_items', function (Blueprint $table): void {
            $table->integer('weight')->nullable()->change();
        });

        Schema::table('shipments', function (Blueprint $table): void {
            $table->integer('total_weight')->nullable()->change();
        });
    }
};

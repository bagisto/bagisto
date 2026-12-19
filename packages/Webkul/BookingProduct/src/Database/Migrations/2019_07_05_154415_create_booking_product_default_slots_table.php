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
        Schema::create('booking_product_default_slots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('booking_product_id');
            $table->string('booking_type');
            $table->integer('duration')->nullable();
            $table->integer('break_time')->nullable();
            $table->jsonb('slots')->nullable();

            $table->foreign('booking_product_id')
                ->references('id')->on('booking_products')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_product_default_slots');
    }
};

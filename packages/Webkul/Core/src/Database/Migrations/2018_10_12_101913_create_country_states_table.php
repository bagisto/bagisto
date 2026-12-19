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
        Schema::create('country_states', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('country_id')->nullable()->unsigned();
            $table->string('country_code')->nullable();
            $table->string('code')->nullable();
            $table->string('default_name')->nullable();

            $table->foreign('country_id')->references('id')->on('countries')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('country_states');
    }
};

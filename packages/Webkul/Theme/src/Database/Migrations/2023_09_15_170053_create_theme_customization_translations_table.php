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
        Schema::create('theme_customization_translations', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('theme_customization_id')->unsigned();
            $table->string('locale');
            $table->jsonb('options');
            $table->foreign('theme_customization_id', 'theme_customization_id_foreign')->references('id')->on('theme_customizations')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('theme_customization_translations');
    }
};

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
        Schema::table('imports', function (Blueprint $table): void {
            $table->string('image_source')->default('directory')->after('images_directory_path');

            $table->string('images_archive_name')->nullable()->after('image_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('imports', function (Blueprint $table): void {
            $table->dropColumn(['images_archive_name', 'image_source']);
        });
    }
};

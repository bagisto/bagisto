<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Every locale starts from the banner the category had, so the storefront
     * shows what it did before.
     */
    public function up(): void
    {
        Schema::table('category_translations', function (Blueprint $table): void {
            $table->text('banner_path')->nullable()->after('logo_alt');
        });

        DB::table('category_translations')->update([
            'banner_path' => DB::table('categories')
                ->select('categories.banner_path')
                ->whereColumn('categories.id', 'category_translations.category_id'),
        ]);

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('banner_path');
        });
    }

    /**
     * Reverse the migrations. A category holds a single banner again, the one of its first locale
     * that has any.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->text('banner_path')->nullable();
        });

        DB::table('categories')->update([
            'banner_path' => DB::table('category_translations')
                ->select('category_translations.banner_path')
                ->whereColumn('category_translations.category_id', 'categories.id')
                ->whereNotNull('category_translations.banner_path')
                ->orderBy('category_translations.id')
                ->limit(1),
        ]);

        Schema::table('category_translations', function (Blueprint $table): void {
            $table->dropColumn('banner_path');
        });
    }
};

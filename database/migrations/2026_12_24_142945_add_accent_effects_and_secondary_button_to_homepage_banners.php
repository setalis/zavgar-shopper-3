<?php

declare(strict_types=1);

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
        Schema::table('homepage_banners', function (Blueprint $table): void {
            $table->smallInteger('accent_rotation')->default(0);
            $table->string('accent_shadow')->default('soft');
            $table->string('secondary_button_text')->nullable();
            $table->string('secondary_button_url', 2048)->nullable();
            $table->string('secondary_button_style')->default('outline');
        });

        DB::table('homepage_banners')->where('size', 'large')->where('placement', 'bento')
            ->update(['accent_rotation' => -4, 'accent_shadow' => 'hero']);

        Schema::table('catalog_translations', function (Blueprint $table): void {
            $table->string('secondary_button_text')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalog_translations', function (Blueprint $table): void {
            $table->dropColumn('secondary_button_text');
        });

        Schema::table('homepage_banners', function (Blueprint $table): void {
            $table->dropColumn(['accent_rotation', 'accent_shadow', 'secondary_button_text', 'secondary_button_url', 'secondary_button_style']);
        });
    }
};

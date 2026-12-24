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
            $table->string('eyebrow_color')->nullable();
        });

        DB::table('homepage_banners')
            ->whereNotNull('text_color')
            ->update(['eyebrow_color' => DB::raw('text_color')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('homepage_banners', function (Blueprint $table): void {
            $table->dropColumn('eyebrow_color');
        });
    }
};

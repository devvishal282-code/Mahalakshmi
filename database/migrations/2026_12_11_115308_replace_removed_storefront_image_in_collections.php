<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('collections')
            ->where('image_path', 'images/storefront/look-blooming-ivory.jpg')
            ->update([
                'image_path' => 'images/storefront/graceful-silhouette.jpg',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('collections')
            ->where('image_path', 'images/storefront/graceful-silhouette.jpg')
            ->where('image_alt', 'Detailed Indian outfit with soft textures')
            ->update([
                'image_path' => 'images/storefront/look-blooming-ivory.jpg',
                'updated_at' => now(),
            ]);
    }
};

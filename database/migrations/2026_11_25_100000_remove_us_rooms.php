<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The couples-only "Us" rooms (permanent two-person rooms) were removed from the product.
 * Delete those rooms (participants, votes and results cascade) and drop the flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('match_rooms')->where('is_persistent', true)->delete();
        // Every room expires now; give any stray null a normal lifetime.
        DB::table('match_rooms')->whereNull('expires_at')->update(['expires_at' => now()->addDay()]);

        Schema::table('match_rooms', function (Blueprint $table) {
            $table->dropColumn('is_persistent');
        });
    }

    public function down(): void
    {
        Schema::table('match_rooms', function (Blueprint $table) {
            $table->boolean('is_persistent')->default(false)->after('theme');
        });
    }
};

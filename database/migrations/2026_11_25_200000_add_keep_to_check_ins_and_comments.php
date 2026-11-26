<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - check_ins.keep: "Just tonight" (false: deleted 24h later, photo included) or "Keep it" (stays on the profile).
 * - comments: short comments on check-ins and verdicts/takes, visible to whoever can see the post.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->boolean('keep')->default(false)->after('photo_path');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('commentable'); // CheckIn | DiaryEntry (integer ids)
            $table->string('body', 280);
            $table->timestamps();

            $table->index(['commentable_type', 'commentable_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropColumn('keep');
        });
    }
};

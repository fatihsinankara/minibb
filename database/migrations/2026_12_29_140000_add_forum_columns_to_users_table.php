<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'username');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
            $table->string('role', 20)->default('member');
            $table->string('bio', 500)->nullable();
            $table->string('avatar_path')->nullable();
            $table->unsignedInteger('discussions_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->unsignedInteger('thanks_received_count')->default(0)->index();
            $table->timestamp('all_read_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('banned_at')->nullable();
            $table->string('ban_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['thanks_received_count']);
            $table->dropColumn([
                'role', 'bio', 'avatar_path', 'discussions_count', 'comments_count', 'thanks_received_count',
                'all_read_at', 'last_active_at', 'banned_at', 'ban_reason',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('username', 'name');
        });
    }
};

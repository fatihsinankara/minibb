<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 180);
            $table->text('body');
            $table->mediumText('body_html');
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->unsignedInteger('thanks_count')->default(0);
            $table->foreignId('last_commenter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_activity_at');
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['pinned_at', 'last_activity_at']);
            $table->index(['category_id', 'pinned_at', 'last_activity_at']);

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText(['title', 'body']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discussions');
    }
};

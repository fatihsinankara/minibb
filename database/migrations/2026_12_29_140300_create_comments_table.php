<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->mediumText('body_html');
            $table->unsignedInteger('thanks_count')->default(0);
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['discussion_id', 'id']);

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText('body');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};

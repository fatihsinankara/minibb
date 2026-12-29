<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thanks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('thankable');
            $table->timestamps();
            $table->unique(['user_id', 'thankable_type', 'thankable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thanks');
    }
};

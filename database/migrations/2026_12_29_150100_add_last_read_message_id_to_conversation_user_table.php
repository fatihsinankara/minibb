<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->unsignedBigInteger('last_read_message_id')->nullable()->after('last_read_at');
        });

        DB::update('update conversation_user set last_read_message_id = (
            select max(messages.id) from messages
            where messages.conversation_id = conversation_user.conversation_id
                and messages.created_at <= conversation_user.last_read_at
        ) where last_read_at is not null');
    }

    public function down(): void
    {
        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropColumn('last_read_message_id');
        });
    }
};

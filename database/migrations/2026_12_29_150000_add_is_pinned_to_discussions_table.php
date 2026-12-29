<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discussions', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('body_html');
        });

        DB::table('discussions')->whereNotNull('pinned_at')->update(['is_pinned' => true]);

        // deleted_at comes before the sort columns: every list filters "is null" on it.
        Schema::table('discussions', function (Blueprint $table) {
            $table->index(['deleted_at', 'is_pinned', 'last_activity_at'], 'discussions_list_index');
            $table->index(['category_id', 'deleted_at', 'is_pinned', 'last_activity_at'], 'discussions_category_list_index');
            $table->index(['category_id', 'deleted_at', 'last_activity_at'], 'discussions_category_latest_index');
        });
    }

    public function down(): void
    {
        Schema::table('discussions', function (Blueprint $table) {
            $table->dropIndex('discussions_list_index');
            $table->dropIndex('discussions_category_list_index');
            $table->dropIndex('discussions_category_latest_index');
            $table->dropColumn('is_pinned');
        });
    }
};

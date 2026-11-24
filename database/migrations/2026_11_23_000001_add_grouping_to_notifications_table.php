<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('notifications', 'group_key')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('group_key', 120)->nullable()->after('reference_type');
            $table->unsignedInteger('group_count')->default(1)->after('group_key');

            $table->index(['user_id', 'group_key', 'is_read'], 'notifications_group_lookup_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('notifications', 'group_key')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_group_lookup_index');
            $table->dropColumn(['group_key', 'group_count']);
        });
    }
};

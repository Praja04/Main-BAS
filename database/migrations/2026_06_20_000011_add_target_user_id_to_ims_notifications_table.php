<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ims_notifications', function (Blueprint $table) {
            $table->foreignId('target_user_id')
                ->nullable()
                ->after('target_role')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->index(['target_user_id', 'is_read'], 'ims_notif_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ims_notifications', function (Blueprint $table) {
            $table->dropIndex('ims_notif_user_read_idx');
            $table->dropConstrainedForeignId('target_user_id');
        });
    }
};

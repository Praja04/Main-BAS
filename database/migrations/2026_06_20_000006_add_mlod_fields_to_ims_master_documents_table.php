<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ims_master_documents', function (Blueprint $table) {
            $table->string('original_file_name')->nullable()->after('file_path');
            $table->date('issue_date')->nullable()->after('effective_date');
            $table->date('revision_date')->nullable()->after('issue_date');
            $table->string('pic')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ims_master_documents', function (Blueprint $table) {
            $table->dropColumn(['original_file_name', 'issue_date', 'revision_date', 'pic']);
        });
    }
};

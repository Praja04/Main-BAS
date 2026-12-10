<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ims_document_requests', 'issue_date')) {
            Schema::table('ims_document_requests', function (Blueprint $table) {
                $table->date('issue_date')->nullable()->after('request_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ims_document_requests', 'issue_date')) {
            Schema::table('ims_document_requests', function (Blueprint $table) {
                $table->dropColumn('issue_date');
            });
        }
    }
};

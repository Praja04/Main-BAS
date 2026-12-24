<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 40);
            $table->unsignedBigInteger('document_id');
            $table->string('doc_number', 120)->nullable();
            $table->string('doc_title', 255)->nullable();
            $table->string('action', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name', 150);
            $table->string('user_nik', 50)->nullable();
            $table->string('user_dept', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['document_type', 'document_id', 'action'], 'ims_doc_access_target_idx');
            $table->index(['user_id'], 'ims_doc_access_user_idx');
            $table->index(['created_at'], 'ims_doc_access_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_document_access_logs');
    }
};

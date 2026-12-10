<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_document_requests', function (Blueprint $table) {
            $table->id();
            $table->string('req_number')->unique();
            $table->date('request_date');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requester_name');
            $table->string('dept');
            $table->string('div');
            $table->string('type_of_req');
            $table->unsignedInteger('revision_number')->nullable();
            $table->string('type_of_doc');
            $table->foreignId('master_document_id')->nullable()->constrained('ims_master_documents')->nullOnDelete();
            $table->string('doc_number');
            $table->string('doc_title');
            $table->text('detail_before');
            $table->text('detail_after');
            $table->string('file_path');
            $table->string('original_file_name')->nullable();
            $table->unsignedTinyInteger('current_step_order')->default(1);
            $table->string('current_step_role')->nullable();
            $table->string('status')->default('Pending');
            $table->unsignedTinyInteger('revision_count')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_document_requests');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_document_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('master_document_id')->constrained('ims_master_documents')->cascadeOnDelete();
            $table->foreignId('document_request_id')->nullable()->constrained('ims_document_requests')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('event_type', 40);
            $table->string('source', 30)->default('MLOD Manual');
            $table->string('doc_number');
            $table->string('doc_title');
            $table->unsignedInteger('revision_number')->default(0);
            $table->string('status', 30)->default('Aktif');
            $table->date('issue_date')->nullable();
            $table->date('revision_date')->nullable();
            $table->text('detail_before')->nullable();
            $table->text('detail_after')->nullable();
            $table->json('changes')->nullable();
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_file_name')->nullable();
            $table->timestamp('event_at')->useCurrent();
            $table->timestamps();

            $table->index(['master_document_id', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_document_histories');
    }
};

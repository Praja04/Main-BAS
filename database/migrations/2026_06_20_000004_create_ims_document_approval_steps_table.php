<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_document_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_request_id')->constrained('ims_document_requests')->cascadeOnDelete();
            $table->unsignedTinyInteger('step_order');
            $table->string('approver_role');
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('Pending');
            $table->text('remarks')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_document_approval_steps');
    }
};

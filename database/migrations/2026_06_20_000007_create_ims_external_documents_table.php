<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_external_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year_of_issue');
            $table->text('doc_title');
            $table->string('source');
            $table->string('status')->default('Aktif');
            $table->string('file_path')->nullable();
            $table->string('original_file_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_external_documents');
    }
};

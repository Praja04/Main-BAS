<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_master_documents', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number')->unique();
            $table->string('doc_title');
            $table->string('type_of_doc');
            $table->string('dept')->nullable();
            $table->string('div')->nullable();
            $table->unsignedInteger('revision_number')->default(0);
            $table->string('file_path')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_master_documents');
    }
};

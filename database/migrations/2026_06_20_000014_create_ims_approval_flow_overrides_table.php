<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ims_approval_flow_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('dept', 100);
            $table->string('div', 100)->default('ALL');
            $table->string('type_of_doc', 100)->default('ALL');
            $table->json('flow_roles');
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['dept', 'div', 'type_of_doc'], 'ims_flow_overrides_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ims_approval_flow_overrides');
    }
};

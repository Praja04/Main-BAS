<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->default('ALL');
            $table->string('approval_role', 50);
            $table->string('dept', 100)->default('ALL');
            $table->string('div', 100)->default('ALL');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['module', 'approval_role', 'dept', 'div', 'user_id'],
                'approval_workflows_unique_plot'
            );
            $table->index(
                ['module', 'approval_role', 'dept', 'div', 'is_active'],
                'approval_workflows_lookup_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
    }
};

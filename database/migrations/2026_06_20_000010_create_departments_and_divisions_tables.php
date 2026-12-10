<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('code', 20)->nullable();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        $departments = [
            ['code' => 'ENG', 'name' => 'Engineering'],
            ['code' => 'WRH', 'name' => 'Warehouse'],
            ['code' => 'PRD', 'name' => 'Production'],
            ['code' => 'QC',  'name' => 'Quality Control'],
            ['code' => 'QA',  'name' => 'QA'],
            ['code' => 'IMS', 'name' => 'IMS'],
            ['code' => 'ITE', 'name' => 'ITE'],
            ['code' => 'HRGA', 'name' => 'HRGA'],
            ['code' => 'FMN', 'name' => 'FMN'],
            ['code' => 'PPIC', 'name' => 'PPIC'],
            ['code' => 'FIN', 'name' => 'Finance'],
            ['code' => 'PUR', 'name' => 'Purchasing'],
        ];

        DB::table('departments')->insert(array_map(fn ($d) => [
            'code' => $d['code'],
            'name' => $d['name'],
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $departments));

        $divisions = [
            ['code' => 'MFG', 'name' => 'Manufacturing'],
            ['code' => 'TEC', 'name' => 'Technical'],
            ['code' => 'QTY', 'name' => 'Quality'],
            ['code' => 'SCM', 'name' => 'Supply Chain'],
            ['code' => 'CRP', 'name' => 'Corporate Support'],
        ];

        DB::table('divisions')->insert(array_map(fn ($v) => [
            'department_id' => null,
            'code' => $v['code'],
            'name' => $v['name'],
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $divisions));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('departments');
    }
};

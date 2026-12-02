<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_custom_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('label', 100);
            $table->string('slug', 120)->unique();
            $table->string('type', 20);
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('employee_custom_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('employee_custom_attributes')->cascadeOnDelete();
            $table->longText('value')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_custom_values');
        Schema::dropIfExists('employee_custom_attributes');
    }
};

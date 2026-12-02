<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_shifts', function (Blueprint $table) {
            // Drop old columns
            $table->dropColumn(['group_code', 'group_name']);

            // Add new column
            $table->unsignedBigInteger('group_id')->nullable()->after('shift_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('employee_shifts', function (Blueprint $table) {
            $table->dropColumn('group_id');
            $table->string('group_code')->nullable()->after('shift_id');
            $table->string('group_name')->nullable()->after('group_code');
        });
    }
};
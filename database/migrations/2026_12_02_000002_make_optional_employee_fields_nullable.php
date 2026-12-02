<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'email')) {
                $table->string('email')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'branch')) {
                $table->string('branch')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'department')) {
                $table->string('department')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'designation')) {
                $table->string('designation')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'date_of_joining')) {
                $table->date('date_of_joining')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'employment_type')) {
                $table->string('employment_type')->nullable()->change();
            }
            if (Schema::hasColumn('employees', 'employment_status')) {
                $table->string('employment_status')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Optional employee fields remain nullable.
    }
};

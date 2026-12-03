<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('weekend_setups')) {
            Schema::create('weekend_setups', function (Blueprint $table) {
                $table->id();
                $table->string('title', 100)->unique();
                $table->text('days');
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('employees', 'weekend_setup_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->unsignedBigInteger('weekend_setup_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'weekend_setup_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('weekend_setup_id');
            });
        }

        Schema::dropIfExists('weekend_setups');
    }
};

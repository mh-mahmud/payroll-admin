<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'first_name')) {
                $table->string('first_name', 100)->nullable()->after('employee_code');
            }
            if (! Schema::hasColumn('employees', 'middle_name')) {
                $table->string('middle_name', 100)->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('employees', 'last_name')) {
                $table->string('last_name', 100)->nullable()->after('middle_name');
            }
            if (! Schema::hasColumn('employees', 'ssn')) {
                $table->string('ssn', 50)->nullable()->after('last_name');
            }
            if (! Schema::hasColumn('employees', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('ssn');
            }
        });

        if (Schema::hasColumn('employees', 'name')) {
            DB::table('employees')->orderBy('id')->each(function ($employee) {
                $parts = preg_split('/\s+/', trim((string) $employee->name), 3) ?: [];
                $firstName = $parts[0] ?? '';
                $middleName = count($parts) === 3 ? ($parts[1] ?? null) : null;
                $lastName = count($parts) === 3 ? ($parts[2] ?? '') : ($parts[1] ?? '');

                DB::table('employees')->where('id', $employee->id)->update([
                    'first_name' => $firstName ?: null,
                    'middle_name' => $middleName,
                    'last_name' => $lastName ?: null,
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('employees', 'first_name') ? 'first_name' : null,
                Schema::hasColumn('employees', 'middle_name') ? 'middle_name' : null,
                Schema::hasColumn('employees', 'last_name') ? 'last_name' : null,
                Schema::hasColumn('employees', 'ssn') ? 'ssn' : null,
                Schema::hasColumn('employees', 'marital_status') ? 'marital_status' : null,
            ]));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};

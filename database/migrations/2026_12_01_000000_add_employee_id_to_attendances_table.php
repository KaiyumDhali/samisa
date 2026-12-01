<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('attendances', 'employee_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->unsignedInteger('employee_id')->nullable()->after('machine_id');
            });
        }

        // employee_code (int) -> employees.id  ('000001' -> 1 -> id 38)
        DB::statement('UPDATE attendances a
            JOIN employees e ON CAST(e.employee_code AS UNSIGNED) = a.employee_code
            SET a.employee_id = e.id
            WHERE a.employee_id IS NULL');

        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['employee_id', 'date_only_record'], 'attendances_employee_id_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_employee_id_date_idx');
            $table->dropColumn('employee_id');
        });
    }
};

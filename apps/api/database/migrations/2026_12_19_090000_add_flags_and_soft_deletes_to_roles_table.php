<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('description')->nullable()->after('guard_name');
            $table->boolean('deleteable')->default(true)->after('description');
            $table->boolean('hideable')->default(false)->after('deleteable');
            $table->softDeletes();
        });

        if (Schema::hasIndex('roles', 'roles_name_guard_name_unique')) {
            Schema::table('roles', fn (Blueprint $table) => $table->dropUnique('roles_name_guard_name_unique'));
        }

        // Including deleted_at lets a soft-deleted role name be reused.
        Schema::table('roles', function (Blueprint $table) {
            $table->unique(['name', 'guard_name', 'deleted_at'], 'roles_name_guard_name_deleted_at_unique');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_name_guard_name_deleted_at_unique');
            $table->dropColumn(['description', 'deleteable', 'hideable']);
            $table->dropSoftDeletes();
            $table->unique(['name', 'guard_name'], 'roles_name_guard_name_unique');
        });
    }
};

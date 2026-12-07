<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('role', 20)->default(UserRole::MAHASISWA->value)->after('password')->index();
            $table->string('keycloak_sub', 100)->nullable()->unique()->after('role');
            $table->string('kode_identitas', 50)->nullable()->unique()->after('keycloak_sub');
            $table->string('nik', 30)->nullable()->after('kode_identitas');
            $table->string('preferred_username', 100)->nullable()->after('nik');
            $table->string('mobile', 30)->nullable()->after('preferred_username');
            $table->json('user_groups')->nullable()->after('mobile');
            $table->foreignId('faculty_id')->nullable()->after('user_groups')->constrained('faculties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('faculty_id');
            $table->dropColumn([
                'role',
                'keycloak_sub',
                'kode_identitas',
                'nik',
                'preferred_username',
                'mobile',
                'user_groups',
            ]);
            $table->string('password')->nullable(false)->change();
        });
    }
};

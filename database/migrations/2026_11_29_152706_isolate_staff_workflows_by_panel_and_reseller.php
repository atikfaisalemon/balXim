<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('reseller_staff')->default(false);
            $table->foreignId('staff_zone_id')->nullable()->constrained('zones')->nullOnDelete();
        });

        DB::table('users')->select(['id', 'username', 'pop_id'])->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                $pop = DB::table('pops')->find($user->pop_id);
                $ownerZone = $user->username === null ? null : DB::table('zones')->where('login_username', $user->username)->value('id');
                $staffPop = $pop && ! $pop->is_main;

                if ($ownerZone === null && ! $staffPop) {
                    continue;
                }

                $zoneId = $ownerZone ?? $pop?->zone_id;
                if ($zoneId === null && $staffPop) {
                    $zones = DB::table('zones')->where('pop_id', $pop->id)->limit(2)->pluck('id');
                    $zoneId = $zones->count() === 1 ? $zones->first() : null;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'reseller_staff' => true,
                    'staff_zone_id' => $zoneId,
                ]);
            }
        });

        Schema::rename('user_role_permissions', 'previous_user_role_permissions');

        Schema::create('user_role_permissions', function (Blueprint $table): void {
            $table->string('workspace')->default('main');
            $table->string('role');
            $table->json('menu_permissions')->nullable();
            $table->json('action_permissions')->nullable();
            $table->primary(['workspace', 'role']);
        });

        DB::table('user_role_permissions')->insertUsing(
            ['role', 'menu_permissions', 'action_permissions'],
            DB::table('previous_user_role_permissions')->select(['role', 'menu_permissions', 'action_permissions']),
        );
        Schema::drop('previous_user_role_permissions');

        Schema::table('user_teams', function (Blueprint $table): void {
            $table->string('workspace')->default('main');
            $table->dropUnique(['name']);
            $table->unique(['workspace', 'name']);
        });
    }

    public function down(): void
    {
        DB::table('user_teams')->where('workspace', '!=', 'main')->delete();
        Schema::table('user_teams', function (Blueprint $table): void {
            $table->dropUnique(['workspace', 'name']);
            $table->dropColumn('workspace');
            $table->unique('name');
        });

        Schema::rename('user_role_permissions', 'scoped_user_role_permissions');
        Schema::create('user_role_permissions', function (Blueprint $table): void {
            $table->string('role')->primary();
            $table->json('menu_permissions')->nullable();
            $table->json('action_permissions')->nullable();
        });

        DB::table('user_role_permissions')->insertUsing(
            ['role', 'menu_permissions', 'action_permissions'],
            DB::table('scoped_user_role_permissions')->where('workspace', 'main')->select(['role', 'menu_permissions', 'action_permissions']),
        );
        Schema::drop('scoped_user_role_permissions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('staff_zone_id');
            $table->dropColumn('reseller_staff');
        });
    }
};

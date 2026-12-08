<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('plain_password_hint')->nullable()->change();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        DB::table('users')->whereNotNull('plain_password_hint')->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'plain_password_hint' => Crypt::encryptString($user->plain_password_hint),
                ]);
            }
        });

        $mainUsers = DB::table('users')
            ->where(fn ($query) => $query->whereNull('pop_id')->orWhereIn('pop_id', DB::table('pops')->where('is_main', true)->select('id')))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('zones')->whereColumn('zones.login_username', 'users.username'));
        foreach (['menu_permissions', 'action_permissions'] as $attribute) {
            (clone $mainUsers)->where($attribute, '[]')->update([$attribute => null]);
        }

        Schema::create('user_role_permissions', function (Blueprint $table): void {
            $table->string('role')->primary();
            $table->json('menu_permissions')->nullable();
            $table->json('action_permissions')->nullable();
        });

        Schema::create('user_teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
        });

        Schema::create('user_team_members', function (Blueprint $table): void {
            $table->foreignId('user_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_team_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_team_members');
        Schema::dropIfExists('user_teams');
        Schema::dropIfExists('user_role_permissions');

        DB::table('users')->whereNotNull('plain_password_hint')->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'plain_password_hint' => Crypt::decryptString($user->plain_password_hint),
                ]);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->string('plain_password_hint')->nullable()->change();
        });
    }
};

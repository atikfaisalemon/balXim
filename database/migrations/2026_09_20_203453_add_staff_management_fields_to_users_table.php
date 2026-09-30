<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('plain_password_hint')->nullable()->after('password');
            $table->string('role')->default('Operations')->after('username');
            $table->string('status')->default('active')->after('role'); // active, deactivated, inactive
            $table->string('mobile')->nullable()->after('status');
            $table->string('mobile_2')->nullable()->after('mobile');
            $table->boolean('two_factor_enabled')->default(false)->after('mobile_2');
            $table->string('department')->nullable()->after('two_factor_enabled');
            $table->string('designation')->nullable()->after('department');
            $table->string('telegram_id')->nullable()->after('designation');
            $table->decimal('salary', 12, 2)->default(0.00)->after('telegram_id');
            $table->string('contact_person')->nullable()->after('salary');
            $table->string('contact_number')->nullable()->after('contact_person');
            $table->text('address')->nullable()->after('contact_number');
            $table->text('address_2')->nullable()->after('address');
            $table->string('district')->nullable()->after('address_2');
            $table->string('thana')->nullable()->after('district');
            $table->string('zip_code')->nullable()->after('thana');
            $table->string('country')->default('Bangladesh')->after('zip_code');
            $table->string('cash_group')->nullable()->after('country'); // e.g. CASH
            $table->json('allowed_ips')->nullable()->after('cash_group'); // IP whitelist array
            $table->json('menu_permissions')->nullable()->after('allowed_ips');
            $table->json('action_permissions')->nullable()->after('menu_permissions');
            $table->json('account_heads')->nullable()->after('action_permissions');
            $table->string('mr_book_no')->nullable()->after('account_heads');
            $table->text('notes')->nullable()->after('mr_book_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'plain_password_hint',
                'role',
                'status',
                'mobile',
                'mobile_2',
                'two_factor_enabled',
                'department',
                'designation',
                'telegram_id',
                'salary',
                'contact_person',
                'contact_number',
                'address',
                'address_2',
                'district',
                'thana',
                'zip_code',
                'country',
                'cash_group',
                'allowed_ips',
                'menu_permissions',
                'action_permissions',
                'account_heads',
                'mr_book_no',
                'notes',
            ]);
        });
    }
};

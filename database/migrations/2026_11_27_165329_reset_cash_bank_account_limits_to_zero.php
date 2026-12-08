<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cash_bank_accounts')->where('cash_limit', '!=', 0)->update(['cash_limit' => 0]);
    }

    /**
     * Previous account-specific limits cannot be reconstructed after resetting them.
     */
    public function down(): void {}
};

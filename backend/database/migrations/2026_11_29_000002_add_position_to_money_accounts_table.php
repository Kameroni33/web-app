<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A hand-picked order for accounts (0 = top). Existing accounts start
     * in A-Z order within each space, which is how they were shown before.
     */
    public function up(): void
    {
        Schema::table('money_accounts', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('name');
        });

        DB::table('money_accounts')->orderBy('space_id')->orderBy('name')->get(['id', 'space_id'])
            ->groupBy('space_id')
            ->each(fn ($accounts) => $accounts->values()->each(
                fn ($account, int $index) => DB::table('money_accounts')->where('id', $account->id)->update(['position' => $index]),
            ));
    }

    public function down(): void
    {
        Schema::table('money_accounts', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};

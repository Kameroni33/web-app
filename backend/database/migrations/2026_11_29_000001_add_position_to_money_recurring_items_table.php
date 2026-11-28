<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A hand-picked order for income and bills (0 = top). Existing items
     * keep the order they were added in.
     */
    public function up(): void
    {
        Schema::table('money_recurring_items', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('ends_on');
        });

        DB::table('money_recurring_items')->orderBy('id')->pluck('id')
            ->each(fn (int $id, int $index) => DB::table('money_recurring_items')->where('id', $id)->update(['position' => $index]));
    }

    public function down(): void
    {
        Schema::table('money_recurring_items', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};

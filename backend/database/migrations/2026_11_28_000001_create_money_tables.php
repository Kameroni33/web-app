<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Money app. Everything hangs off a space, never a profile, so
     * sharing a space is just adding a member. Amounts are integer cents.
     */
    public function up(): void
    {
        Schema::create('money_spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('name', 100);
            $table->char('home_currency', 3)->default('CAD');
            $table->timestamps();
        });

        Schema::create('money_space_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('money_spaces')->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            // Per-member preferences for this space, e.g. which insight cards show.
            $table->json('settings')->nullable();
            // The space with the latest value is the one the app opens next time.
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();

            $table->unique(['space_id', 'profile_id']);
        });

        Schema::create('money_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('money_spaces')->cascadeOnDelete();
            $table->string('name', 50);
            // Unspent budget carries into the next period instead of resetting.
            $table->boolean('rollover')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('money_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('money_spaces')->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('money_recurring_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('money_spaces')->cascadeOnDelete();
            $table->string('direction', 10); // income | expense
            $table->string('name', 100);
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->foreignId('category_id')->nullable()->constrained('money_categories')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('money_accounts')->nullOnDelete();
            // The amount is a guess (hydro, phone overages); the real one can be entered per date.
            $table->boolean('is_estimate')->default(false);
            $table->json('schedule');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        // Only the dates someone changed: a real amount for an estimate, or skipped.
        Schema::create('money_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurring_item_id')->constrained('money_recurring_items')->cascadeOnDelete();
            $table->date('due_on');
            $table->bigInteger('amount')->nullable();
            $table->boolean('skipped')->default(false);
            $table->timestamps();

            $table->unique(['recurring_item_id', 'due_on']);
        });

        Schema::create('money_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->unique()->constrained('money_spaces')->cascadeOnDelete();
            $table->string('period', 20); // weekly | biweekly | semimonthly | monthly
            // Periods line up with this date (a payday, or the 1st).
            $table->date('anchor_on');
            $table->timestamps();
        });

        Schema::create('money_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained('money_budgets')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('money_categories')->cascadeOnDelete();
            $table->bigInteger('amount');
            $table->timestamps();

            $table->unique(['budget_id', 'category_id']);
        });

        Schema::create('money_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained('money_spaces')->cascadeOnDelete();
            $table->foreignId('created_by_profile_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->text('description')->nullable(); // encrypted
            // Null while it waits in "look at later".
            $table->bigInteger('amount')->nullable();
            $table->char('currency', 3);
            // In the space's home currency at the day's rate; fixed once saved.
            $table->bigInteger('home_amount')->nullable();
            $table->date('spent_on');
            $table->foreignId('account_id')->nullable()->constrained('money_accounts')->nullOnDelete();
            $table->timestamps();

            $table->index(['space_id', 'spent_on']);
        });

        Schema::create('money_expense_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('money_expenses')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('money_categories')->cascadeOnDelete();
            $table->bigInteger('amount'); // in the expense's currency
        });

        Schema::create('money_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->unique()->constrained('money_expenses')->cascadeOnDelete();
            $table->string('mime_type', 50);
            $table->text('image'); // base64, like profile photos
            $table->timestamps();
        });

        Schema::create('money_exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->char('currency', 3);
            $table->date('rate_on');
            $table->decimal('rate_to_cad', 12, 6);
            $table->timestamps();

            $table->unique(['currency', 'rate_on']);
        });
    }

    public function down(): void
    {
        foreach ([
            'money_exchange_rates', 'money_receipts', 'money_expense_splits', 'money_expenses',
            'money_allocations', 'money_budgets', 'money_occurrences', 'money_recurring_items',
            'money_accounts', 'money_categories', 'money_space_members', 'money_spaces',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

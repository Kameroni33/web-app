<?php

namespace Tests\Feature\Money;

use App\Models\MoneyExchangeRate;
use App\Models\MoneyExpense;
use App\Models\MoneySpace;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo('2026-11-28 12:00:00');
    }

    /**
     * Open Money as $profile and return its own space's id.
     */
    private function openMoney(Profile $profile): int
    {
        $this->actingAsProfile($profile);

        return $this->getJson('/api/money/spaces')->assertOk()->json('data.0.id');
    }

    private function categoryId(int $space, string $name): int
    {
        return collect($this->getJson("/api/money/spaces/{$space}/categories")->json('data'))->firstWhere('name', $name)['id'];
    }

    public function test_each_profile_gets_its_own_space_with_default_categories(): void
    {
        $me = Profile::factory()->create(['name' => 'Kam']);
        $space = $this->openMoney($me);

        $this->getJson('/api/money/spaces')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kam')
            ->assertJsonPath('data.0.is_owner', true)
            ->assertJsonPath('data.0.current', true);
        $this->getJson("/api/money/spaces/{$space}/categories")->assertJsonPath('data.*.name', [
            'Housing', 'Utilities', 'Groceries', 'Eating out', 'Transport', 'Shopping', 'Leisure',
        ]);
        $this->getJson("/api/money/spaces/{$space}/budget")->assertJsonPath('data.period', 'monthly');
        $this->assertSame(1, MoneySpace::count());
    }

    public function test_other_people_cannot_reach_a_space(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $sameAccount = Profile::factory()->for(Profile::first()->user)->create();

        $this->actingAsProfile($sameAccount);
        $this->getJson("/api/money/spaces/{$space}/expenses")->assertNotFound();
        $this->getJson("/api/money/spaces/{$space}/summary")->assertNotFound();
    }

    public function test_sharing_a_space_and_remembering_which_one_is_open(): void
    {
        $owner = Profile::factory()->create(['name' => 'Kam']);
        $partner = Profile::factory()->for($owner->user)->create(['name' => 'Sam']);
        $stranger = Profile::factory()->create();
        $space = $this->openMoney($owner);

        $this->getJson("/api/money/spaces/{$space}/members")->assertJsonPath('data.candidates.*.name', ['Sam']);
        $this->postJson("/api/money/spaces/{$space}/members", ['profile_id' => $stranger->id])->assertJsonValidationErrors('profile_id');
        $this->postJson("/api/money/spaces/{$space}/members", ['profile_id' => $partner->id])->assertNoContent();

        $this->actingAsProfile($partner);
        $spaces = $this->getJson('/api/money/spaces')->assertJsonCount(2, 'data')->json('data');
        $this->assertSame(['Sam', 'Kam'], array_column($spaces, 'name'));

        // Sam can log spending in Kam's space, and it opens there next time.
        $this->postJson("/api/money/spaces/{$space}/expenses", ['description' => 'Pizza', 'amount' => 2400])->assertCreated();
        $this->postJson("/api/money/spaces/{$space}/open")->assertNoContent();
        $this->getJson('/api/money/spaces')->assertJsonPath('data.1.current', true);

        // Only the owner shares, and the owner can't be removed.
        $this->postJson("/api/money/spaces/{$space}/members", ['profile_id' => $stranger->id])->assertForbidden();
        $ownerMember = collect($this->getJson("/api/money/spaces/{$space}/members")->json('data.members'))->firstWhere('is_owner', true)['id'];
        $this->deleteJson("/api/money/spaces/{$space}/members/{$ownerMember}")->assertUnprocessable();
    }

    public function test_quick_entry_and_look_at_later(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $groceries = $this->categoryId($space, 'Groceries');

        $done = $this->postJson("/api/money/spaces/{$space}/expenses", [
            'description' => 'Costco', 'amount' => 8650, 'splits' => [['category_id' => $groceries]],
        ])->assertCreated()
            ->assertJsonPath('data.spent_on', '2026-11-28')
            ->assertJsonPath('data.currency', 'CAD')
            ->assertJsonPath('data.home_amount', 8650)
            ->assertJsonPath('data.splits.0.amount', 8650)
            ->assertJsonPath('data.complete', true)
            ->json('data.id');

        // A receipt captured with nothing filled in waits in "look at later".
        $later = $this->postJson("/api/money/spaces/{$space}/expenses", [])->assertCreated()->assertJsonPath('data.complete', false)->json('data.id');
        $this->getJson("/api/money/spaces/{$space}/expenses?incomplete=1")->assertJsonPath('data.*.id', [$later]);

        // Changing the total keeps a single category in step.
        $this->patchJson("/api/money/spaces/{$space}/expenses/{$done}", ['amount' => 9000])->assertJsonPath('data.splits.0.amount', 9000);

        $this->getJson("/api/money/spaces/{$space}/expenses/suggestions")
            ->assertJsonPath('data.0.description', 'Costco')
            ->assertJsonPath('data.0.category_id', $groceries);

        // Stored encrypted.
        $this->assertStringNotContainsString('Costco', (string) MoneyExpense::query()->toBase()->value('description'));
    }

    public function test_splitting_an_expense_across_categories(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $groceries = $this->categoryId($space, 'Groceries');
        $shopping = $this->categoryId($space, 'Shopping');

        $this->postJson("/api/money/spaces/{$space}/expenses", [
            'description' => 'Walmart', 'amount' => 10000,
            'splits' => [['category_id' => $groceries, 'amount' => 7000], ['category_id' => $shopping, 'amount' => 2000]],
        ])->assertJsonValidationErrors('splits');

        $this->postJson("/api/money/spaces/{$space}/expenses", [
            'description' => 'Walmart', 'amount' => 10000,
            'splits' => [['category_id' => $groceries, 'amount' => 7000], ['category_id' => $shopping, 'amount' => 3000]],
        ])->assertCreated()->assertJsonPath('data.splits.*.amount', [7000, 3000]);
    }

    public function test_categories_and_accounts_from_another_space_are_rejected(): void
    {
        $theirs = $this->openMoney(Profile::factory()->create());
        $theirCategory = $this->categoryId($theirs, 'Leisure');
        $mine = $this->openMoney(Profile::factory()->create());

        $this->postJson("/api/money/spaces/{$mine}/expenses", ['amount' => 100, 'splits' => [['category_id' => $theirCategory]]])
            ->assertJsonValidationErrors('splits.0.category_id');
    }

    public function test_us_dollar_expenses_are_converted_at_the_days_rate(): void
    {
        MoneyExchangeRate::create(['currency' => 'USD', 'rate_on' => '2026-11-27', 'rate_to_cad' => 1.4]);
        $space = $this->openMoney(Profile::factory()->create());

        $this->postJson("/api/money/spaces/{$space}/expenses", ['description' => 'Steam', 'amount' => 1000, 'currency' => 'USD'])
            ->assertJsonPath('data.home_amount', 1400);
    }

    public function test_fetching_rates_from_the_bank_of_canada(): void
    {
        Http::fake(['bankofcanada.ca/*' => Http::response(['observations' => [
            ['d' => '2026-11-26', 'FXUSDCAD' => ['v' => '1.3900']],
            ['d' => '2026-11-27', 'FXUSDCAD' => ['v' => '1.4000']],
        ]])]);
        $space = $this->openMoney(Profile::factory()->create());
        $expense = MoneyExpense::forceCreate(['amount' => 500, 'currency' => 'USD', 'spent_on' => '2026-11-26', 'space_id' => $space]);

        $this->artisan('money:fetch-rates')->expectsOutput('Saved 2 exchange rates.')->assertSuccessful();

        $this->assertSame(695, $expense->refresh()->home_amount);
    }

    public function test_receipt_photos(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $expense = $this->postJson("/api/money/spaces/{$space}/expenses", [])->json('data.id');

        $this->post("/api/money/spaces/{$space}/expenses/{$expense}/receipt", [
            'image' => UploadedFile::fake()->image('receipt.jpg', 3000, 1500),
        ], ['Accept' => 'application/json'])->assertNoContent();

        $response = $this->get("/api/money/spaces/{$space}/expenses/{$expense}/receipt")->assertOk()->assertHeader('Content-Type', 'image/webp');
        [$width] = getimagesizefromstring($response->getContent());
        $this->assertSame(2000, $width);
        $this->getJson("/api/money/spaces/{$space}/expenses/{$expense}")->assertJsonPath('data.has_receipt', true);
    }

    public function test_the_budget_sets_money_aside_for_monthly_bills_in_a_two_week_budget(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $housing = $this->categoryId($space, 'Housing');
        $groceries = $this->categoryId($space, 'Groceries');

        $this->putJson("/api/money/spaces/{$space}/budget", [
            'period' => 'biweekly',
            'anchor_on' => '2026-11-20',
            'allocations' => [['category_id' => $groceries, 'amount' => 30000]],
        ])->assertOk();
        $this->postJson("/api/money/spaces/{$space}/recurring", [
            'direction' => 'income', 'name' => 'Pay', 'amount' => 200000, 'currency' => 'CAD',
            'schedule' => ['frequency' => 'biweekly', 'first_on' => '2026-11-20'],
        ])->assertCreated()->assertJsonPath('data.next_on', '2026-12-04');
        $this->postJson("/api/money/spaces/{$space}/recurring", [
            'direction' => 'expense', 'name' => 'Rent', 'amount' => 150000, 'currency' => 'CAD', 'category_id' => $housing,
            'schedule' => ['frequency' => 'monthly', 'first_on' => '2026-12-01'],
        ])->assertCreated();
        $this->postJson("/api/money/spaces/{$space}/expenses", [
            'description' => 'Sobeys', 'amount' => 4550, 'spent_on' => '2026-11-27', 'splits' => [['category_id' => $groceries]],
        ]);

        $now = $this->getJson("/api/money/spaces/{$space}/summary")->assertOk();
        $now->assertJsonPath('data.period.start', '2026-11-20')
            ->assertJsonPath('data.period.end', '2026-12-03')
            ->assertJsonPath('data.period.days_left', 6)
            ->assertJsonPath('data.income.planned', 200000)
            ->assertJsonPath('data.income.received', 200000)
            ->assertJsonPath('data.totals.budgeted', 99231)
            ->assertJsonPath('data.totals.unallocated', 100769)
            ->assertJsonPath('data.coming_up.0.name', 'Rent')
            ->assertJsonPath('data.coming_up.0.due_on', '2026-12-01');
        $rows = collect($now->json('data.categories'))->keyBy('name');
        // Nothing carries over: the rent period is over by the difference.
        $this->assertSame([69231, 0, 150000, -80769], [$rows['Housing']['set_aside'], $rows['Housing']['spent'], $rows['Housing']['upcoming'], $rows['Housing']['remaining']]);
        $this->assertArrayNotHasKey('carried', $rows['Housing']);
        $this->assertSame([30000, 4550, 25450], [$rows['Groceries']['budget'], $rows['Groceries']['spent'], $rows['Groceries']['remaining']]);

        // Next period: no rent due, the set-aside keeps refilling, groceries roll over.
        $next = collect($this->getJson("/api/money/spaces/{$space}/summary?date=2026-12-10")->json('data.categories'))->keyBy('name');

        // Every 4 weeks is 13 times a year: the same rent sets aside more per period than monthly.
        $this->putJson("/api/money/spaces/{$space}/budget", ['period' => 'fourweekly'])->assertOk();
        $fourWeekly = collect($this->getJson("/api/money/spaces/{$space}/summary")->json('data.categories'))->keyBy('name');
        $this->assertSame(138462, $fourWeekly['Housing']['set_aside']);
        $this->putJson("/api/money/spaces/{$space}/budget", ['period' => 'biweekly'])->assertOk();
        // The next period starts fresh.
        $this->assertSame([69231, 0, 69231], [$next['Housing']['budget'], $next['Housing']['upcoming'], $next['Housing']['remaining']]);
        $this->assertSame(30000, $next['Groceries']['remaining']);

        // Once the period is over, it shows how far under or over budget it ended.
        $this->travelTo('2026-12-10 12:00:00');
        $later = $this->getJson("/api/money/spaces/{$space}/summary")->assertJsonPath('data.period.is_past', false);
        $later->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.history.0', ['start' => '2026-11-20', 'end' => '2026-12-03', 'budgeted' => 99231, 'spent' => 154550, 'difference' => -55319]);
        $this->getJson("/api/money/spaces/{$space}/summary?date=2026-11-25")
            ->assertJsonPath('data.period.is_past', true)
            ->assertJsonPath('data.totals.remaining', -55319);
    }

    public function test_entering_the_real_amount_of_an_estimated_bill_and_skipping_a_date(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $item = $this->postJson("/api/money/spaces/{$space}/recurring", [
            'direction' => 'expense', 'name' => 'Hydro', 'amount' => 9000, 'currency' => 'CAD', 'is_estimate' => true,
            'schedule' => ['frequency' => 'monthly', 'first_on' => '2026-12-05'],
        ])->json('data.id');

        $this->putJson("/api/money/spaces/{$space}/recurring/{$item}/dates/2026-12-05", ['amount' => 11234])
            ->assertJsonPath('data.changes.0.amount', 11234);
        $this->getJson("/api/money/spaces/{$space}/summary")
            ->assertJsonPath('data.coming_up.0.amount', 11234)
            ->assertJsonPath('data.coming_up.0.is_estimate', false)
            ->assertJsonPath('data.coming_up.1.is_estimate', true);

        $this->putJson("/api/money/spaces/{$space}/recurring/{$item}/dates/2027-01-05", ['skipped' => true])->assertOk();
        $this->getJson("/api/money/spaces/{$space}/summary")->assertJsonCount(1, 'data.coming_up');

        $this->putJson("/api/money/spaces/{$space}/recurring/{$item}/dates/2027-01-06", ['skipped' => true])->assertUnprocessable();
    }

    public function test_bills_keep_a_hand_picked_order_and_a_sort_choice(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $bill = fn (string $name) => $this->postJson("/api/money/spaces/{$space}/recurring", [
            'direction' => 'expense', 'name' => $name, 'amount' => 100, 'currency' => 'CAD',
            'schedule' => ['frequency' => 'monthly', 'first_on' => '2026-12-01'],
        ])->json('data.id');
        [$rent, $phone, $gym] = [$bill('Rent'), $bill('Phone'), $bill('Gym')];

        $this->getJson("/api/money/spaces/{$space}/recurring")->assertJsonPath('data.*.id', [$rent, $phone, $gym]);
        $this->putJson("/api/money/spaces/{$space}/recurring/order", ['ids' => [$gym, $rent, $phone]])->assertNoContent();
        $this->getJson("/api/money/spaces/{$space}/recurring")->assertJsonPath('data.*.id', [$gym, $rent, $phone]);

        $this->getJson("/api/money/spaces/{$space}/settings")->assertJsonPath('data.bills_sort', 'custom');
        $this->putJson("/api/money/spaces/{$space}/settings", ['bills_sort' => 'date'])
            ->assertJsonPath('data.bills_sort', 'date')
            ->assertJsonCount(7, 'data.cards');
        $this->putJson("/api/money/spaces/{$space}/settings", ['bills_sort' => 'price'])->assertJsonValidationErrors('bills_sort');
    }

    public function test_accounts_and_categories_keep_a_hand_picked_order(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $add = fn (string $name) => $this->postJson("/api/money/spaces/{$space}/accounts", ['name' => $name])->assertCreated()->json('data.id');
        [$visa, $cash, $chequing] = [$add('Visa'), $add('Cash'), $add('Chequing')];

        // New accounts go to the bottom, in the order added.
        $this->getJson("/api/money/spaces/{$space}/accounts")->assertJsonPath('data.*.id', [$visa, $cash, $chequing]);
        $this->putJson("/api/money/spaces/{$space}/accounts/order", ['ids' => [$chequing, $visa, $cash]])->assertNoContent();
        $this->getJson("/api/money/spaces/{$space}/accounts")->assertJsonPath('data.*.id', [$chequing, $visa, $cash]);

        $categories = $this->getJson("/api/money/spaces/{$space}/categories")->json('data.*.id');
        $reversed = array_reverse($categories);
        $this->putJson("/api/money/spaces/{$space}/categories/order", ['ids' => $reversed])->assertNoContent();
        $this->getJson("/api/money/spaces/{$space}/categories")->assertJsonPath('data.*.id', $reversed);
    }

    public function test_only_archived_categories_and_accounts_that_nothing_uses_can_be_deleted(): void
    {
        $space = $this->openMoney(Profile::factory()->create());
        $groceries = $this->categoryId($space, 'Groceries');
        $transport = $this->categoryId($space, 'Transport');
        $cash = $this->postJson("/api/money/spaces/{$space}/accounts", ['name' => 'Cash'])->assertJsonPath('data.in_use', false)->json('data.id');
        $this->postJson("/api/money/spaces/{$space}/expenses", [
            'description' => 'Sobeys', 'amount' => 500, 'account_id' => $cash, 'splits' => [['category_id' => $groceries]],
        ])->assertCreated();

        // Not archived yet.
        $this->deleteJson("/api/money/spaces/{$space}/categories/{$transport}")->assertUnprocessable();

        // Archived but used by an expense: archive only.
        $this->patchJson("/api/money/spaces/{$space}/categories/{$groceries}", ['archived' => true])->assertJsonPath('data.in_use', true);
        $this->deleteJson("/api/money/spaces/{$space}/categories/{$groceries}")->assertUnprocessable();
        $this->patchJson("/api/money/spaces/{$space}/accounts/{$cash}", ['archived' => true]);
        $this->deleteJson("/api/money/spaces/{$space}/accounts/{$cash}")->assertUnprocessable();

        // Archived and unused: gone.
        $this->patchJson("/api/money/spaces/{$space}/categories/{$transport}", ['archived' => true])->assertJsonPath('data.in_use', false);
        $this->deleteJson("/api/money/spaces/{$space}/categories/{$transport}")->assertNoContent();
        $this->assertNotContains($transport, $this->getJson("/api/money/spaces/{$space}/categories")->json('data.*.id'));

        $unused = $this->postJson("/api/money/spaces/{$space}/accounts", ['name' => 'Old card'])->json('data.id');
        $this->patchJson("/api/money/spaces/{$space}/accounts/{$unused}", ['archived' => true]);
        $this->deleteJson("/api/money/spaces/{$space}/accounts/{$unused}")->assertNoContent();
    }

    public function test_insight_card_settings_are_per_member(): void
    {
        $space = $this->openMoney(Profile::factory()->create());

        $this->getJson("/api/money/spaces/{$space}/settings")->assertJsonPath('data.cards.0', ['id' => 'next', 'visible' => true]);
        $this->putJson("/api/money/spaces/{$space}/settings", ['cards' => [['id' => 'recent', 'visible' => true], ['id' => 'next', 'visible' => false]]])
            ->assertJsonPath('data.cards.0.id', 'recent')
            ->assertJsonPath('data.cards.1', ['id' => 'next', 'visible' => false])
            ->assertJsonCount(7, 'data.cards');
    }
}

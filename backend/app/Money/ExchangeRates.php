<?php

namespace App\Money;

use App\Models\MoneyExchangeRate;
use App\Models\MoneyExpense;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * CAD/USD conversion with the Bank of Canada's daily rates (Valet API).
 * A day without a rate (weekends, holidays, today before noon) uses the
 * most recent earlier one.
 */
class ExchangeRates
{
    public const CURRENCIES = ['CAD', 'USD'];

    private const SERIES = ['USD' => 'FXUSDCAD'];

    private const VALET_URL = 'https://www.bankofcanada.ca/valet/observations/%s/json';

    /**
     * $cents of $from in $to on $date, or null when no rate is known.
     */
    public function convert(int $cents, string $from, string $to, CarbonInterface $date): ?int
    {
        if ($from === $to) {
            return $cents;
        }

        $fromRate = $this->rateToCad($from, $date);
        $toRate = $this->rateToCad($to, $date);
        if ($fromRate === null || $toRate === null) {
            return null;
        }

        return (int) round($cents * $fromRate / $toRate);
    }

    /**
     * One unit of $currency in Canadian dollars on $date.
     */
    public function rateToCad(string $currency, CarbonInterface $date): ?float
    {
        if ($currency === 'CAD') {
            return 1.0;
        }

        $rate = $this->latestOnOrBefore($currency, $date);
        if ($rate === null) {
            // Nothing stored yet (a fresh install): try once, then give up quietly.
            $this->fetchIfNotTriedRecently();
            $rate = $this->latestOnOrBefore($currency, $date);
        }

        return $rate;
    }

    /**
     * Download recent rates (the last $days days) and fill in any expense
     * still waiting for a home-currency amount. Returns how many rates were saved.
     */
    public function fetch(int $days = 14): int
    {
        $saved = 0;
        foreach (self::SERIES as $currency => $series) {
            $observations = Http::timeout(10)
                ->get(sprintf(self::VALET_URL, $series), [
                    'start_date' => now()->subDays($days)->toDateString(),
                ])
                ->throw()
                ->json('observations', []);

            foreach ($observations as $observation) {
                $value = $observation[$series]['v'] ?? null;
                if (! isset($observation['d']) || ! is_numeric($value)) {
                    continue;
                }
                MoneyExchangeRate::updateOrCreate(
                    ['currency' => $currency, 'rate_on' => $observation['d']],
                    ['rate_to_cad' => (float) $value],
                );
                $saved++;
            }
        }

        $this->fillMissingHomeAmounts();

        return $saved;
    }

    /**
     * Expenses saved while no rate was known.
     */
    public function fillMissingHomeAmounts(): void
    {
        MoneyExpense::query()
            ->whereNull('home_amount')
            ->whereNotNull('amount')
            ->with('space')
            ->each(function (MoneyExpense $expense) {
                $home = $this->convert($expense->amount, $expense->currency, $expense->space->home_currency, $expense->spent_on);
                if ($home !== null) {
                    $expense->forceFill(['home_amount' => $home])->saveQuietly();
                }
            });
    }

    private function latestOnOrBefore(string $currency, CarbonInterface $date): ?float
    {
        $rate = MoneyExchangeRate::query()
            ->where('currency', $currency)
            ->where('rate_on', '<=', CarbonImmutable::instance($date)->toDateString())
            ->orderByDesc('rate_on')
            ->value('rate_to_cad');

        // A date before the first stored rate: the oldest one is the best guess.
        $rate ??= MoneyExchangeRate::query()
            ->where('currency', $currency)
            ->orderBy('rate_on')
            ->value('rate_to_cad');

        return $rate === null ? null : (float) $rate;
    }

    private function fetchIfNotTriedRecently(): void
    {
        if (! Cache::add('money:fx-fetch-attempt', true, now()->addMinutes(10))) {
            return;
        }

        try {
            $this->fetch();
        } catch (Throwable $e) {
            Log::warning('Could not fetch exchange rates', ['error' => $e->getMessage()]);
        }
    }
}

<?php

namespace Webkul\Core\Helpers\Exchange;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AllRatesTodayExchange extends ExchangeRate
{
    /**
     * Frankfurter-compatible endpoint serving the European Central Bank reference rates, no API key needed.
     */
    protected string $apiEndPoint = 'https://allratestoday.com/api/compat/frankfurter';

    /**
     * Fetch rates and update the `currency_exchange_rates` table.
     */
    public function updateRates(): void
    {
        $baseCurrency = config('app.currency');

        $currencies = $this->currencyRepository->all()
            ->reject(fn ($currency) => $currency->code === $baseCurrency);

        if ($currencies->isEmpty()) {
            return;
        }

        $response = Http::timeout(15)->get("{$this->apiEndPoint}/latest", [
            'from' => $baseCurrency,
            'to' => $currencies->pluck('code')->implode(','),
        ]);

        $result = $response->json();

        if (
            $response->failed()
            || ! is_array($result['rates'] ?? null)
        ) {
            throw new RuntimeException($result['message'] ?? 'Unknown error');
        }

        foreach ($currencies as $currency) {
            if (! isset($result['rates'][$currency->code])) {
                continue;
            }

            $this->updateOrCreateRate($currency, $result['rates'][$currency->code]);
        }
    }
}

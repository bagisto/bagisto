import { expect } from "../setup";
import type { Page } from "@playwright/test";
import {
    csrfHeaders,
    isOfferedOnDefaultChannel,
    listGridRecords,
    setOfferedOnDefaultChannel,
} from "./admin-requests";

const EXCHANGE_RATES_PATH = "admin/settings/exchange-rates";

export interface OfferedCurrency {
    currencyId: string;
    wasOffered: boolean;
    rateId: string | null;
    previousRate: string | null;
}

interface ExistingRate {
    id: string;
    rate: string;
}

async function findCurrencyId(adminPage: Page, code: string): Promise<string> {
    const records = await listGridRecords<{ id: number; code: string }>(
        adminPage,
        "admin/settings/currencies",
        { "filters[code][]": code },
    );

    const record = records.find((currency) => currency.code === code);

    expect(record, `No ${code} currency in the store`).toBeTruthy();

    return String(record!.id);
}

async function findExchangeRate(
    adminPage: Page,
    currencyId: string,
): Promise<ExistingRate | null> {
    const records = await listGridRecords<{ currency_exchange_id: number }>(
        adminPage,
        EXCHANGE_RATES_PATH,
    );

    if (!records.length) {
        return null;
    }

    const response = await adminPage.request.get(
        `${EXCHANGE_RATES_PATH}/edit/${records[0].currency_exchange_id}`,
        { headers: { Accept: "application/json" } },
    );

    const currencies = (await response.json()).data.currencies as {
        id: number;
        exchange_rate: { id: number; rate: string } | null;
    }[];

    const rate = currencies.find(
        (currency) => String(currency.id) === currencyId,
    )?.exchange_rate;

    return rate ? { id: String(rate.id), rate: String(rate.rate) } : null;
}

async function saveExchangeRate(
    adminPage: Page,
    currencyId: string,
    rate: string,
    existingId: string | null,
): Promise<void> {
    const headers = {
        Accept: "application/json",
        ...(await csrfHeaders(adminPage)),
    };

    const response = existingId
        ? await adminPage.request.put(`${EXCHANGE_RATES_PATH}/edit`, {
              headers,
              form: { id: existingId, target_currency: currencyId, rate },
          })
        : await adminPage.request.post(`${EXCHANGE_RATES_PATH}/create`, {
              headers,
              form: { target_currency: currencyId, rate },
          });

    expect(
        response.ok(),
        `Saving the exchange rate answered ${response.status()}`,
    ).toBeTruthy();
}

export async function offerCurrencyAtRate(
    adminPage: Page,
    code: string,
    rate: string,
): Promise<OfferedCurrency> {
    const currencyId = await findCurrencyId(adminPage, code);
    const existing = await findExchangeRate(adminPage, currencyId);

    await saveExchangeRate(adminPage, currencyId, rate, existing?.id ?? null);

    const offered: OfferedCurrency = {
        currencyId,
        wasOffered: await isOfferedOnDefaultChannel(
            adminPage,
            `currencies_${currencyId}`,
        ),
        rateId:
            existing?.id ?? (await findExchangeRate(adminPage, currencyId))!.id,
        previousRate: existing?.rate ?? null,
    };

    await setOfferedOnDefaultChannel(
        adminPage,
        `currencies_${currencyId}`,
        true,
    );

    return offered;
}

export async function restoreOfferedCurrency(
    adminPage: Page,
    currency: OfferedCurrency,
): Promise<void> {
    try {
        await setOfferedOnDefaultChannel(
            adminPage,
            `currencies_${currency.currencyId}`,
            currency.wasOffered,
        );
    } finally {
        if (currency.previousRate !== null) {
            await saveExchangeRate(
                adminPage,
                currency.currencyId,
                currency.previousRate,
                currency.rateId,
            );
        } else if (currency.rateId) {
            const response = await adminPage.request.delete(
                `${EXCHANGE_RATES_PATH}/edit/${currency.rateId}`,
                {
                    headers: {
                        Accept: "application/json",
                        ...(await csrfHeaders(adminPage)),
                    },
                },
            );

            expect(
                response.ok(),
                `Deleting the exchange rate answered ${response.status()}`,
            ).toBeTruthy();
        }
    }
}

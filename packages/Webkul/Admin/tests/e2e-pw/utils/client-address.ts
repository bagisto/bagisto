import { randomInt } from "crypto";
import type { Page } from "@playwright/test";

export async function actFromOwnClientAddress(page: Page): Promise<void> {
    await page.setExtraHTTPHeaders({
        "X-Forwarded-For": `198.18.${randomInt(0, 256)}.${randomInt(1, 255)}`,
    });
}

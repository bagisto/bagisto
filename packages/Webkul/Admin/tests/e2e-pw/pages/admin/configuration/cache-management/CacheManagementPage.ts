import { expect, type Locator, type Page } from "@playwright/test";
import { escapeRegExp } from "@shared/regex";
import { BasePage } from "../../../BasePage";

export class CacheManagementPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get consoleEmptyNotice(): Locator {
        return this.page.getByText("Run a cache action to see output here...", {
            exact: true,
        });
    }

    private actionButton(label: string): Locator {
        return this.page.getByRole("button", { name: label, exact: true });
    }

    private consoleLine(text: string): Locator {
        return this.page.locator("span", {
            hasText: new RegExp(`^\\s*${escapeRegExp(text)}\\s*$`),
        });
    }

    async open(): Promise<void> {
        await this.visit("admin/configuration/cache_management/general");
        await this.waitForVueMount();

        await expect(this.consoleEmptyNotice).toBeVisible();
    }

    async run(label: string): Promise<void> {
        await this.actionButton(label).click();
    }

    async expectConsoleReports(
        command: string,
        message: string,
    ): Promise<void> {
        await expect(this.consoleLine(`php artisan ${command}`)).toBeVisible();
        await expect(this.consoleLine(`✓ ${message}`)).toBeVisible();
        await expect(this.consoleEmptyNotice).toHaveCount(0);
    }
}

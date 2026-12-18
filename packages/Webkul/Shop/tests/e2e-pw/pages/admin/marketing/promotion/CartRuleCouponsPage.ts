import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../../BasePage";
import { escapeRegExp } from "@shared/regex";

export class CartRuleCouponsPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page.locator('input[name="search"]:visible');
    }

    private get gridRows() {
        return this.page.locator(
            "div.row:not(.datagrid-head):not(:has(.shimmer))",
        );
    }

    private get generateNowButton() {
        return this.page.getByRole("button", {
            name: "Generate now",
            exact: true,
        });
    }

    private get couponQuantityInput() {
        return this.page.locator('input[name="coupon_qty"]');
    }

    private get codePrefixInput() {
        return this.page.locator('input[name="code_prefix"]');
    }

    private get generateButton() {
        return this.page.getByRole("button", { name: "Generate", exact: true });
    }

    private ruleRow(name: string) {
        return this.gridRows.filter({
            has: this.page.locator("p", {
                hasText: new RegExp(`^\\s*${escapeRegExp(name)}\\s*$`),
            }),
        });
    }

    private generatedCodes(prefix: string) {
        return this.page.locator("p", {
            hasText: new RegExp(`^\\s*${escapeRegExp(prefix)}[A-Z0-9]+\\s*$`),
        });
    }

    private async openRule(name: string): Promise<void> {
        await this.visit("admin/marketing/promotions/cart-rules");

        await this.searchInput.fill(name);

        await Promise.all([
            this.page.waitForResponse((response) =>
                decodeURIComponent(response.url())
                    .replace(/\+/g, " ")
                    .includes(name),
            ),
            this.searchInput.press("Enter"),
        ]);

        await this.ruleRow(name).locator("span.icon-edit").click();

        await expect(this.page).toHaveURL(/\/cart-rules\/edit\/\d+$/);

        await this.waitForVueMount();
    }

    async generateCoupons(
        ruleName: string,
        quantity: number,
        prefix: string,
    ): Promise<string[]> {
        await this.openRule(ruleName);

        await this.generateNowButton.click();
        await this.couponQuantityInput.fill(quantity.toString());
        await this.codePrefixInput.fill(prefix);
        await this.generateButton.click();

        await expect(
            this.page.getByText("Cart rule coupons Successfully Created"),
        ).toBeVisible();

        await expect(this.generatedCodes(prefix)).toHaveCount(quantity);

        return (await this.generatedCodes(prefix).allTextContents()).map(
            (code) => code.trim(),
        );
    }
}

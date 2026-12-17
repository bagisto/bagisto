import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";
import { escapeRegExp } from "@shared/regex";

export class NewsletterSubscribersAdminPage extends BasePage {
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

    private get subscribedSelect() {
        return this.page.locator('select[name="is_subscribed"]');
    }

    private get saveSubscriberButton() {
        return this.page.getByRole("button", {
            name: "Save Subscriber",
            exact: true,
        });
    }

    private emailCell(email: string) {
        return this.page.locator("p", {
            hasText: new RegExp(`^\\s*${escapeRegExp(email)}\\s*$`),
        });
    }

    private subscriberRow(email: string) {
        return this.gridRows.filter({ has: this.emailCell(email) });
    }

    private statusCell(email: string) {
        return this.subscriberRow(email)
            .locator(this.emailCell(email))
            .locator("xpath=preceding-sibling::p[1]");
    }

    private async findSubscriber(email: string): Promise<void> {
        await this.visit("admin/marketing/communications/subscribers");

        await this.searchInput.fill(email);

        await Promise.all([
            this.page.waitForResponse((response) =>
                decodeURIComponent(response.url()).includes(email),
            ),
            this.searchInput.press("Enter"),
        ]);

        await expect(this.subscriberRow(email)).toHaveCount(1);
    }

    async unsubscribe(email: string): Promise<void> {
        await this.findSubscriber(email);

        await this.subscriberRow(email).locator("span.icon-edit").click();
        await this.subscribedSelect.selectOption({ label: "False" });
        await this.saveSubscriberButton.click();

        await expect(
            this.page.getByText("Newsletter Subscription Updated Successfully"),
        ).toBeVisible();
    }

    async expectSubscribed(email: string, subscribed: boolean): Promise<void> {
        await this.findSubscriber(email);

        await expect(this.statusCell(email)).toHaveText(
            subscribed ? "True" : "False",
        );
    }
}

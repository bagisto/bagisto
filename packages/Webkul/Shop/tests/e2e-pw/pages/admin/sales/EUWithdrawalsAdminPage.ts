import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export class EUWithdrawalsAdminPage extends BasePage {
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

    private get heading() {
        return this.page
            .locator("p")
            .filter({ hasText: /^\s*Withdrawal\s*#\d+\s*$/ });
    }

    private get statusBadge() {
        return this.heading.locator("xpath=following-sibling::span[1]");
    }

    private get refundNoteInput() {
        return this.page.locator(
            'input[name="refund_note"], textarea[name="refund_note"]',
        );
    }

    private get declineReasonInput() {
        return this.page.locator(
            'input[name="declined_reason"], textarea[name="declined_reason"]',
        );
    }

    private get markRefundedButton() {
        return this.page.getByRole("button", {
            name: "Mark as Refunded",
            exact: true,
        });
    }

    private get declineButton() {
        return this.page.getByRole("button", {
            name: "Decline Withdrawal",
            exact: true,
        });
    }

    private get sendFinalConfirmationButton() {
        return this.page.getByRole("button", {
            name: "Send Final Confirmation Email",
            exact: true,
        });
    }

    private get agreeButton() {
        return this.page.getByRole("button", { name: "Agree", exact: true });
    }

    private withdrawalRow(orderIncrementId: string) {
        return this.gridRows.filter({
            has: this.page.locator("p", {
                hasText: new RegExp(`^\\s*#?${orderIncrementId}\\s*$`),
            }),
        });
    }

    private viewAction(orderIncrementId: string) {
        return this.withdrawalRow(orderIncrementId).locator("span.icon-view");
    }

    async open(orderIncrementId: string): Promise<void> {
        await this.visit("admin/sales/eu-withdrawals");

        await this.searchInput.fill(orderIncrementId);

        await Promise.all([
            this.page.waitForResponse((response) =>
                decodeURIComponent(response.url()).includes(orderIncrementId),
            ),
            this.searchInput.press("Enter"),
        ]);

        await expect(this.withdrawalRow(orderIncrementId)).toHaveCount(1);

        await this.viewAction(orderIncrementId).click();

        await expect(this.heading).toBeVisible();
    }

    async markRefunded(orderIncrementId: string, note: string): Promise<void> {
        await this.open(orderIncrementId);

        await this.refundNoteInput.fill(note);
        await this.markRefundedButton.click();
        await this.agreeButton.click();

        await expect(
            this.page.getByText("Withdrawal has been marked as refunded."),
        ).toBeVisible();
    }

    async decline(orderIncrementId: string, reason: string): Promise<void> {
        await this.open(orderIncrementId);

        await this.declineReasonInput.fill(reason);
        await this.declineButton.click();
        await this.agreeButton.click();

        await expect(
            this.page.getByText("Withdrawal has been declined."),
        ).toBeVisible();
    }

    async sendFinalConfirmation(orderIncrementId: string): Promise<void> {
        await this.open(orderIncrementId);

        await this.sendFinalConfirmationButton.click();
        await this.agreeButton.click();

        await expect(
            this.page.getByText("Confirmation email has been resent."),
        ).toBeVisible();
    }

    async expectFinalConfirmationSent(sent: boolean): Promise<void> {
        await expect(
            this.page.getByText(
                sent
                    ? "Outcome email delivered to the customer."
                    : "Final confirmation email has not been sent yet.",
                { exact: true },
            ),
        ).toBeVisible();
    }

    async expectStatus(status: string): Promise<void> {
        await expect(this.statusBadge).toHaveText(status);
    }
}

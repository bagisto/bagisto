import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class EUWithdrawalPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get withdrawLink() {
        return this.page
            .getByRole("link", { name: "Withdraw from Contract", exact: true })
            .filter({ visible: true });
    }

    private get viewWithdrawalLink() {
        return this.page
            .getByRole("link", { name: "View your withdrawal", exact: true })
            .filter({ visible: true });
    }

    private get reasonInput() {
        return this.page.locator('textarea[name="reason_text"]');
    }

    private get submitButton() {
        return this.page.getByRole("button", {
            name: "Submit withdrawal",
            exact: true,
        });
    }

    private get lookupOrderInput() {
        return this.page.getByLabel("Order number");
    }

    private get lookupEmailInput() {
        return this.page.getByLabel("Email address");
    }

    private get lookupSubmitButton() {
        return this.page.getByRole("button", {
            name: "Send me the withdrawal link",
            exact: true,
        });
    }

    private get lookupSentNotice() {
        return this.page.getByText(
            "If a matching order exists, we have just emailed a withdrawal link",
        );
    }

    private text(content: string) {
        return this.page
            .getByText(content, { exact: true })
            .filter({ visible: true });
    }

    private receiptHeading(heading: string) {
        return this.page
            .getByText(heading, { exact: true })
            .filter({ visible: true });
    }

    private async openOrder(orderId: string): Promise<void> {
        await this.visit(`customer/account/orders/view/${orderId}`);

        await expect(this.page).toHaveURL(
            new RegExp(`orders/view/${orderId}$`),
        );
    }

    async withdrawFromOrder(orderId: string, reason: string): Promise<void> {
        await this.openOrder(orderId);
        await this.withdrawLink.click();

        await expect(this.submitButton).toBeVisible();

        await this.reasonInput.fill(reason);
        await this.submitButton.click();

        await expect(this.page).toHaveURL(
            /customer\/account\/withdrawals\/[0-9a-f-]+$/,
        );
    }

    async openWithdrawalOfOrder(orderId: string): Promise<void> {
        await this.openOrder(orderId);
        await this.viewWithdrawalLink.click();

        await expect(this.viewWithdrawalLink).toHaveCount(0);
    }

    async lookUpGuestOrder(orderNumber: string, email: string): Promise<void> {
        await this.visit("withdraw");
        await this.waitForBackgroundRequestsToSettle();

        await this.lookupOrderInput.fill(orderNumber);
        await this.lookupEmailInput.fill(email);
        await this.lookupSubmitButton.click();
    }

    async expectReceiptHeading(heading: string): Promise<void> {
        await expect(this.receiptHeading(heading)).toBeVisible();
    }

    async expectDeclinedReason(reason: string): Promise<void> {
        await expect(this.text(reason)).toBeVisible();
    }

    async expectWithdrawalRecordedOn(orderId: string): Promise<void> {
        await this.openOrder(orderId);

        await expect(this.viewWithdrawalLink).toBeVisible();
        await expect(this.withdrawLink).toHaveCount(0);
    }

    async expectWithdrawalNotOffered(orderId: string): Promise<void> {
        await this.openOrder(orderId);

        await expect(this.withdrawLink).toHaveCount(0);

        const response = await this.page.goto(
            `customer/account/orders/${orderId}/withdraw`,
        );

        expect(response?.status()).toBe(404);
    }

    async expectLookupSent(): Promise<void> {
        await expect(this.lookupSentNotice).toBeVisible();
    }

    async expectLookupRefused(): Promise<void> {
        const response = await this.page.goto("withdraw");

        expect(response?.status()).toBe(404);
    }
}

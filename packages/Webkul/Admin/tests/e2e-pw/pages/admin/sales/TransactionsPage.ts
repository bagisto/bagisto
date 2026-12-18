import { expect, type Locator, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export interface TransactionData {
    invoiceId: string;
    paymentMethod: string;
    amount: string;
}

export class TransactionsPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get createTransactionButton(): Locator {
        return this.page.getByRole("button", {
            name: "Create Transaction",
            exact: true,
        });
    }

    private get invoiceIdInput(): Locator {
        return this.page.locator('input[name="invoice_id"]');
    }

    private get paymentMethodSelect(): Locator {
        return this.page.locator('select[name="payment_method"]');
    }

    private get amountInput(): Locator {
        return this.page.locator('input[name="amount"]');
    }

    private get saveTransactionButton(): Locator {
        return this.page.getByRole("button", {
            name: "Save Transaction",
            exact: true,
        });
    }

    private get gridRows(): Locator {
        return this.page.locator(
            "div.row:not(.datagrid-head):not(:has(.shimmer))",
        );
    }

    private get detailsDrawer(): Locator {
        return this.page
            .getByText("Transaction Details", { exact: true })
            .locator("xpath=ancestor::div[contains(@class, 'fixed')][1]");
    }

    private orderTransactions(orderId: string): Locator {
        return this.gridRows.filter({
            has: this.page.locator(`a[href$="/sales/orders/view/${orderId}"]`),
        });
    }

    private async open(): Promise<void> {
        await this.visit("admin/sales/transactions");
        await this.waitForVueMount();
    }

    private async submitTransaction(
        transaction: TransactionData,
    ): Promise<void> {
        await this.open();

        await this.createTransactionButton.click();
        await this.invoiceIdInput.fill(transaction.invoiceId);
        await this.paymentMethodSelect.selectOption({
            label: transaction.paymentMethod,
        });
        await this.amountInput.fill(transaction.amount);
        await this.saveTransactionButton.click();
    }

    async recordTransaction(transaction: TransactionData): Promise<void> {
        await this.submitTransaction(transaction);

        await expect(
            this.page.getByText("Transaction saved successfully."),
        ).toBeVisible();
    }

    async attemptTransaction(transaction: TransactionData): Promise<void> {
        await this.submitTransaction(transaction);
    }

    async openTransactionDetails(
        orderId: string,
        amount: string,
    ): Promise<void> {
        await this.open();

        await this.orderTransactions(orderId)
            .filter({ hasText: amount })
            .locator("span.icon-sort-right")
            .click();

        await expect(this.detailsDrawer).toBeVisible();
    }

    async expectTransactionRefused(message: string): Promise<void> {
        await expect(
            this.page.getByText(message, { exact: true }),
        ).toBeVisible();
    }

    async expectOrderTransactions(
        orderId: string,
        amounts: string[],
    ): Promise<void> {
        await this.open();

        await expect(this.orderTransactions(orderId)).toHaveCount(
            amounts.length,
        );

        for (const amount of amounts) {
            await expect(
                this.orderTransactions(orderId).filter({ hasText: amount }),
            ).toHaveCount(1);
        }
    }

    async expectDetails(paymentMethod: string, amount: string): Promise<void> {
        await expect(
            this.detailsDrawer.getByText(paymentMethod, { exact: true }),
        ).toBeVisible();
        await expect(this.detailsDrawer.getByText(amount)).toBeVisible();
    }
}

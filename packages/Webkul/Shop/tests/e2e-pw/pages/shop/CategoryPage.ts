import { expect, Page } from "@playwright/test";
import { escapeRegExp } from "@shared/regex";
import { BasePage } from "../BasePage";

export class CategoryPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get gridViewToggle() {
        return this.page.getByRole("button", { name: "Grid", exact: true });
    }

    private get listViewToggle() {
        return this.page.getByRole("button", { name: "List", exact: true });
    }

    private get gridViewSelected() {
        return this.gridViewToggle.and(
            this.page.locator(".icon-grid-view-fill"),
        );
    }

    private get listViewSelected() {
        return this.listViewToggle.and(this.page.locator(".icon-listing-fill"));
    }

    private exactText(tag: string, text: string) {
        return this.page
            .locator(tag, {
                hasText: new RegExp(`^\\s*${escapeRegExp(text)}\\s*$`),
            })
            .filter({ visible: true });
    }

    private filterHeading(attribute: string) {
        return this.exactText("p", attribute);
    }

    private filterOption(option: string) {
        return this.exactText("label", option);
    }

    private listedProduct(productName: string) {
        return this.exactText("p", productName);
    }

    async open(slug: string, query = ""): Promise<void> {
        await this.visit(query ? `${slug}?${query}` : slug);

        await expect(this.gridViewToggle).toBeVisible();
    }

    async filterBy(attribute: string, option: string): Promise<void> {
        await expect(this.filterHeading(attribute)).toBeVisible();
        await expect(this.filterOption(option)).toBeVisible();

        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response.url().includes("/api/products") && response.ok(),
            ),
            this.filterOption(option).click(),
        ]);
    }

    async expectListing(shown: string[], hidden: string[]): Promise<void> {
        for (const productName of shown) {
            await expect(this.listedProduct(productName)).toBeVisible();
        }

        for (const productName of hidden) {
            await expect(this.listedProduct(productName)).toHaveCount(0);
        }
    }

    async expectGridView(): Promise<void> {
        await expect(this.gridViewSelected).toBeVisible();
        await expect(this.listViewSelected).toHaveCount(0);
    }

    async expectListView(): Promise<void> {
        await expect(this.listViewSelected).toBeVisible();
        await expect(this.gridViewSelected).toHaveCount(0);
    }
}

import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class ProductPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page.getByPlaceholder("Search products here");
    }

    private get productForm() {
        return this.page.locator('form:has(input[name="product_id"])');
    }

    private get addToCartButton() {
        return this.productForm.getByRole("button", { name: "Add To Cart" });
    }

    private productCard(productName: string) {
        return this.page
            .locator("div.group")
            .filter({ has: this.page.locator(`p:text-is("${productName}")`) });
    }

    private cardAddToCartButton(productName: string) {
        return this.productCard(productName).getByRole("button", {
            name: "Add To Cart",
        });
    }

    private sampleLink(title: string) {
        return this.page
            .locator("div.sample-list")
            .getByRole("link", { name: title, exact: true });
    }

    private carousel(title: string) {
        return this.page.locator("div.container").filter({
            has: this.page.getByRole("heading", { name: title, exact: true }),
        });
    }

    async search(productName: string): Promise<void> {
        await this.visit("");
        await this.searchInput.fill(productName);
        await this.searchInput.press("Enter");

        await expect(this.page).toHaveURL(/search\?/);
    }

    async open(productName: string): Promise<void> {
        await this.search(productName);

        const card = this.productCard(productName);

        await expect(card).toHaveCount(1);
        await card.getByRole("link", { name: productName }).click();

        await expect(this.productForm).toBeVisible();
    }

    async expectListingAddToCartDisabled(productName: string): Promise<void> {
        await this.search(productName);

        await expect(this.productCard(productName)).toHaveCount(1);
        await expect(this.cardAddToCartButton(productName)).toBeDisabled();
    }

    async expectCarouselListing(
        title: string,
        productName: string,
    ): Promise<void> {
        await this.page.locator("footer").scrollIntoViewIfNeeded();

        await expect(
            this.carousel(title).getByText(productName, { exact: true }),
        ).toBeVisible();
    }

    async expectSampleDownloads(
        title: string,
        fileName: string,
    ): Promise<void> {
        await expect(this.sampleLink(title)).toBeVisible();

        const href = await this.sampleLink(title).getAttribute("href");
        const response = await this.page.request.get(href!);

        expect(response.status()).toBe(200);
        expect(response.headers()["content-disposition"]).toContain(fileName);
        expect((await response.body()).length).toBeGreaterThan(0);
    }

    async expectAddToCartDisabled(): Promise<void> {
        await expect(this.addToCartButton).toBeDisabled();
    }

    async expectAbsentFromListing(productName: string): Promise<void> {
        await this.search(productName);

        await expect(this.productCard(productName)).toHaveCount(0);
    }

    async expectNotFound(urlKey: string): Promise<void> {
        const response = await this.page.goto(urlKey);

        expect(response?.status()).toBe(404);
    }
}

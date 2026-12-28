import { expect, type Locator, type Page } from "@playwright/test";
import type { MediaFile } from "@shared/media-files";
import { BasePage } from "../BasePage";

export type SortOption =
    | "From A-Z"
    | "From Z-A"
    | "Newest First"
    | "Oldest First"
    | "Cheapest First"
    | "Expensive First";

export class SearchPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page.getByPlaceholder("Search products here");
    }

    private get imageSearchControl() {
        return this.page
            .locator('label[for^="v-image-search-"]')
            .filter({ visible: true });
    }

    private get resultsHeading() {
        return this.page.getByRole("heading", {
            level: 2,
            name: /These are results for/,
        });
    }

    private get pageContent() {
        return this.page.locator("#main");
    }

    private get productCards() {
        return this.pageContent.locator("div.group").filter({
            has: this.page.locator("p.wrap-anywhere"),
        });
    }

    private get sortToggle() {
        return this.page.getByRole("button", {
            name: /Sort By|From A-Z|From Z-A|Newest First|Oldest First|Cheapest First|Expensive First/,
        });
    }

    private get loadMoreButton() {
        return this.page.getByRole("button", {
            name: "Load More",
            exact: true,
        });
    }

    private get gridViewToggle() {
        return this.page.getByRole("button", { name: "Grid", exact: true });
    }

    private get listViewToggle() {
        return this.page.getByRole("button", { name: "List", exact: true });
    }

    private get pageSizeToggle() {
        return this.page
            .locator("div.flex.items-center")
            .filter({ has: this.gridViewToggle })
            .locator("button")
            .filter({ hasText: /^\s*\d+\s*$/ });
    }

    private get maxPriceSlider() {
        return this.page
            .getByRole("slider", { name: "Max Range" })
            .filter({ visible: true });
    }

    private productCard(productName: string) {
        return this.pageContent
            .locator("div.group")
            .filter({ has: this.page.locator(`p:text-is("${productName}")`) });
    }

    private pageSizeOption(size: number) {
        return this.page
            .getByRole("listitem")
            .filter({ hasText: new RegExp(`^\\s*${size}\\s*$`) })
            .filter({ visible: true });
    }

    private cardPrice(productName: string) {
        return this.productCard(productName).locator(
            "div.flex-wrap > p:not(.line-through):not(.price-label)",
        );
    }

    private productName(productName: string) {
        return this.pageContent
            .locator(`p:text-is("${productName}")`)
            .filter({ visible: true });
    }

    private productImage(productName: string) {
        return this.productName(productName).locator(
            "xpath=ancestor::div[.//img][1]//img",
        );
    }

    private waitForListing(parameter: string) {
        return this.page.waitForResponse(
            (response) =>
                response.url().includes("/api/products") &&
                decodeURIComponent(response.url()).includes(parameter),
        );
    }

    private readStoredSearchImageUrl(): Promise<string> {
        return this.page
            .evaluate(() => localStorage.getItem("searchedImageUrl") ?? "")
            .catch(() => "");
    }

    private async box(locator: Locator) {
        const box = await locator.boundingBox();

        expect(box, "the element takes no space on the page").not.toBeNull();

        return box!;
    }

    async uploadSearchImage(file: MediaFile): Promise<void> {
        await this.visit("search");

        await expect(this.imageSearchControl).toBeVisible();

        await this.imageSearchControl.setInputFiles(file);
    }

    async uploadSearchImageAgain(file: MediaFile): Promise<void> {
        await Promise.all([
            this.page.waitForResponse((response) =>
                response.url().includes("search/upload"),
            ),
            this.imageSearchControl.setInputFiles(file),
        ]);
    }

    async search(term: string): Promise<void> {
        await this.visit("");
        await this.searchInput.fill(term);

        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response.url().includes("/api/products") &&
                    response.url().includes(term),
            ),
            this.searchInput.press("Enter"),
        ]);

        await expect(this.page).toHaveURL(/search\?/);
    }

    async sortBy(option: SortOption): Promise<void> {
        await this.sortToggle.click();
        await this.page
            .getByRole("listitem")
            .filter({ hasText: new RegExp(`^\\s*${option}\\s*$`) })
            .filter({ visible: true })
            .click();

        await expect(this.sortToggle).toContainText(option);
    }

    async choosePageSize(size: number): Promise<void> {
        await this.pageSizeToggle.click();

        await Promise.all([
            this.waitForListing(`limit=${size}`),
            this.pageSizeOption(size).click(),
        ]);

        await expect(this.pageSizeToggle).toHaveText(String(size));
    }

    async loadMore(): Promise<void> {
        await Promise.all([
            this.waitForListing("page=2"),
            this.loadMoreButton.click(),
        ]);
    }

    async switchToListView(): Promise<void> {
        await Promise.all([
            this.waitForListing("mode=list"),
            this.listViewToggle.click(),
        ]);
    }

    async limitPriceTo(maximum: number): Promise<void> {
        await Promise.all([
            this.waitForListing("price="),
            this.maxPriceSlider.fill(String(maximum)),
        ]);
    }

    async readProductNames(): Promise<string[]> {
        return (
            await this.productCards.locator("p.wrap-anywhere").allInnerTexts()
        ).map((text) => text.trim());
    }

    async readProductPrices(): Promise<number[]> {
        const texts = await this.productCards
            .locator("div.flex-wrap > p:not(.line-through):not(.price-label)")
            .allInnerTexts();

        return texts.map((text) =>
            Number.parseFloat(text.replace(/[^0-9.]/g, "")),
        );
    }

    async expectSearchImageRefused(message: string): Promise<void> {
        await expect(this.page.getByText(message).first()).toBeVisible();
    }

    async expectSearchImageStored(): Promise<void> {
        await expect
            .poll(() => this.readStoredSearchImageUrl())
            .toContain("search-images");
    }

    async expectStoredSearchImageFreeOf(fragments: string[]): Promise<void> {
        await this.expectSearchImageStored();

        const stored = await this.page.request.get(
            await this.readStoredSearchImageUrl(),
        );

        expect(stored.ok()).toBe(true);

        const content = await stored.text();

        for (const fragment of fragments) {
            expect(content).not.toContain(fragment);
        }
    }

    async expectProductsShown(count: number): Promise<void> {
        await expect(this.productCards).toHaveCount(count);
    }

    async expectProductPrice(
        productName: string,
        price: string,
    ): Promise<void> {
        await expect(this.cardPrice(productName)).toHaveText(price);
    }

    async expectLoadMoreOffered(offered: boolean): Promise<void> {
        await expect(this.loadMoreButton).toHaveCount(offered ? 1 : 0);
    }

    async expectShownAsGridCard(productName: string): Promise<void> {
        await expect(this.productName(productName)).toBeVisible();
        await expect(this.productImage(productName)).toBeVisible();

        expect(
            (await this.box(this.productName(productName))).y,
        ).toBeGreaterThanOrEqual(
            (await this.box(this.productImage(productName))).y +
                (await this.box(this.productImage(productName))).height,
        );
    }

    async expectShownAsListItem(productName: string): Promise<void> {
        await expect(this.productName(productName)).toBeVisible();
        await expect(this.productImage(productName)).toBeVisible();

        expect(
            (await this.box(this.productName(productName))).x,
        ).toBeGreaterThanOrEqual(
            (await this.box(this.productImage(productName))).x +
                (await this.box(this.productImage(productName))).width,
        );
    }

    async expectResultsHeading(term: string): Promise<void> {
        await expect(this.resultsHeading).toHaveText(
            `These are results for : ${term}`,
        );
    }

    async expectProductShown(productName: string): Promise<void> {
        await expect(this.productCard(productName)).toHaveCount(1);
    }

    async expectProductAbsent(productName: string): Promise<void> {
        await expect(this.productCard(productName)).toHaveCount(0);
    }

    async expectNoResults(): Promise<void> {
        await expect(this.productCards).toHaveCount(0);
    }

    async expectProductCount(count: number): Promise<void> {
        await expect(this.productCards).toHaveCount(count);
    }
}

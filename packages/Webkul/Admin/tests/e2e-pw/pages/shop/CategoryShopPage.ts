import { expect, type Locator, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

const COLLAPSED_HEIGHT = 150;

export class CategoryShopPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get emptyListing() {
        return this.page
            .getByText("No products available in this category")
            .filter({ visible: true });
    }

    private get readMoreButton() {
        return this.page.getByRole("button", { name: "Read More" });
    }

    private get readLessButton() {
        return this.page.getByRole("button", { name: "Read Less" });
    }

    private banner(categoryName: string) {
        return this.page.getByRole("img", { name: categoryName, exact: true });
    }

    private description(opening: string) {
        return this.page.getByText(opening, { exact: true });
    }

    private descriptionFrame(opening: string) {
        return this.description(opening).locator(
            "xpath=ancestor::div[contains(@class, 'overflow-hidden')][1]",
        );
    }

    private async box(locator: Locator) {
        const box = await locator.boundingBox();

        expect(box, "the element takes no space on the page").not.toBeNull();

        return box!;
    }

    async open(slug: string): Promise<void> {
        await this.visit(slug);

        await expect(this.emptyListing).toBeVisible();
    }

    async openInLocale(slug: string, localeCode: string): Promise<void> {
        await this.open(`${slug}?locale=${localeCode}`);
    }

    async expandDescription(): Promise<void> {
        await this.readMoreButton.click();

        await expect(this.readLessButton).toBeVisible();
    }

    async expectBanner(categoryName: string, url: string): Promise<void> {
        await expect(this.banner(categoryName)).toBeVisible();
        await expect(this.banner(categoryName)).toHaveAttribute("src", url);
    }

    async expectDescriptionAboveProducts(opening: string): Promise<void> {
        await expect(this.description(opening)).toBeVisible();

        expect((await this.box(this.description(opening))).y).toBeLessThan(
            (await this.box(this.emptyListing)).y,
        );
    }

    async expectDescriptionBelowProducts(opening: string): Promise<void> {
        await expect(this.description(opening)).toBeVisible();

        expect((await this.box(this.description(opening))).y).toBeGreaterThan(
            (await this.box(this.emptyListing)).y,
        );
    }

    async expectDescriptionCollapsed(opening: string): Promise<void> {
        await expect(this.readMoreButton).toHaveAttribute(
            "aria-expanded",
            "false",
        );

        expect(
            (await this.box(this.descriptionFrame(opening))).height,
        ).toBeLessThanOrEqual(COLLAPSED_HEIGHT);
    }

    async expectDescriptionExpanded(opening: string): Promise<void> {
        await expect(this.readLessButton).toHaveAttribute(
            "aria-expanded",
            "true",
        );

        expect(
            (await this.box(this.descriptionFrame(opening))).height,
        ).toBeGreaterThan(COLLAPSED_HEIGHT);
    }
}

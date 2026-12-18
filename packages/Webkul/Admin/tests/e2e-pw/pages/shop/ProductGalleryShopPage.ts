import { expect, type Locator, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class ProductGalleryShopPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get thumbnails() {
        return this.page
            .locator('img[width="100"][height="100"]')
            .filter({ visible: true });
    }

    private get mainImage() {
        return this.page.locator('img[width="560"]').filter({ visible: true });
    }

    private thumbnail(position: number) {
        return this.thumbnails.nth(position);
    }

    private thumbnailControl(position: number) {
        return this.thumbnail(position).locator("xpath=..");
    }

    private async fileName(image: Locator): Promise<string> {
        const source = (await image.getAttribute("src")) ?? "";

        return new URL(source, this.page.url()).pathname.split("/").pop() ?? "";
    }

    async open(urlKey: string): Promise<void> {
        await this.visit(urlKey);

        await expect(this.mainImage).toBeVisible();
    }

    async chooseThumbnail(position: number): Promise<void> {
        await this.thumbnail(position).click();
    }

    async chooseThumbnailWithKeyboard(position: number): Promise<void> {
        await this.thumbnailControl(position).focus();

        await expect(this.thumbnailControl(position)).toBeFocused();

        await this.page.keyboard.press("Enter");
    }

    async expectThumbnails(count: number): Promise<void> {
        await expect(this.thumbnails).toHaveCount(count);
    }

    async expectMainImageShowsThumbnail(position: number): Promise<void> {
        const expected = await this.fileName(this.thumbnail(position));

        expect(expected).not.toBe("");

        await expect.poll(() => this.fileName(this.mainImage)).toBe(expected);
    }
}

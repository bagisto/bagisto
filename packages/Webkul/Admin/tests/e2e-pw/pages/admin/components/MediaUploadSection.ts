import { expect, type Page } from "@playwright/test";
import type { MediaFile } from "@shared/media-files";

export class MediaUploadSection {
    constructor(
        private readonly page: Page,
        private readonly field: string,
    ) {}

    private get fileInput() {
        return this.page.locator(`input[type="file"][name="${this.field}"]`);
    }

    private get tile() {
        return this.fileInput.locator("xpath=../div[1]");
    }

    private get addButton() {
        return this.fileInput.locator("xpath=../label");
    }

    async upload(filePath: string): Promise<void> {
        await expect(this.fileInput).toBeAttached();

        await this.fileInput.setInputFiles(filePath);

        await expect(this.tile.locator("img")).toBeVisible();
    }

    async uploadDocument(file: MediaFile): Promise<void> {
        await expect(this.fileInput).toBeAttached();

        await this.fileInput.setInputFiles(file);

        await expect(
            this.tile.getByText(file.name, { exact: true }),
        ).toBeVisible();
    }

    async attemptUpload(file: MediaFile): Promise<void> {
        await expect(this.fileInput).toBeAttached();

        await this.fileInput.setInputFiles(file);
    }

    async remove(): Promise<void> {
        await this.tile.scrollIntoViewIfNeeded();
        await this.tile.hover();
        await this.tile.locator(".icon-delete").click();

        await expect(this.tile).toBeHidden();
    }

    async expectMediaStored(): Promise<void> {
        await expect(this.tile.locator("img")).toBeVisible();
    }

    async expectError(message: string): Promise<void> {
        await expect(
            this.page.locator("p.text-red-600").filter({ hasText: message }),
        ).toBeVisible();
    }

    async expectMediaAbsent(): Promise<void> {
        await expect(this.tile).toBeHidden();
        await expect(this.addButton).toBeVisible();
    }
}

import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class ProductInformationShopPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get informationTab() {
        return this.page
            .getByRole("tab", { name: "Additional Information" })
            .filter({ visible: true });
    }

    private fileLink(label: string) {
        return this.page
            .locator(`a[download="${label}"]`)
            .filter({ visible: true });
    }

    async open(urlKey: string): Promise<void> {
        await this.visit(urlKey);
        await this.waitForVueMount();

        await expect(this.informationTab).toBeVisible();
    }

    async expectFileServed(label: string, contents: string): Promise<void> {
        await this.informationTab.click();

        await expect(this.fileLink(label)).toBeVisible();

        const href = await this.fileLink(label).getAttribute("href");
        const response = await this.page.request.get(href!);

        expect(response.status()).toBe(200);
        expect(await response.text()).toBe(contents);
    }
}

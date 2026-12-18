import { expect, Page } from "@playwright/test";
import { BasePage } from "../../BasePage";
import { secretFromOtpauthUrl } from "../../../utils/totp";

export class TwoFactorPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get codeInput() {
        return this.page.getByPlaceholder("Code");
    }

    private get enableSwitch() {
        return this.page.locator(
            'label:has(input[name="two_factor_auth_enable"])',
        );
    }

    private get setupDialogHeader() {
        return this.page
            .locator("div:has(> span.icon-close)")
            .filter({ hasText: "Enable Two-Factor Authentication" });
    }

    private get qrCode() {
        return this.page
            .getByText("Scan this QR code in your Google Authenticator app")
            .locator("..")
            .locator("svg");
    }

    private get verifyAndEnableButton() {
        return this.page.getByRole("button", { name: "Verify & Enable" });
    }

    private get backupCodesTitle() {
        return this.page.getByText("Your Backup Codes", { exact: true });
    }

    private get backupCodes() {
        return this.backupCodesTitle
            .locator("..")
            .locator("p")
            .filter({ hasText: /^\s*\d{6}\s*$/ });
    }

    private get closeSetupDialogIcon() {
        return this.setupDialogHeader.locator("span.icon-close");
    }

    private get verifyCodeButton() {
        return this.page.getByRole("button", { name: "Verify Code" });
    }

    async openVerificationPage(): Promise<void> {
        await this.visit("admin/two-factor/verify");
    }

    async startEnrolment(): Promise<string> {
        await this.visit("admin/account");

        const [setup] = await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response.url().includes("/admin/two-factor/setup") &&
                    response.request().method() === "GET",
            ),
            this.enableSwitch.click(),
        ]);

        expect(
            setup.ok(),
            `the two factor setup answered ${setup.status()}`,
        ).toBeTruthy();

        await expect(this.setupDialogHeader).toBeVisible();

        return secretFromOtpauthUrl((await setup.json()).qrCodeUrl);
    }

    async confirmEnrolment(code: string): Promise<void> {
        await this.codeInput.fill(code);
        await this.verifyAndEnableButton.click();

        await expect(this.backupCodesTitle).toBeVisible();
    }

    async readBackupCodes(): Promise<string[]> {
        await expect(this.backupCodes).not.toHaveCount(0);

        return (await this.backupCodes.allInnerTexts()).map((code) =>
            code.trim(),
        );
    }

    async switchOff(): Promise<void> {
        await this.visit("admin/account");

        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response.url().includes("/admin/two-factor/disable") &&
                    response.ok(),
            ),
            this.enableSwitch.click(),
        ]);

        await expect(
            this.page.getByText("Two-Factor Authentication has been disabled."),
        ).toBeVisible();
    }

    async closeBackupCodes(): Promise<void> {
        await this.closeSetupDialogIcon.click();

        await expect(this.setupDialogHeader).toBeHidden();
    }

    async verifySignIn(code: string): Promise<void> {
        await this.codeInput.fill(code);
        await this.verifyCodeButton.click();

        await expect(this.page).toHaveURL(/admin\/dashboard/);
    }

    async expectQrCodeShown(): Promise<void> {
        await expect(this.qrCode).toBeVisible();

        await expect(this.qrCode.locator("path, rect")).not.toHaveCount(0);
    }

    async expectBackupCodesShown(count: number): Promise<void> {
        await expect(this.backupCodes).toHaveCount(count);
    }

    async expectAskedForCode(): Promise<void> {
        await expect(this.page).toHaveURL(/admin\/two-factor\/verify/);

        await expect(this.codeInput).toBeVisible();
    }

    async expectSentToDashboard(): Promise<void> {
        await expect(this.page).toHaveURL(/admin\/dashboard/);

        await expect(this.codeInput).toHaveCount(0);
    }

    async expectSentToLogin(): Promise<void> {
        await expect(this.page).toHaveURL(/admin\/login/);

        await expect(this.codeInput).toHaveCount(0);
    }
}

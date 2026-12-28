import { expect, type Locator, type Page } from "@playwright/test";
import { ConfigurationFormPage } from "../ConfigurationFormPage";

const MIN_QUERY_LENGTH = "search_engines[elastic][settings][min_query_length]";
const MAX_QUERY_LENGTH = "search_engines[elastic][settings][max_query_length]";
const HOSTS = "search_engines[elastic][settings][hosts]";

export interface QueryLengthSettings {
    min: string;
    max: string;
}

export class SearchEngineConfigurationPage extends ConfigurationFormPage {
    constructor(page: Page) {
        super(page);
    }

    protected get path(): string {
        return "admin/configuration/search_engines/elastic";
    }

    private get validationErrors(): Locator {
        return this.page.locator("p.text-red-600");
    }

    private get testConnectionButton(): Locator {
        return this.page.getByRole("button", {
            name: "Test Connection",
            exact: true,
        });
    }

    private get hostsInput(): Locator {
        return this.textInput(HOSTS);
    }

    private get connectionPanel(): Locator {
        return this.testConnectionButton.locator(
            "xpath=ancestor::div[contains(@class, 'flex-col')][1]",
        );
    }

    async readQueryLength(): Promise<QueryLengthSettings> {
        await this.open();

        return {
            min: await this.readText(MIN_QUERY_LENGTH),
            max: await this.readText(MAX_QUERY_LENGTH),
        };
    }

    async applyQueryLength(settings: QueryLengthSettings): Promise<void> {
        await this.open();
        await this.setText(MIN_QUERY_LENGTH, settings.min);
        await this.setText(MAX_QUERY_LENGTH, settings.max);
        await this.save();
    }

    async attemptQueryLength(settings: QueryLengthSettings): Promise<void> {
        await this.open();
        await this.setText(MIN_QUERY_LENGTH, settings.min);
        await this.setText(MAX_QUERY_LENGTH, settings.max);
        await this.saveButton.click();
    }

    async readHosts(): Promise<string> {
        await this.open();

        return this.hostsInput.inputValue();
    }

    async testConnectionTo(hosts: string): Promise<void> {
        await this.open();
        await this.hostsInput.fill(hosts);
        await this.testConnectionButton.click();
    }

    async expectQueryLengthRefused(message: string): Promise<void> {
        await expect(this.validationErrors.filter({ hasText: message }).first()).toBeVisible();

        await expect(this.savedMessage).toHaveCount(0);
    }

    async expectQueryLength(settings: QueryLengthSettings): Promise<void> {
        await this.open();
        await this.expectText(MIN_QUERY_LENGTH, settings.min);
        await this.expectText(MAX_QUERY_LENGTH, settings.max);
    }

    async expectConnectionVerdict(
        verdict: string,
        host: string,
    ): Promise<void> {
        await expect(
            this.connectionPanel.getByText(verdict, { exact: true }),
        ).toBeVisible();
        await expect(
            this.connectionPanel.getByText(host, { exact: true }),
        ).toBeVisible();
    }

    async expectHosts(hosts: string): Promise<void> {
        await this.open();

        await expect(this.hostsInput).toHaveValue(hosts);
    }
}

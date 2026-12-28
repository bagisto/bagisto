import { expect } from "../setup";
import type { Page } from "@playwright/test";

export const DEFAULT_CHANNEL_EDIT_PATH = "admin/settings/channels/edit/1";

export async function csrfHeaders(
    adminPage: Page,
): Promise<Record<string, string>> {
    const cookie = (await adminPage.context().cookies()).find(
        ({ name }) => name === "XSRF-TOKEN",
    );

    expect(
        cookie,
        "The admin session carries no XSRF-TOKEN cookie",
    ).toBeTruthy();

    return { "X-XSRF-TOKEN": decodeURIComponent(cookie!.value) };
}

export async function submitAdminForm(
    adminPage: Page,
    path: string,
    fields: [string, string][],
): Promise<string> {
    const response = await adminPage.request.post(path, {
        headers: {
            ...(await csrfHeaders(adminPage)),
            "Content-Type": "application/x-www-form-urlencoded",
        },
        data: new URLSearchParams(fields).toString(),
    });

    expect(response.ok(), `${path} answered ${response.status()}`).toBeTruthy();

    return response.url();
}

export async function listGridRecords<T>(
    adminPage: Page,
    path: string,
    params: Record<string, string> = {},
): Promise<T[]> {
    const response = await adminPage.request.get(path, {
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
        },
        params: { "pagination[per_page]": "50", ...params },
    });

    expect(
        response.ok(),
        `Listing ${path} answered ${response.status()}`,
    ).toBeTruthy();

    return (await response.json()).records as T[];
}

export async function isOfferedOnDefaultChannel(
    adminPage: Page,
    inputId: string,
): Promise<boolean> {
    await adminPage.goto(DEFAULT_CHANNEL_EDIT_PATH);

    return adminPage.locator(`input#${inputId}`).isChecked();
}

export async function setOfferedOnDefaultChannel(
    adminPage: Page,
    inputId: string,
    offered: boolean,
): Promise<void> {
    await adminPage.goto(DEFAULT_CHANNEL_EDIT_PATH);

    const checkbox = adminPage.locator(`input#${inputId}`);

    if ((await checkbox.isChecked()) === offered) {
        return;
    }

    await adminPage
        .locator(`label[for="${inputId}"]`)
        .filter({ hasText: /\S/ })
        .click();

    await expect(checkbox).toBeChecked({ checked: offered });

    await adminPage
        .locator('button[type="submit"]')
        .filter({ hasText: "Save Channel" })
        .click();

    await expect(
        adminPage.getByText("Update Channel Successfully"),
    ).toBeVisible();
}

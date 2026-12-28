import type { Page } from "@playwright/test";
import { expect } from "../setup";
import {
    csrfHeaders,
    listGridRecords,
    setOfferedOnDefaultChannel,
    submitAdminForm,
} from "./admin-requests";

const INVENTORY_SOURCES_PATH = "admin/settings/inventory-sources";

export async function createInventorySource(
    adminPage: Page,
    code: string,
): Promise<string> {
    await submitAdminForm(adminPage, `${INVENTORY_SOURCES_PATH}/create`, [
        ["code", code],
        ["name", `Warehouse ${code}`],
        ["contact_name", "Warehouse Manager"],
        ["contact_email", `${code}@example.com`],
        ["contact_number", "9876543210"],
        ["street", "12 Dock Road"],
        ["country", "US"],
        ["state", "CA"],
        ["city", "Los Angeles"],
        ["postcode", "90001"],
        ["priority", "1"],
        ["status", "1"],
    ]);

    const records = await listGridRecords<{ id: number; code: string }>(
        adminPage,
        INVENTORY_SOURCES_PATH,
        { "filters[code][]": code },
    );

    const record = records.find((source) => source.code === code);

    expect(record, `The inventory source ${code} was not created`).toBeTruthy();

    return String(record!.id);
}

export async function setSoldFromOnDefaultChannel(
    adminPage: Page,
    sourceId: string,
    sold: boolean,
): Promise<void> {
    await setOfferedOnDefaultChannel(
        adminPage,
        `inventory_sources_${sourceId}`,
        sold,
    );
}

export async function deleteInventorySource(
    adminPage: Page,
    sourceId: string,
): Promise<void> {
    const deleted = await adminPage.request.delete(
        `${INVENTORY_SOURCES_PATH}/edit/${sourceId}`,
        {
            headers: {
                Accept: "application/json",
                ...(await csrfHeaders(adminPage)),
            },
        },
    );

    expect(
        deleted.ok(),
        `Deleting inventory source ${sourceId} answered ${deleted.status()}`,
    ).toBeTruthy();
}

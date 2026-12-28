import { test } from "../../../setup";
import { CacheManagementPage } from "../../../pages/admin/configuration/cache-management/CacheManagementPage";

test.describe("cache management", () => {
    test("should clear the page cache and report the command it ran", async ({
        adminPage,
    }) => {
        const cachePage = new CacheManagementPage(adminPage);

        await cachePage.open();
        await cachePage.run("Clear Page Cache");

        await cachePage.expectConsoleReports(
            "responsecache:clear",
            "The page cache has been cleared. Every storefront page will be built again on its next visit.",
        );
    });
});

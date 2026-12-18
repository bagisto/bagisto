import { expect, test } from "../../setup";
import { ConfigurationSearchPage } from "../../pages/admin/configuration/ConfigurationSearchPage";
import { uniqueStamp } from "../../utils/faker";

const ESTIMATED_SHIPPING_PATH =
    "Sales > Checkout > Shopping Cart > Estimated Shipping";

test.describe("configuration search", () => {
    let searchPage: ConfigurationSearchPage;

    test.beforeEach(async ({ adminPage }) => {
        searchPage = new ConfigurationSearchPage(adminPage);
    });

    test("should find a setting by its name and open the section holding it", async ({
        adminPage,
    }) => {
        await searchPage.search("Estimated Shipping");
        await searchPage.expectResult(ESTIMATED_SHIPPING_PATH);

        await searchPage.openResult(ESTIMATED_SHIPPING_PATH);

        await expect(adminPage).toHaveURL(
            /\/admin\/configuration\/sales\/checkout$/,
        );
    });

    test("should say so when no setting matches", async () => {
        await searchPage.search(`nothing-${uniqueStamp()}`);

        await searchPage.expectNoResult();
    });
});

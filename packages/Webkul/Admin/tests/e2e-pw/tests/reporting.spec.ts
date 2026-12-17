import { test } from "../setup";
import { ReportingPage } from "../pages/admin/reporting/ReportingPage";

const REPORTS = [
    { entity: "sales", type: "total-sales" },
    { entity: "customers", type: "total-customers" },
    { entity: "products", type: "total-sold-quantities" },
];

test.describe("reporting", () => {
    for (const { entity, type } of REPORTS) {
        test(`should export the ${type} report with the columns its detail view shows`, async ({
            adminPage,
        }) => {
            const reportingPage = new ReportingPage(adminPage);

            await reportingPage.openDetail(entity, type);

            await reportingPage.expectExportHeadedByTheColumnsShown();
        });
    }
});

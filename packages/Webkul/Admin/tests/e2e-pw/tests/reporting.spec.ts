import { test } from "../setup";
import { ReportingPage } from "../pages/admin/reporting/ReportingPage";

function dayBefore(days: number): string {
    const day = new Date();

    day.setDate(day.getDate() - days);

    return day.toLocaleDateString("en-CA");
}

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

    test("should ask for yesterday's figures once the yesterday preset is chosen", async ({
        adminPage,
    }) => {
        const reportingPage = new ReportingPage(adminPage);

        await reportingPage.open("sales", "total-sales");

        await reportingPage.expectPresetAsksFor(
            "sales",
            "total-sales",
            "Yesterday",
            {
                start: dayBefore(1),
                end: dayBefore(1),
            },
        );
    });

    test("should ask for the last thirty days up to today once that preset is chosen", async ({
        adminPage,
    }) => {
        const reportingPage = new ReportingPage(adminPage);

        await reportingPage.open("sales", "total-sales");

        await reportingPage.expectPresetAsksFor(
            "sales",
            "total-sales",
            "Last 30 Days",
            { start: dayBefore(30), end: dayBefore(0) },
        );
    });
});

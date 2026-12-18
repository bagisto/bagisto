export type ProductType =
    | "simple"
    | "virtual"
    | "downloadable"
    | "configurable"
    | "grouped"
    | "booking"
    | "bundle";

export interface BaseProduct {
    type: ProductType;
    sku: string;
    name: string;
    shortDescription: string;
    description: string;
    urlKey?: string;
    price?: number;
    weight?: number;
    inventory?: number;
    allowRma?: boolean;
    groupedItems?: string[];
    bundleItems?: string[];
    bundleOptionalItems?: string[];
    downloadableFile?: string;
    downloadableExtraFile?: string;
    downloadableSampleFile?: string;
    downloadsAllowed?: number;
    bookingType?: "default" | "appointment" | "event" | "rental" | "table";
    defaultBookingType?: "one" | "many";
    rentalType?: "hourly" | "daily" | "both";
    tableType?: "per_guest" | "per_table";
    sameSlotAllDays?: boolean;
    availableEveryWeek?: boolean;
    numberOfTickets?: number;
    allowCancellation?: boolean;
}

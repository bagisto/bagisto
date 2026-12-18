import { existsSync, mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { dirname } from "node:path";

const IGNORED_ROUTE_PREFIXES = ["_boost", "_debugbar", "_ignition", "sanctum", "up"];

const STATIC_FILE = /\.(js|mjs|css|map|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf|eot)$/i;

const LOG_ERROR = /^\[[^\]]+\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/;

function readJson(path) {
    if (!path || !existsSync(path)) {
        return null;
    }

    try {
        return JSON.parse(readFileSync(path, "utf8"));
    } catch {
        return null;
    }
}

function readLines(path) {
    if (!path || !existsSync(path)) {
        return [];
    }

    return readFileSync(path, "utf8").split("\n");
}

function stripAnsi(text) {
    return text.replace(/\u001b\[[0-9;]*m/g, "");
}

function firstErrorLine(result) {
    const message = stripAnsi(result?.error?.message ?? result?.errors?.[0]?.message ?? "");

    return (
        message
            .split("\n")
            .map((line) => line.trim())
            .find((line) => line && !/^Error:\s*$/.test(line))
            ?.replace(/^Error:\s*/, "") ?? ""
    );
}

function testStatus(test) {
    if (test.status === "skipped" || test.expectedStatus === "skipped") {
        return "skipped";
    }

    return { expected: "passed", unexpected: "failed", flaky: "flaky" }[test.status] ?? "failed";
}

function collectTests(suite, describePath, tests) {
    for (const spec of suite.specs ?? []) {
        for (const test of spec.tests ?? []) {
            const last = test.results?.[test.results.length - 1];

            tests.push({
                file: spec.file,
                line: spec.line,
                describe: describePath,
                title: spec.title,
                status: testStatus(test),
                duration: (test.results ?? []).reduce((total, result) => total + (result.duration ?? 0), 0),
                error: testStatus(test) === "failed" ? firstErrorLine(last) : "",
            });
        }
    }

    for (const child of suite.suites ?? []) {
        const isFile = child.title === child.file;

        collectTests(child, isFile ? describePath : [...describePath, child.title], tests);
    }

    return tests;
}

function isCountedRoute(route) {
    return (
        !IGNORED_ROUTE_PREFIXES.includes(route.uri.split("/")[0])
        && !(route.action ?? "").includes("Installer")
    );
}

function routePattern(uri) {
    const parts = uri.replace(/^\/|\/$/g, "").split("/");

    const source = parts
        .map((part, index) => {
            const separator = index ? "/" : "";

            if (part.startsWith("{") && part.endsWith("?}")) {
                return `(?:${separator}[^/]+)?`;
            }

            if (part.startsWith("{")) {
                return `${separator}[^/]+`;
            }

            return separator + part.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        })
        .join("");

    return new RegExp(`^${source}$`);
}

function routeCoverage(routes, accessLines) {
    const counted = (routes ?? []).filter(isCountedRoute).map((route) => ({
        key: `${route.method} ${route.uri}`,
        pattern: routePattern(route.uri),
        methods: route.method.split("|").filter((method) => method !== "HEAD"),
    }));

    const hit = new Set();

    for (const line of accessLines) {
        const request = line.match(/"([A-Z]+) (\S+) HTTP\/[\d.]+"/);

        if (!request) {
            continue;
        }

        const path = request[2].split("?")[0].replace(/^\/|\/$/g, "");

        if (STATIC_FILE.test(path)) {
            continue;
        }

        const route = counted.find(
            (candidate) => candidate.methods.includes(request[1]) && candidate.pattern.test(path),
        );

        if (route) {
            hit.add(route.key);
        }
    }

    return { routes: counted.map((route) => route.key), routesHit: [...hit] };
}

function serverErrors(accessLines, logLines) {
    const http5xx = accessLines.filter((line) => /" 5\d\d /.test(line)).length;

    const messages = new Map();

    for (const line of logLines) {
        const entry = line.match(LOG_ERROR);

        if (!entry) {
            continue;
        }

        const message = entry[2]
            .split(" {\"")[0]
            .split(" (Connection:")[0]
            .trim()
            .slice(0, 180);

        messages.set(message, (messages.get(message) ?? 0) + 1);
    }

    return {
        http5xx,
        logErrors: [...messages].map(([message, count]) => ({ message, count })),
    };
}

const report = readJson(process.env.RESULTS_FILE);
const accessLines = readLines(process.env.ACCESS_LOG);

const summary = {
    project: process.env.PROJECT,
    db: process.env.DB,
    shardIndex: Number(process.env.SHARD_INDEX),
    shardTotal: Number(process.env.SHARD_TOTAL),
    reported: report !== null,
    startTime: report?.stats?.startTime ?? null,
    duration: report?.stats?.duration ?? null,
    tests: report ? (report.suites ?? []).flatMap((suite) => collectTests(suite, [], [])) : [],
    ...routeCoverage(readJson(process.env.ROUTES_FILE), accessLines),
    serverErrors: serverErrors(accessLines, readLines(process.env.LARAVEL_LOG)),
};

mkdirSync(dirname(process.env.OUTPUT_FILE), { recursive: true });

writeFileSync(process.env.OUTPUT_FILE, JSON.stringify(summary));

console.log(
    `${summary.project} · ${summary.db} · shard ${summary.shardIndex}/${summary.shardTotal}: `
        + `${summary.tests.length} tests, ${summary.routesHit.length}/${summary.routes.length} routes hit.`,
);

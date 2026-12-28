import { execFileSync } from "node:child_process";
import { existsSync, mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { dirname } from "node:path";

const GIT = "/usr/bin/git";

const env = process.env;

const ENTITIES = { quot: '"', apos: "'", "#039": "'", lt: "<", gt: ">", amp: "&", "#10": "\n", "#13": "\r" };

function decode(text) {
    return text.replace(/&(quot|apos|#039|lt|gt|#10|#13|amp);/g, (_, entity) => ENTITIES[entity]);
}

function attributes(source) {
    const parts = source.split('"');
    const result = {};

    for (let index = 0; index + 1 < parts.length; index += 2) {
        const name = parts[index].trim();
        const key = name.endsWith("=") ? name.slice(0, -1) : name;

        if (key) {
            result[key] = decode(parts[index + 1]);
        }
    }

    return result;
}

function failureDetails(name, file, body) {
    const failure = body.match(/<(failure|error)\b[^>]*>([\s\S]*?)<\/\1>/);

    if (!failure) {
        return { error: "", line: null };
    }

    const text = decode(failure[2]);
    const locations = [...text.matchAll(/\nat (\S+?):(\d+)/g)];
    const own = locations.find(([, path]) => path === file) ?? locations[locations.length - 1];
    const message = (text.startsWith(name) ? text.slice(name.length) : text).split("\nat ")[0];

    return {
        error: message.split("\n").map((line) => line.trim()).find(Boolean) ?? "",
        line: own ? Number(own[2]) : null,
    };
}

function readTests(path) {
    if (!path || !existsSync(path)) {
        return null;
    }

    const xml = readFileSync(path, "utf8");

    return [...xml.matchAll(/<testcase\b([^>]*?)(?:\/>|>([\s\S]*?)<\/testcase>)/g)].map(([, source, body = ""]) => {
        const attrs = attributes(source);
        const file = (attrs.file ?? "").split("::")[0];
        const failed = /<(failure|error)\b/.test(body);
        const test = {
            file,
            name: attrs.name ?? "",
            status: failed ? "failed" : /<skipped\b/.test(body) ? "skipped" : "passed",
            time: Math.round(Number(attrs.time ?? 0) * 1000),
        };

        return failed ? { ...test, ...failureDetails(test.name, file, body) } : test;
    });
}

function isCounted(path) {
    if (path.startsWith("app/")) {
        return true;
    }

    return (
        /^packages\/Webkul\/[^/]+\/src\//.test(path)
        && !path.endsWith(".blade.php")
        && !path.includes("/Resources/lang/")
    );
}

function packageOf(path) {
    return path.startsWith("app/") ? "App" : path.split("/")[2];
}

function readCoverage(path, workspace) {
    if (!path || !existsSync(path)) {
        return null;
    }

    const files = new Map();
    const xml = readFileSync(path, "utf8");

    for (const [, name, body] of xml.matchAll(/<file\b[^>]*?\bname="([^"]+)"[^>]*>([\s\S]*?)<\/file>/g)) {
        const relative = decode(name).replace(`${workspace}/`, "");

        if (!isCounted(relative)) {
            continue;
        }

        const lines = new Map();

        for (const [, source] of body.matchAll(/<line\b([^>]*?)\/>/g)) {
            const line = attributes(source);

            if (line.type === "stmt") {
                lines.set(Number(line.num), Number(line.count) > 0);
            }
        }

        files.set(relative, lines);
    }

    return files;
}

function changedLines(baseSha) {
    if (!baseSha) {
        return null;
    }

    let diff;

    try {
        diff = execFileSync(GIT, ["diff", "--unified=0", "--no-color", "--no-renames", baseSha, "HEAD"], {
            encoding: "utf8",
            maxBuffer: 256 * 1024 * 1024,
        });
    } catch {
        return null;
    }

    const changed = new Map();
    let current = null;

    for (const line of diff.split("\n")) {
        const file = line.match(/^\+\+\+ b\/(.+)$/);

        if (file) {
            current = file[1];
            changed.set(current, new Set());

            continue;
        }

        const hunk = line.match(/^@@ -\d+(?:,\d+)? \+(\d+)(?:,(\d+))? @@/);

        if (hunk && current) {
            const start = Number(hunk[1]);
            const count = hunk[2] === undefined ? 1 : Number(hunk[2]);

            for (let offset = 0; offset < count; offset++) {
                changed.get(current).add(start + offset);
            }
        }
    }

    return changed;
}

function coverageSummary(files, changed) {
    if (!files) {
        return null;
    }

    const packages = {};
    let statements = 0;
    let covered = 0;

    for (const [path, lines] of files) {
        const total = lines.size;
        const hit = [...lines.values()].filter(Boolean).length;
        const name = packageOf(path);

        packages[name] ??= { statements: 0, covered: 0 };
        packages[name].statements += total;
        packages[name].covered += hit;
        statements += total;
        covered += hit;
    }

    let changedSummary = null;

    if (changed) {
        changedSummary = { total: 0, covered: 0, uncovered: [] };

        for (const [path, numbers] of changed) {
            const lines = files.get(path);

            if (!lines) {
                continue;
            }

            const executable = [...numbers].filter((line) => lines.has(line)).sort((a, b) => a - b);
            const missed = executable.filter((line) => !lines.get(line));

            changedSummary.total += executable.length;
            changedSummary.covered += executable.length - missed.length;

            if (missed.length) {
                changedSummary.uncovered.push({ file: path, lines: missed });
            }
        }
    }

    return { statements, covered, packages, changed: changedSummary };
}

const tests = readTests(env.JUNIT_FILE);
const startedAt = Number(env.STARTED_AT || 0);
const finishedAt = Math.floor(Date.now() / 1000);

const summary = {
    role: env.ROLE ?? "tests",
    php: env.PHP,
    db: env.DB,
    dbLabel: env.DB_LABEL,
    reported: tests !== null,
    duration: startedAt ? (finishedAt - startedAt) * 1000 : null,
    tests: tests ?? [],
    coverage: coverageSummary(readCoverage(env.CLOVER_FILE, env.GITHUB_WORKSPACE ?? process.cwd()), changedLines(env.BASE_SHA)),
};

mkdirSync(dirname(env.OUTPUT_FILE), { recursive: true });

writeFileSync(env.OUTPUT_FILE, JSON.stringify(summary));

console.log(
    `PHP ${summary.php} · ${summary.dbLabel}: ${summary.tests.length} tests`
        + (summary.coverage ? `, ${summary.coverage.covered}/${summary.coverage.statements} statements covered.` : "."),
);

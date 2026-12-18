import { appendFileSync, existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from "node:fs";
import { join } from "node:path";

const MARKER = "<!-- bagisto-playwright-results -->";

const MAX_FAILURES = 25;

const MAX_ADDED_TESTS = 30;

const SLOWEST_TESTS = 5;

const env = process.env;

const projects = (env.PROJECTS ?? "Admin,Shop").split(",");

const databases = (env.DATABASES ?? "mysql=MySQL,mariadb=MariaDB,pgsql=PostgreSQL")
    .split(",")
    .map((entry) => entry.split("="))
    .map(([code, label]) => ({ code, label }));

const shardTotal = Number(env.SHARD_TOTAL ?? 10);

const runUrl = env.RUN_URL ?? "";

const shortSha = (env.HEAD_SHA ?? "").slice(0, 7);

function number(value) {
    return value.toLocaleString("en-US");
}

function plural(count, word, many = `${word}s`) {
    return `${number(count)} ${count === 1 ? word : many}`;
}

function minutes(milliseconds) {
    const rounded = Math.round(milliseconds / 60000);

    return rounded < 1 ? "less than a minute" : plural(rounded, "minute");
}

function shortTime(milliseconds) {
    const seconds = Math.round(milliseconds / 1000);

    if (seconds < 60) {
        return `${seconds} s`;
    }

    return seconds % 60 ? `${Math.floor(seconds / 60)} m ${seconds % 60} s` : `${seconds / 60} m`;
}

function joinList(items) {
    return items.length < 2 ? items.join("") : `${items.slice(0, -1).join(", ")} and ${items[items.length - 1]}`;
}

function clean(text, limit = 200) {
    const flat = String(text)
        .replace(/\s+/g, " ")
        .replace(/`/g, "'")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/@/g, "@\u200b")
        .trim();

    return flat.length > limit ? `${flat.slice(0, limit - 1)}…` : flat;
}

function sentence(text) {
    return /[.!?…]$/.test(text) ? text : `${text}.`;
}

function dbLabel(code) {
    return databases.find((database) => database.code === code)?.label ?? code;
}

function testLabel(test, withLine = false) {
    return `**${test.project}** · \`${test.file}${withLine ? `:${test.line}` : ""}\``;
}

function readSummaries(directory) {
    if (!directory || !existsSync(directory)) {
        return [];
    }

    return readdirSync(directory).flatMap((name) => {
        const path = join(directory, name);

        if (statSync(path).isDirectory()) {
            return readSummaries(path);
        }

        return name.endsWith(".json") ? [JSON.parse(readFileSync(path, "utf8"))] : [];
    });
}

function cellFor(summaries, project, db) {
    const shards = summaries.filter((summary) => summary.project === project && summary.db === db && summary.reported);
    const tests = shards.flatMap((summary) => summary.tests);

    const counts = {
        passed: tests.filter((test) => test.status === "passed" || test.status === "flaky").length,
        failed: tests.filter((test) => test.status === "failed").length,
        flaky: tests.filter((test) => test.status === "flaky").length,
        skipped: tests.filter((test) => test.status === "skipped").length,
        missing: shardTotal - new Set(shards.map((summary) => summary.shardIndex)).size,
    };

    if (counts.missing === shardTotal) {
        return { counts, text: "⚠️ not reported" };
    }

    const parts = [`${number(counts.passed)} passed`];

    if (counts.failed) {
        parts.push(`${number(counts.failed)} failed`);
    }

    if (counts.flaky) {
        parts.push(`${number(counts.flaky)} flaky`);
    }

    if (counts.skipped) {
        parts.push(`${number(counts.skipped)} skipped`);
    }

    if (counts.missing) {
        parts.push(`${counts.missing} of ${shardTotal} shards missing`);
    }

    const icon = counts.failed ? "❌" : counts.missing ? "⚠️" : "✅";

    return { counts, text: `${icon} ${parts.join(", ")}` };
}

function failedTests(summaries) {
    const failures = new Map();

    for (const summary of summaries) {
        for (const test of summary.tests) {
            const key = [summary.project, test.file, test.line, test.title].join("|");

            if (!failures.has(key)) {
                failures.set(key, { ...test, project: summary.project, failedDbs: [], error: "" });
            }

            if (test.status === "failed") {
                const failure = failures.get(key);

                failure.failedDbs.push(summary.db);
                failure.error ||= test.error;
            }
        }
    }

    return [...failures.values()].filter((failure) => failure.failedDbs.length);
}

function failureLines(failures) {
    return failures.flatMap((failure) => {
        const where = joinList(databases.filter(({ code }) => failure.failedDbs.includes(code)).map(({ label }) => label));
        const error = failure.error ? ` with: "${sentence(clean(failure.error))}"` : ".";

        return [
            `- ${testLabel(failure, true)}: ${sentence(clean(failure.title))}`,
            `  Failed on ${where}${error}`,
        ];
    });
}

function failureSections(failures) {
    const everywhere = failures.filter((failure) => failure.failedDbs.length === databases.length);
    const somewhere = failures.filter((failure) => failure.failedDbs.length < databases.length);
    const shown = { every: everywhere.slice(0, MAX_FAILURES) };

    shown.some = somewhere.slice(0, Math.max(0, MAX_FAILURES - shown.every.length));

    const lines = [];

    if (shown.every.length) {
        lines.push(
            "### Fails on Every Database",
            "These failures happen on every database, so they most likely point to a real bug in the code or the test.",
            "",
            ...failureLines(shown.every),
            "",
        );
    }

    if (shown.some.length) {
        lines.push(
            "### Fails on Some Databases Only",
            "These failures happen on only some databases, so check them for flakiness before treating them as bugs.",
            "",
            ...failureLines(shown.some),
            "",
        );
    }

    const hidden = failures.length - shown.every.length - shown.some.length;

    if (hidden) {
        lines.push(`…and ${plural(hidden, "more failed test")}, listed in the [workflow run](${runUrl}).`, "");
    }

    return lines;
}

function serverErrorSection(summaries) {
    const messages = new Map();
    let http5xx = 0;

    for (const summary of summaries) {
        http5xx += summary.serverErrors?.http5xx ?? 0;

        for (const { message, count } of summary.serverErrors?.logErrors ?? []) {
            const entry = messages.get(message) ?? { count: 0, places: [] };

            entry.count += count;
            entry.places.push(`${dbLabel(summary.db)} (${summary.project}, shard ${summary.shardIndex} of ${summary.shardTotal})`);
            messages.set(message, entry);
        }
    }

    const total = [...messages.values()].reduce((sum, entry) => sum + entry.count, 0);

    if (!total && !http5xx) {
        return { lines: [], sentence: "No server errors were logged during the run." };
    }

    const lines = ["### Server Errors"];

    if (total === 1) {
        const [[message, entry]] = [...messages];

        lines.push(`One server error was logged on ${entry.places[0]}: "${sentence(clean(message))}"`);
    } else if (total) {
        lines.push(`${plural(total, "server error")} were logged:`, "");

        for (const [message, entry] of messages) {
            lines.push(`- "${sentence(clean(message))}" Logged ${plural(entry.count, "time")} on ${joinList(entry.places)}.`);
        }
    }

    if (http5xx) {
        lines.push("", `The server answered ${plural(http5xx, "request")} with a 5xx status.`);
    }

    lines.push("");

    return { lines, sentence: "" };
}

function runFacts(summaries, incomplete) {
    const timed = summaries.filter((summary) => summary.startTime && summary.duration !== null);
    const facts = [];

    if (timed.length) {
        const start = Math.min(...timed.map((summary) => Date.parse(summary.startTime)));
        const end = Math.max(...timed.map((summary) => Date.parse(summary.startTime) + summary.duration));
        const longest = timed.reduce((slowest, summary) => (summary.duration > slowest.duration ? summary : slowest));

        facts.push(
            `The run took ${minutes(end - start)}; the longest shard was ${longest.project} on ${dbLabel(longest.db)}, shard ${longest.shardIndex} of ${longest.shardTotal}.`,
        );
    }

    const routes = summaries.reduce((largest, summary) => (summary.routes.length > largest.length ? summary.routes : largest), []);

    if (routes.length) {
        const hit = new Set(summaries.flatMap((summary) => summary.routesHit));
        const percent = Math.round((hit.size / routes.length) * 100);

        facts.push(`Route coverage is ${percent}% (${number(hit.size)} of ${number(routes.length)} routes).`);
    }

    if (incomplete) {
        facts.push("Some shards did not report, so these figures may be incomplete.");
    }

    return facts;
}

function listedTests(suite, describePath, keys) {
    for (const spec of suite.specs ?? []) {
        keys.add(testKey({ file: spec.file, describe: describePath, title: spec.title }));
    }

    for (const child of suite.suites ?? []) {
        listedTests(child, child.title === child.file ? describePath : [...describePath, child.title], keys);
    }

    return keys;
}

function testKey(test) {
    return [test.file, ...(test.describe ?? []), test.title].join(" › ");
}

function baseTests(project) {
    const path = env.BASE_LISTS_DIR ? join(env.BASE_LISTS_DIR, `${project}.json`) : "";

    if (!path || !existsSync(path)) {
        return null;
    }

    try {
        const report = JSON.parse(readFileSync(path, "utf8"));

        return (report.suites ?? []).reduce((keys, suite) => listedTests(suite, [], keys), new Set());
    } catch {
        return null;
    }
}

function addedTests(summaries) {
    const added = new Map();

    for (const project of projects) {
        const base = baseTests(project);

        if (!base) {
            continue;
        }

        for (const summary of summaries.filter((candidate) => candidate.project === project)) {
            for (const test of summary.tests) {
                const key = testKey(test);

                if (!base.has(key) && !added.has(`${project}|${key}`)) {
                    added.set(`${project}|${key}`, { ...test, project });
                }
            }
        }
    }

    return [...added.values()];
}

function slowestTests(summaries) {
    const slowest = new Map();

    for (const summary of summaries) {
        for (const test of summary.tests) {
            const key = [summary.project, test.file, test.title].join("|");

            if ((slowest.get(key)?.duration ?? -1) < test.duration) {
                slowest.set(key, { ...test, project: summary.project });
            }
        }
    }

    return [...slowest.values()].sort((a, b) => b.duration - a.duration).slice(0, SLOWEST_TESTS);
}

function shardBalance(summaries) {
    const parts = projects.flatMap((project) => {
        const durations = summaries
            .filter((summary) => summary.project === project && summary.duration !== null)
            .map((summary) => Math.round(summary.duration / 60000));

        if (!durations.length) {
            return [];
        }

        const low = Math.min(...durations);
        const high = Math.max(...durations);

        return low === high
            ? [`${project} shards took about ${plural(low, "minute")} each`]
            : [`${project} shards took between ${low} and ${plural(high, "minute")} each`];
    });

    return parts.length ? `${parts.join("; ")}.` : "";
}

function details(summaries) {
    const lines = [];
    const added = addedTests(summaries);

    if (added.length) {
        lines.push(`### Tests Added in This PR (${number(added.length)})`);
        lines.push(...added.slice(0, MAX_ADDED_TESTS).map((test) => `- ${testLabel(test)}: ${sentence(clean(test.title))}`));

        if (added.length > MAX_ADDED_TESTS) {
            lines.push(`- …and ${plural(added.length - MAX_ADDED_TESTS, "more test")}.`);
        }

        lines.push("");
    }

    const slowest = slowestTests(summaries);

    if (slowest.length) {
        lines.push("### Slowest Tests", "| Test | Time |", "|---|---|");
        lines.push(
            ...slowest.map((test) => `| ${testLabel(test)}: ${sentence(clean(test.title)).replace(/\|/g, "\\|")} | ${shortTime(test.duration)} |`),
        );
        lines.push("");
    }

    const balance = shardBalance(summaries);

    if (balance) {
        lines.push("### Shard Balance", balance, "");
    }

    return lines.length ? ["<details>", "<summary>Run Details</summary>", "", ...lines, "</details>", ""] : [];
}

function resultsComment(summaries) {
    const heading = `## Playwright Results · Run #${env.RUN_NUMBER}`;

    if (["failure", "cancelled"].includes(env.INSTALLER_RESULT) && env.TESTS_RESULT === "skipped") {
        return [
            `${heading} · Installer Tests Failed`,
            "",
            `The installer tests failed, so the Admin and Shop suites did not run. The logs are available in the [workflow run](${runUrl}).`,
        ];
    }

    if (!summaries.length) {
        return [
            `${heading} · No Results Reported`,
            "",
            `None of the shards reported results. The logs are available in the [workflow run](${runUrl}).`,
        ];
    }

    const cells = projects.map((project) => ({
        project,
        cells: databases.map(({ code }) => cellFor(summaries, project, code)),
    }));

    const all = cells.flatMap((row) => row.cells.map((cell) => cell.counts));
    const executed = all.reduce((sum, counts) => sum + counts.passed + counts.failed, 0);
    const failed = all.reduce((sum, counts) => sum + counts.failed, 0);
    const skipped = all.reduce((sum, counts) => sum + counts.skipped, 0);
    const incomplete = all.some((counts) => counts.missing);

    let title = `All ${plural(executed, "Test")} Passed`;

    if (failed) {
        title = `${number(failed)} of ${plural(executed, "Test")} Failed`;
    } else if (incomplete) {
        title = `Incomplete Run · ${plural(executed, "Test")} Passed`;
    }

    const lines = [
        `${heading} · ${title}`,
        "",
        `| Suite | ${databases.map(({ label }) => label).join(" | ")} |`,
        `|---|${databases.map(() => "---").join("|")}|`,
        ...cells.map((row) => `| ${row.project} | ${row.cells.map((cell) => cell.text).join(" | ")} |`),
        "",
    ];

    lines.push(...failureSections(failedTests(summaries)));

    const errors = serverErrorSection(summaries);

    lines.push(...errors.lines);

    const facts = runFacts(summaries, incomplete);

    if (errors.sentence) {
        facts.splice(1, 0, errors.sentence);
    }

    if (skipped) {
        facts.push(`${plural(skipped, "test")} ${skipped === 1 ? "was" : "were"} skipped.`);
    }

    facts.push(`These results are for commit \`${shortSha}\`.`);

    lines.push(facts.join(" "), "");
    lines.push(...details(summaries));

    lines.push(
        failed
            ? `📦 Reports, screenshots, videos and traces for the failed tests are available in the [run artifacts](${runUrl}#artifacts).`
            : `📦 Logs for every shard are available in the [workflow run](${runUrl}).`,
    );

    return lines;
}

function untestedComment() {
    return [
        "## Playwright Results · Not Run on the Latest Commit",
        "",
        `The latest commit (\`${shortSha}\`) has not been tested, because the pull request does not have the **Need Playwright Testing** label. Add the label to run the suites; earlier results were removed because they no longer match the code.`,
    ];
}

const lines = env.MODE === "untested" ? untestedComment() : resultsComment(readSummaries(env.SUMMARY_DIR));
const markdown = `${MARKER}\n${lines.join("\n")}\n`;

if (env.GITHUB_STEP_SUMMARY) {
    appendFileSync(env.GITHUB_STEP_SUMMARY, markdown);
}

if (env.OUTPUT_DIR) {
    mkdirSync(env.OUTPUT_DIR, { recursive: true });

    writeFileSync(join(env.OUTPUT_DIR, "comment.md"), markdown);
    writeFileSync(
        join(env.OUTPUT_DIR, "pr.json"),
        JSON.stringify({ number: Number(env.PR_NUMBER), headSha: env.HEAD_SHA, mode: env.MODE }),
    );
}

console.log(markdown);

import { execFileSync } from "node:child_process";
import { clean, joinList, minutes, number, plural, publish, readJsonFiles, sentence, shortTime } from "../lib/report.mjs";

const MARKER = "<!-- bagisto-pest-results -->";

const GIT = "/usr/bin/git";

const MAX_FAILURES = 25;

const MAX_ADDED_TESTS = 30;

const MAX_UNCOVERED_FILES = 15;

const SLOWEST_TESTS = 5;

const env = process.env;

const phpVersions = (env.PHP_VERSIONS ?? "8.4,8.5").split(",");

let databases = (env.DATABASES ?? "").split(",").filter(Boolean);

const runUrl = env.RUN_URL ?? "";

const shortSha = (env.HEAD_SHA ?? "").slice(0, 7);

function engineOf(dbLabel) {
    return dbLabel.split(" ")[0];
}

function location(file) {
    const owned = file.match(/^packages\/Webkul\/([^/]+)\/tests\/(.+)$/);

    if (owned) {
        return { pkg: owned[1], path: owned[2] };
    }

    return { pkg: "Root", path: file.replace(/^tests\//, "") };
}

function testLabel(test, line = null) {
    const { pkg, path } = location(test.file);

    return `**${pkg}** · \`${path}${line ? `:${line}` : ""}\``;
}

function testKey(test) {
    return `${test.file}::${test.name}`;
}

function percent(part, whole) {
    return whole ? `${((part / whole) * 100).toFixed(1)}%` : "0.0%";
}

function jobLabel(job) {
    return `PHP ${job.php} with ${job.dbLabel}`;
}

function cellFor(jobs, php, dbLabel) {
    const job = jobs.find((candidate) => candidate.php === php && candidate.dbLabel === dbLabel && candidate.reported);

    if (!job) {
        return { reported: false, failed: 0, text: "⚠️ not reported" };
    }

    const passed = job.tests.filter((test) => test.status === "passed").length;
    const failed = job.tests.filter((test) => test.status === "failed").length;
    const skipped = job.tests.filter((test) => test.status === "skipped").length;
    const parts = [`${number(passed)} passed`];

    if (failed) {
        parts.push(`${number(failed)} failed`);
    }

    if (skipped) {
        parts.push(`${number(skipped)} skipped`);
    }

    return { reported: true, failed, text: `${failed ? "❌" : "✅"} ${parts.join(", ")}` };
}

function failedTests(jobs) {
    const failures = new Map();

    for (const job of jobs) {
        for (const test of job.tests) {
            if (test.status !== "failed") {
                continue;
            }

            const failure = failures.get(testKey(test)) ?? { ...test, jobs: [] };

            failure.jobs.push(job);
            failure.error ||= test.error;
            failure.line ??= test.line;
            failures.set(testKey(test), failure);
        }
    }

    return [...failures.values()];
}

function databasePhrase(labels) {
    if (labels.length === databases.length) {
        return "every database";
    }

    const engines = [...new Set(databases.map(engineOf))]
        .map((engine) => ({
            engine,
            all: databases.filter((label) => engineOf(label) === engine),
            hit: labels.filter((label) => engineOf(label) === engine),
        }))
        .filter((entry) => entry.hit.length);

    return joinList(
        engines.map(({ engine, all, hit }) => {
            if (hit.length === all.length) {
                return `every ${engine} version`;
            }

            const versions = hit.map((label) => label.slice(engine.length + 1));

            return `${engine} ${engines.length === 1 ? joinList(versions) : versions.join("/")}`;
        }),
    );
}

function whereFailed(failure, ranJobs) {
    if (failure.jobs.length === ranJobs) {
        return "every job";
    }

    const byDatabase = databases
        .map((dbLabel) => ({
            dbLabel,
            php: failure.jobs.filter((job) => job.dbLabel === dbLabel).map((job) => job.php).sort(),
        }))
        .filter((entry) => entry.php.length);

    if (byDatabase.every((entry) => entry.php.join() === byDatabase[0].php.join())) {
        return `${databasePhrase(byDatabase.map((entry) => entry.dbLabel))} under PHP ${joinList(byDatabase[0].php)}`;
    }

    return joinList(byDatabase.map((entry) => `${entry.dbLabel} under PHP ${joinList(entry.php)}`));
}

function failureLines(failures, ranJobs) {
    return failures.flatMap((failure) => {
        const error = failure.error ? ` with: "${sentence(clean(failure.error))}"` : ".";

        return [
            `- ${testLabel(failure, failure.line)}: ${sentence(clean(failure.name))}`,
            `  Failed on ${whereFailed(failure, ranJobs)}${error}`,
        ];
    });
}

function groupOf(failure, ranJobs) {
    if (failure.jobs.length === ranJobs) {
        return "every";
    }

    const engines = new Set(failure.jobs.map((job) => engineOf(job.dbLabel)));

    if (engines.size === 1) {
        return `engine:${[...engines][0]}`;
    }

    const versions = new Set(failure.jobs.map((job) => job.php));

    return versions.size === 1 ? `php:${[...versions][0]}` : "some";
}

function groupHeading(group) {
    if (group === "every") {
        return [
            "### Fails on Every Job",
            "These failures happen on every PHP version and database, so they most likely point to a real bug in the code or the test.",
        ];
    }

    const [kind, value] = group.split(":");

    if (kind === "engine") {
        return [
            `### Fails on ${value} Only`,
            `These failures happen only on ${value}, so look for SQL or behaviour that differs on that engine.`,
        ];
    }

    if (kind === "php") {
        return [
            `### Fails on PHP ${value} Only`,
            `These failures happen only on PHP ${value}, so look for behaviour that changed in that version.`,
        ];
    }

    return [
        "### Fails on Some Jobs Only",
        "These failures happen on only some jobs, so check them for flakiness before treating them as bugs.",
    ];
}

function failureSections(failures, ranJobs) {
    const groups = new Map();

    for (const failure of failures) {
        const group = groupOf(failure, ranJobs);

        groups.set(group, [...(groups.get(group) ?? []), failure]);
    }

    const order = [...groups.keys()].sort((a, b) => (a === "every" ? -1 : b === "every" ? 1 : a.localeCompare(b)));
    const lines = [];
    let shown = 0;

    for (const group of order) {
        const visible = groups.get(group).slice(0, Math.max(0, MAX_FAILURES - shown));

        if (!visible.length) {
            continue;
        }

        shown += visible.length;
        lines.push(...groupHeading(group), "", ...failureLines(visible, ranJobs), "");
    }

    if (failures.length > shown) {
        lines.push(`…and ${plural(failures.length - shown, "more failed test")}, listed in the [workflow run](${runUrl}).`, "");
    }

    return lines;
}

function lineRanges(lines) {
    const ranges = [];

    for (const line of lines) {
        const last = ranges[ranges.length - 1];

        if (last && line === last[1] + 1) {
            last[1] = line;
        } else {
            ranges.push([line, line]);
        }
    }

    return ranges.map(([start, end]) => (start === end ? `${start}` : `${start}–${end}`));
}

function coverageSection(job) {

    if (!job) {
        return [
            "### Coverage",
            `Coverage was not measured, because the coverage job (${env.COVERAGE_JOB ?? "PHP 8.5 with MySQL 8.4"}) did not report it.`,
            "",
        ];
    }

    const { statements, covered, changed } = job.coverage;
    const lines = [
        "### Coverage",
        `Coverage is ${percent(covered, statements)} (${number(covered)} of ${number(statements)} statements) across \`packages/Webkul/*/src\` and \`app\`, measured on ${jobLabel(job)}.`,
    ];

    if (changed && !changed.total) {
        lines.push("The PR changed no executable lines in that code.");
    } else if (changed) {
        lines.push(
            `The PR changed ${plural(changed.total, "executable line")}, and its tests cover ${number(changed.covered)} of them (${percent(changed.covered, changed.total)}).`,
        );

        if (changed.uncovered.length) {
            lines.push("", "These changed lines are not covered by any test:", "");
            lines.push(
                ...changed.uncovered
                    .slice(0, MAX_UNCOVERED_FILES)
                    .map(({ file, lines: missed }) => `- \`${file}\`: ${missed.length === 1 ? "line" : "lines"} ${joinList(lineRanges(missed))}.`),
            );

            if (changed.uncovered.length > MAX_UNCOVERED_FILES) {
                lines.push(`- …and ${plural(changed.uncovered.length - MAX_UNCOVERED_FILES, "more file")}.`);
            }
        }
    }

    lines.push("");

    return lines;
}

function testTitles(source) {
    const titles = new Set();

    for (const [, kind, , title] of source.matchAll(/\b(it|test)\(\s*(['"])((?:\\.|(?!\2)[^\\])*)\2/g)) {
        titles.add(`${kind === "it" ? "it " : ""}${title.replace(/\\(['"\\])/g, "$1")}`);
    }

    return titles;
}

function gitShow(revision, path) {
    try {
        return execFileSync(GIT, ["show", `${revision}:${path}`], { encoding: "utf8", stdio: ["ignore", "pipe", "ignore"] });
    } catch {
        return "";
    }
}

function addedTests() {
    if (!env.BASE_SHA) {
        return [];
    }

    let files;

    try {
        files = execFileSync(GIT, ["diff", "--name-only", "--diff-filter=AM", env.BASE_SHA, "HEAD", "--", "*Test.php"], {
            encoding: "utf8",
        })
            .split("\n")
            .filter((path) => /(^|\/)tests\//.test(path));
    } catch {
        return [];
    }

    return files.flatMap((file) => {
        const before = testTitles(gitShow(env.BASE_SHA, file));

        return [...testTitles(gitShow("HEAD", file))].filter((title) => !before.has(title)).map((name) => ({ file, name }));
    });
}

function slowestTests(jobs) {
    const slowest = new Map();

    for (const job of jobs) {
        for (const test of job.tests) {
            if ((slowest.get(testKey(test))?.time ?? -1) < test.time) {
                slowest.set(testKey(test), test);
            }
        }
    }

    return [...slowest.values()].sort((a, b) => b.time - a.time).slice(0, SLOWEST_TESTS);
}

function packageRows(jobs, coverageJob) {
    const packages = new Map();
    const coverage = coverageJob?.coverage?.packages ?? {};

    for (const job of jobs) {
        for (const test of job.tests) {
            const { pkg } = location(test.file);
            const entry = packages.get(pkg) ?? { tests: new Set(), time: 0 };

            entry.tests.add(testKey(test));
            entry.time += test.time / jobs.length;
            packages.set(pkg, entry);
        }
    }

    return [...packages]
        .sort((a, b) => b[1].tests.size - a[1].tests.size)
        .map(([pkg, entry]) => {
            const measured = coverage[pkg];
            const percentage = measured ? percent(measured.covered, measured.statements) : "–";

            return `| ${pkg} | ${number(entry.tests.size)} | ${percentage} | ${shortTime(entry.time)} |`;
        });
}

function details(jobs, coverageJob) {
    const lines = [];
    const added = addedTests();

    if (added.length) {
        lines.push(`### Tests Added in This PR (${number(added.length)})`);
        lines.push(...added.slice(0, MAX_ADDED_TESTS).map((test) => `- ${testLabel(test)}: ${sentence(clean(test.name))}`));

        if (added.length > MAX_ADDED_TESTS) {
            lines.push(`- …and ${plural(added.length - MAX_ADDED_TESTS, "more test")}.`);
        }

        lines.push("");
    }

    const slowest = slowestTests(jobs);

    if (slowest.length) {
        lines.push("### Slowest Tests", "| Test | Time |", "|---|---|");
        lines.push(
            ...slowest.map((test) => `| ${testLabel(test)}: ${sentence(clean(test.name)).replace(/\|/g, "\\|")} | ${shortTime(test.time)} |`),
        );
        lines.push("");
    }

    const rows = packageRows(jobs, coverageJob);

    if (rows.length) {
        lines.push("### Packages", "| Package | Tests | Coverage | Test Time |", "|---|---|---|---|", ...rows, "");
    }

    return lines.length ? ["<details>", "<summary>Run Details</summary>", "", ...lines, "</details>", ""] : [];
}

function resultsComment(summaries) {
    const heading = `## Pest Results · Run #${env.RUN_NUMBER}`;
    const reported = summaries.filter((summary) => summary.role !== "coverage" && summary.reported);
    const coverageJob = summaries.find((summary) => summary.role === "coverage" && summary.coverage);

    databases = [...new Set([...databases, ...reported.map((job) => job.dbLabel)])];

    if (!reported.length) {
        return [
            `${heading} · No Results Reported`,
            "",
            `None of the jobs reported results. The logs are available in the [workflow run](${runUrl}).`,
        ];
    }

    const rows = databases.map((dbLabel) => ({
        dbLabel,
        cells: phpVersions.map((php) => cellFor(reported, php, dbLabel)),
    }));

    const executed = new Set();

    for (const job of reported) {
        for (const test of job.tests) {
            if (test.status !== "skipped") {
                executed.add(testKey(test));
            }
        }
    }

    const failures = failedTests(reported);
    const incomplete = rows.some((row) => row.cells.some((cell) => !cell.reported));

    let title = `All ${plural(executed.size, "Test")} Passed`;

    if (failures.length) {
        title = `${number(failures.length)} of ${plural(executed.size, "Test")} Failed`;
    } else if (incomplete) {
        title = `Incomplete Run · ${plural(executed.size, "Test")} Passed`;
    }

    const lines = [
        `${heading} · ${title}`,
        "",
        `| Database | ${phpVersions.map((php) => `PHP ${php}`).join(" | ")} |`,
        `|---|${phpVersions.map(() => "---").join("|")}|`,
        ...rows.map((row) => `| ${row.dbLabel} | ${row.cells.map((cell) => cell.text).join(" | ")} |`),
        "",
        ...failureSections(failures, reported.length),
        ...coverageSection(coverageJob),
    ];

    const facts = [];
    const timed = reported.filter((job) => job.duration);

    if (timed.length) {
        const slowest = timed.reduce((longest, job) => (job.duration > longest.duration ? job : longest));

        facts.push(`The slowest job was ${jobLabel(slowest)}, at ${minutes(slowest.duration)}.`);
    }

    if (incomplete) {
        facts.push("Some jobs did not report, so these results may be incomplete.");
    }

    facts.push(`These results are for commit \`${shortSha}\`.`);

    lines.push(facts.join(" "), "", ...details(reported, coverageJob));
    lines.push(`📦 Logs for every job are available in the [workflow run](${runUrl}).`);

    return lines;
}

publish(MARKER, resultsComment(readJsonFiles(env.SUMMARY_DIR)), env);

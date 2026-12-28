import { appendFileSync, existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from "node:fs";
import { join } from "node:path";

export function number(value) {
    return value.toLocaleString("en-US");
}

export function plural(count, word, many = `${word}s`) {
    return `${number(count)} ${count === 1 ? word : many}`;
}

export function minutes(milliseconds) {
    const rounded = Math.round(milliseconds / 60000);

    return rounded < 1 ? "less than a minute" : plural(rounded, "minute");
}

export function shortTime(milliseconds) {
    if (milliseconds < 10000) {
        return `${(milliseconds / 1000).toFixed(1)} s`;
    }

    const seconds = Math.round(milliseconds / 1000);

    if (seconds < 60) {
        return `${seconds} s`;
    }

    return seconds % 60 ? `${Math.floor(seconds / 60)} m ${seconds % 60} s` : `${seconds / 60} m`;
}

export function joinList(items) {
    return items.length < 2 ? items.join("") : `${items.slice(0, -1).join(", ")} and ${items[items.length - 1]}`;
}

export function clean(text, limit = 200) {
    const flat = String(text)
        .replace(/\s+/g, " ")
        .replace(/`/g, "'")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/@/g, "@\u200b")
        .trim();

    return flat.length > limit ? `${flat.slice(0, limit - 1)}…` : flat;
}

export function sentence(text) {
    return /[.!?…]$/.test(text) ? text : `${text}.`;
}

export function readJsonFiles(directory) {
    if (!directory || !existsSync(directory)) {
        return [];
    }

    return readdirSync(directory).flatMap((name) => {
        const path = join(directory, name);

        if (statSync(path).isDirectory()) {
            return readJsonFiles(path);
        }

        return name.endsWith(".json") ? [JSON.parse(readFileSync(path, "utf8"))] : [];
    });
}

export function publish(marker, lines, env) {
    const markdown = `${marker}\n${lines.join("\n")}\n`;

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
}

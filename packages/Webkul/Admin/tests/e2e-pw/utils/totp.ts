import { createHmac } from "crypto";

const BASE32_ALPHABET = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";

const STEP_SECONDS = 30;

const CODE_DIGITS = 6;

function decodeBase32(secret: string): Buffer {
    let bits = "";

    for (const character of secret.replaceAll("=", "").toUpperCase()) {
        const value = BASE32_ALPHABET.indexOf(character);

        if (value < 0) {
            throw new Error(`"${character}" is not a base32 character`);
        }

        bits += value.toString(2).padStart(5, "0");
    }

    const bytes: number[] = [];

    for (let index = 0; index + 8 <= bits.length; index += 8) {
        bytes.push(Number.parseInt(bits.slice(index, index + 8), 2));
    }

    return Buffer.from(bytes);
}

export function secretFromOtpauthUrl(otpauthUrl: string): string {
    const secret = new URL(otpauthUrl).searchParams.get("secret");

    if (!secret) {
        throw new Error(`No secret in "${otpauthUrl}"`);
    }

    return secret;
}

export function totpCode(secret: string, stepsAhead = 0): string {
    const step = Math.floor(Date.now() / 1000 / STEP_SECONDS) + stepsAhead;

    const counter = Buffer.alloc(8);

    counter.writeBigUInt64BE(BigInt(step));

    const digest = createHmac("sha1", decodeBase32(secret))
        .update(counter)
        .digest();

    const offset = digest[digest.length - 1] & 0x0f;

    const truncated = digest.readUInt32BE(offset) & 0x7fffffff;

    return String(truncated % 10 ** CODE_DIGITS).padStart(CODE_DIGITS, "0");
}

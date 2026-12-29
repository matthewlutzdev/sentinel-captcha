// global crypto exists from Node 19; on 18 it comes from the module.
import { createHash, createPublicKey, verify as verifySignature, webcrypto } from "node:crypto";
const crypto = globalThis.crypto ?? webcrypto;
/**
 * Server-side verification for Node.js 18+. No dependencies.
 * The secret belongs on your server only; this module refuses to run in a browser.
 */
export class Sentinel {
  #secret; #api; #timeout; #failMode;
  constructor({ secret, apiUrl = "https://api.sentinelcaptcha.com", timeoutMs = 5000, failMode = "closed" }) {
    if (typeof window !== "undefined" && typeof document !== "undefined") throw new Error("Sentinel: never use the secret in a browser");
    if (!secret) throw new Error("Sentinel: secret is required");
    if (!/^https:\/\/|^http:\/\/(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(\/|$)/i.test(apiUrl)) throw new Error("Sentinel: apiUrl must start with https://");
    this.#secret = secret; this.#api = apiUrl.replace(/\/$/, ""); this.#timeout = timeoutMs; this.#failMode = failMode;
  }
  /**
   * @returns {Promise<import("./index.js").VerifyResult>} Never throws for a failed check or an outage; read `success`.
   */
  async verify(token, { action, hostname, minLevel, minScore, remoteIp } = {}) {
    if (typeof token !== "string" || !token) {
      // A missing token can mean Sentinel was down when the page loaded. Only our own probe can say so;
      // the visitor's word is not enough, or leaving the token out would bypass the check.
      if (this.#failMode === "open" && !(await this.#reachable())) return this.#outage();
      return { success: false, errors: ["missing-input-response"], unavailable: false };
    }
    const body = JSON.stringify({ secret: this.#secret, response: token, action, hostname, min_score: minScore, remoteip: remoteIp, idempotency_key: crypto.randomUUID() });
    for (let attempt = 0; attempt < 2; attempt++) {
      try {
        const r = await fetch(`${this.#api}/v1/siteverify`, { method: "POST", headers: { "content-type": "application/json" }, body, signal: AbortSignal.timeout(this.#timeout) });
        if (r.status >= 500) continue;
        const j = await r.json(), errors = j["error-codes"] ?? [];
        if (j.success && !j.agent && minLevel && j.level < minLevel) return { ...j, success: false, errors: ["level-too-low"], unavailable: false };
        return { ...j, errors, unavailable: false };
      } catch { /* network error or timeout: retry once; the idempotency key makes that safe */ }
    }
    return this.#outage();
  }
  /** Tells Sentinel that a visitor it let through turned out to be abusive. Works for a day after the check. Never throws. */
  async report(token) {
    try {
      const r = await fetch(`${this.#api}/v1/feedback`, { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify({ secret: this.#secret, response: token, outcome: "abuse" }), signal: AbortSignal.timeout(this.#timeout) });
      return r.ok && (await r.json()).accepted === true;
    } catch { return false; }
  }
  #outage() { const open = this.#failMode === "open"; return { success: open, degraded: open, errors: ["service-unavailable"], unavailable: true }; }
  async #reachable() { try { return (await fetch(`${this.#api}/healthz`, { signal: AbortSignal.timeout(this.#timeout) })).ok; } catch { return false; } }
}

const solved = (id, count, bits, answers) => Array.isArray(answers) && answers.length === count && Number.isInteger(bits) && bits >= 1 && bits <= 31 && answers.every((n, i) => Number.isInteger(n) && n >= 0 && createHash("sha256").update(`${id}.${i}.${n}`).digest().readUInt32BE(0) >>> (32 - bits) === 0);
/**
 * Checks a proof from siteverify without contacting Sentinel: our signature, and every piece of work again.
 * Get nodeKey once, from a source you trust (`node` in /ledger/v1/info), and keep it. The key inside the
 * proof only says who claims to have signed it.
 * A valid proof shows the work was done and nothing was changed since. It does not show that a person was there.
 * @returns {import("./index.js").ProofResult} Never throws.
 */
export function verifyProof(proof, { nodeKey, site } = {}) {
  const no = (reason) => ({ valid: false, reason });
  try {
    const parts = String(proof).split("."), [h, b, s] = parts, read = (x) => JSON.parse(Buffer.from(x, "base64url").toString());
    if (!nodeKey) return no("nodeKey is required");
    if (parts.length !== 3 || parts.some((x) => Buffer.from(x, "base64url").toString("base64url") !== x)) return no("malformed");
    if (read(h).alg !== "EdDSA" || !verifySignature(null, Buffer.from(`${h}.${b}`), createPublicKey({ key: { kty: "OKP", crv: "Ed25519", x: nodeKey }, format: "jwk" }), Buffer.from(s, "base64url"))) return no("signature");
    const t = read(b), p = t.packet;
    if (t.v !== 1) return no("unknown version");
    if (site !== undefined && t.site !== site) return no("another site");
    if (!solved(p.id, 16, p.bits, p.answers)) return no("work");
    // Proofs from before 2027 also held a sealed report.
    if (p.flags !== undefined && !solved(`${p.id}:${p.flags}:${p.interactions ?? ""}`, 8, 9, p.seal)) return no("seal");
    if ((t.level > 1 && !p.extra) || (p.extra && !solved(p.extra.id, 16, p.extra.bits, p.extra.answers))) return no("extra work");
    if (t.work !== 16 * 2 ** p.bits + (p.flags === undefined ? 0 : 4096) + (p.extra ? 16 * 2 ** p.extra.bits : 0)) return no("work total");
    return { valid: true, receipt: createHash("sha256").update(proof).digest("hex"), statement: t };
  } catch { return no("malformed"); }
}

export type VerifyResult = {
  success: boolean;
  /** Error codes; empty on success. */
  errors: string[];
  /** True when Sentinel could not be reached and failMode decided the outcome. */
  unavailable: boolean;
  /** True when the check passed without full replay protection because a dependency was down. */
  degraded?: boolean;
  challenge_ts?: string; hostname?: string; action?: string | null; cdata?: string | null;
  /** 0 for one of your own bots, see agent. */
  level?: 0 | 1 | 2 | 3;
  /** 0 to 100 in steps of ten, higher is better. Null for one of your own bots. */
  score?: number | null;
  risk?: { band: "low" | "elevated" | "high" };
  /** Present when this was a bot you gave a key to, not a visitor. */
  agent?: { name: string };
  /** Present when remoteIp was given: whether the visitor solved the check from the same network. */
  same_network?: boolean;
  /** Average number of hashes the visitor's device had to do. */
  work?: number;
  /** Sentinel's signed statement about this check. Keep it to show later what was verified; check it with verifyProof. */
  proof?: string;
  /** The SHA-256 of proof. Look this up at /ledger/v1/receipts/:receipt. */
  receipt?: string;
};
export class Sentinel {
  constructor(options: { secret: string; apiUrl?: string; timeoutMs?: number; failMode?: "closed" | "open" });
  verify(token: unknown, expect?: { action?: string; hostname?: string; minLevel?: 1 | 2 | 3; minScore?: number; remoteIp?: string }): Promise<VerifyResult>;
  /** Report that a visitor who passed was abusive. Resolves to whether the report counted. */
  report(token: string): Promise<boolean>;
}
export type ProofResult = { valid: false; reason: string } | { valid: true; receipt: string; statement: { v: 1; site: string; host: string; action: string | null; issued: number; level: 1 | 2 | 3; work: number; packet: { id: string; bits: number; answers: number[]; extra?: { id: string; bits: number; answers: number[] } } } };
/** Checks a proof without contacting Sentinel. It shows the work was done and nothing changed, not that a person was there. */
export function verifyProof(proof: string, expect: { nodeKey: string; site?: string }): ProofResult;

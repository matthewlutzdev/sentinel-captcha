import type { DefineComponent } from "vue";
export type SentinelProps = { sitekey: string; action?: string; cdata?: string; size?: string; trigger?: string; language?: string; width?: string | number; radius?: number; height?: number; align?: string; hint?: string; fullpage?: string; label?: string; look?: string; apiUrl?: string; modelValue?: string };
/** <Sentinel sitekey="…" action="signup" v-model="token" /> Events: verify, expire, error, interactive. */
export declare const Sentinel: DefineComponent<SentinelProps>;
export declare function loadSentinel(apiUrl?: string): Promise<unknown>;

export type SentinelOptions = { sitekey: string; action?: string; cdata?: string; callback?: (token: string) => void; expiredCallback?: () => void; errorCallback?: (code: string) => void; [option: string]: unknown };
/** Svelte action: <div use:sentinel={{ sitekey, action: "signup", callback: (t) => (token = t) }} /> */
export declare function sentinel(node: HTMLElement, options: SentinelOptions & { apiUrl?: string }): { destroy(): void };
export declare function loadSentinel(apiUrl?: string): Promise<unknown>;

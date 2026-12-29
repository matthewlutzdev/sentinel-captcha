export type SentinelOptions = {
    sitekey: string;
    /** Names what is being protected, e.g. "signup". Check it again on your server. */
    action?: string;
    /** Where the design comes from. dashboard: from your saved design, so changes there need no new code. code: only from these options. Standard is dashboard, unless a design option is set here. */
    look?: "dashboard" | "code";
    /** Up to 255 characters returned unchanged by siteverify. */
    cdata?: string;
    size?: "normal" | "compact" | "flexible" | "invisible";
    /** Covers the page until the visitor passes: "always", or only while the site's attack mode is on. Shown once per tab every 30 minutes. */
    fullpage?: "always" | "attack";
    /** Track height in pixels, 40 to 60. Standard is 44. */
    height?: number;
    /** Where the slider sits when its container is wider. */
    align?: "start" | "center" | "end";
    /** Replaces the words in the track, up to 40 characters. */
    hint?: string;
    /** Pixels (320 or "320px") or a percentage ("100%"). Never wider than its container, never narrower than 200 px. Overrides size. */
    width?: number | string;
    /** auto: do the background work when nearly visible, so sliding answers at once. click: contact Sentinel only once touched. manual: wait for execute(). */
    trigger?: "auto" | "click" | "manual";
    /** BCP 47 tag, or "auto" to follow the page and browser. */
    language?: string;
    /** Corner radius in pixels. */
    radius?: number;
    /** Replaces the slider's accessible name. */
    label?: string;
    /** Name of the hidden form field, or false for none. */
    fieldName?: string | false;
    /** Send a count (never positions or keys) of page interactions. Only turn on with a lawful basis such as consent. */
    interactionSignals?: boolean;
    callback?: (token: string) => void;
    expiredCallback?: () => void;
    errorCallback?: (code: string) => void;
};
export type SentinelApi = {
    render(target: string | HTMLElement, options: SentinelOptions): string;
    execute(id: string): Promise<string>;
    reset(id?: string): void;
    getResponse(id?: string): string | undefined;
    remove(id: string): void;
    ready(fn: () => void): void;
};
declare global {
    interface Window {
        sentinel?: SentinelApi;
    }
}

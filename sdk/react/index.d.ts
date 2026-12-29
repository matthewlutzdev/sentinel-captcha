import { type CSSProperties, type Ref } from "react";
import type { SentinelApi, SentinelOptions } from "./types.js";
/**
 * Loads the widget script once per page. If that fails it tries once more under a new address, because browsers and
 * networks can keep a failed download for hours.
 */
export declare function loadSentinel(apiUrl?: string): Promise<SentinelApi>;
export type SentinelHandle = {
    execute(): Promise<string>;
    reset(): void;
    getResponse(): string | undefined;
};
export type SentinelProps = Omit<SentinelOptions, "callback" | "expiredCallback" | "errorCallback"> & {
    apiUrl?: string;
    className?: string;
    style?: CSSProperties;
    ref?: Ref<SentinelHandle>;
    onVerify?: (token: string) => void;
    onExpire?: () => void;
    onError?: (code: string) => void;
};
export declare function Sentinel({ apiUrl, className, style, ref, onVerify, onExpire, onError, ...options }: SentinelProps): import("react").JSX.Element;

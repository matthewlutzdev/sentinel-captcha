"use client";
import { useEffect, useImperativeHandle, useRef, type CSSProperties, type Ref } from "react";
import type { SentinelApi, SentinelOptions } from "./types.js";

let loading: Promise<SentinelApi> | undefined;
/**
 * Loads the widget script once per page. If that fails it tries once more under a new address, because browsers and
 * networks can keep a failed download for hours.
 */
export function loadSentinel(apiUrl = "https://api.sentinelcaptcha.com"): Promise<SentinelApi> {
  if (typeof window === "undefined") return new Promise(() => {});
  if (window.sentinel) return Promise.resolve(window.sentinel);
  return (loading ??= new Promise((resolve, reject) => { const attempt = (again: string) => {
    const s = document.createElement("script");
    s.src = `${apiUrl}/v1/widget.js${again}`; s.async = true; s.dataset.render = "explicit"; s.dataset.api = apiUrl;
    s.onload = () => (window.sentinel ? resolve(window.sentinel) : reject(new Error("Sentinel did not initialise")));
    s.onerror = () => { s.remove(); if (!again) return void setTimeout(() => attempt(`?retry=${Date.now()}`), 400); loading = undefined; reject(new Error("Sentinel could not be loaded")); };
    document.head.append(s);
  }; attempt(""); }));
}
export type SentinelHandle = { execute(): Promise<string>; reset(): void; getResponse(): string | undefined };
export type SentinelProps = Omit<SentinelOptions, "callback" | "expiredCallback" | "errorCallback"> & {
  apiUrl?: string; className?: string; style?: CSSProperties; ref?: Ref<SentinelHandle>;
  onVerify?: (token: string) => void; onExpire?: () => void; onError?: (code: string) => void;
};
export function Sentinel({ apiUrl, className, style, ref, onVerify, onExpire, onError, ...options }: SentinelProps) {
  const host = useRef<HTMLDivElement>(null), id = useRef<string | undefined>(undefined);
  // Callbacks are read at call time, so passing new functions does not restart the check.
  const on = useRef({ onVerify, onExpire, onError });
  useEffect(() => { on.current = { onVerify, onExpire, onError }; });
  const key = JSON.stringify(options);
  useEffect(() => {
    let live = true, api: SentinelApi | undefined;
    loadSentinel(apiUrl).then((a) => {
      if (!live || !host.current) return;
      api = a;
      id.current = a.render(host.current, { ...(JSON.parse(key) as SentinelOptions), callback: (t) => on.current.onVerify?.(t), expiredCallback: () => on.current.onExpire?.(), errorCallback: (c) => on.current.onError?.(c) });
    }).catch(() => { if (live) on.current.onError?.("script-load-failed"); });
    return () => { live = false; if (id.current) api?.remove(id.current); id.current = undefined; };
  }, [key, apiUrl]);
  useImperativeHandle(ref, () => ({
    execute: async () => { const a = await loadSentinel(apiUrl); if (!id.current) throw new Error("Sentinel is not mounted"); return a.execute(id.current); },
    reset: () => { if (id.current) window.sentinel?.reset(id.current); },
    getResponse: () => (id.current ? window.sentinel?.getResponse(id.current) : undefined),
  }), [apiUrl]);
  return <div ref={host} className={className} style={style} />;
}

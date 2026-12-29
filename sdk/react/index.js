"use client";
import { jsx } from "react/jsx-runtime";
import { useEffect, useImperativeHandle, useRef } from "react";
let loading;
function loadSentinel(apiUrl = "https://api.sentinelcaptcha.com") {
  if (typeof window === "undefined") return new Promise(() => {
  });
  if (window.sentinel) return Promise.resolve(window.sentinel);
  return loading ??= new Promise((resolve, reject) => {
    const attempt = (again) => {
      const s = document.createElement("script");
      s.src = `${apiUrl}/v1/widget.js${again}`;
      s.async = true;
      s.dataset.render = "explicit";
      s.dataset.api = apiUrl;
      s.onload = () => window.sentinel ? resolve(window.sentinel) : reject(new Error("Sentinel did not initialise"));
      s.onerror = () => {
        s.remove();
        if (!again) return void setTimeout(() => attempt(`?retry=${Date.now()}`), 400);
        loading = void 0;
        reject(new Error("Sentinel could not be loaded"));
      };
      document.head.append(s);
    };
    attempt("");
  });
}
function Sentinel({ apiUrl, className, style, ref, onVerify, onExpire, onError, ...options }) {
  const host = useRef(null), id = useRef(void 0);
  const on = useRef({ onVerify, onExpire, onError });
  useEffect(() => {
    on.current = { onVerify, onExpire, onError };
  });
  const key = JSON.stringify(options);
  useEffect(() => {
    let live = true, api;
    loadSentinel(apiUrl).then((a) => {
      if (!live || !host.current) return;
      api = a;
      id.current = a.render(host.current, { ...JSON.parse(key), callback: (t) => on.current.onVerify?.(t), expiredCallback: () => on.current.onExpire?.(), errorCallback: (c) => on.current.onError?.(c) });
    }).catch(() => {
      if (live) on.current.onError?.("script-load-failed");
    });
    return () => {
      live = false;
      if (id.current) api?.remove(id.current);
      id.current = void 0;
    };
  }, [key, apiUrl]);
  useImperativeHandle(ref, () => ({
    execute: async () => {
      const a = await loadSentinel(apiUrl);
      if (!id.current) throw new Error("Sentinel is not mounted");
      return a.execute(id.current);
    },
    reset: () => {
      if (id.current) window.sentinel?.reset(id.current);
    },
    getResponse: () => id.current ? window.sentinel?.getResponse(id.current) : void 0
  }), [apiUrl]);
  return /* @__PURE__ */ jsx("div", { ref: host, className, style });
}
export {
  Sentinel,
  loadSentinel
};

let loading;
export function loadSentinel(apiUrl = "https://api.sentinelcaptcha.com") {
  if (window.sentinel) return Promise.resolve(window.sentinel);
  return (loading ??= new Promise((resolve, reject) => { const attempt = (again) => {
    const s = document.createElement("script");
    Object.assign(s, { src: `${apiUrl}/v1/widget.js${again}`, async: true, onload: () => resolve(window.sentinel), onerror: () => { s.remove(); if (!again) return void setTimeout(() => attempt(`?retry=${Date.now()}`), 400); loading = undefined; reject(new Error("Sentinel could not be loaded")); } });
    s.dataset.render = "explicit"; s.dataset.api = apiUrl; document.head.append(s);
  }; attempt(""); })); // tries twice: a failed download can stay in a cache for hours
}
/** Svelte action: <div use:sentinel={{ sitekey, action: "signup", callback: (t) => (token = t) }} /> */
export function sentinel(node, { apiUrl, ...options }) {
  let id, api, live = true;
  loadSentinel(apiUrl).then((a) => { if (live) { api = a; id = a.render(node, options); } }, () => options.errorCallback?.("script-load-failed"));
  return { destroy() { live = false; if (id) api.remove(id); } };
}

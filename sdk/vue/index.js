import { defineComponent, h, onBeforeUnmount, onMounted, ref } from "vue";
let loading;
export function loadSentinel(apiUrl = "https://api.sentinelcaptcha.com") {
  if (window.sentinel) return Promise.resolve(window.sentinel);
  return (loading ??= new Promise((resolve, reject) => { const attempt = (again) => {
    const s = document.createElement("script");
    Object.assign(s, { src: `${apiUrl}/v1/widget.js${again}`, async: true, onload: () => resolve(window.sentinel), onerror: () => { s.remove(); if (!again) return void setTimeout(() => attempt(`?retry=${Date.now()}`), 400); loading = undefined; reject(new Error("Sentinel could not be loaded")); } });
    s.dataset.render = "explicit"; s.dataset.api = apiUrl; document.head.append(s);
  }; attempt(""); })); // tries twice: a failed download can stay in a cache for hours
}
/** <Sentinel sitekey="sk_…" action="signup" v-model="token" /> */
export const Sentinel = defineComponent({
  name: "Sentinel",
  props: { sitekey: { type: String, required: true }, action: String, cdata: String, size: String, trigger: String, language: String, width: [String, Number], radius: Number, height: Number, align: String, hint: String, fullpage: String, label: String, look: String, apiUrl: String, modelValue: String },
  emits: ["update:modelValue", "verify", "expire", "error", "interactive"],
  setup(props, { emit, expose }) {
    const el = ref(); let id, api, live = true;
    onMounted(async () => {
      try { api = await loadSentinel(props.apiUrl); } catch { if (live) emit("error", "script-load-failed"); return; }
      if (!live) return;
      const { apiUrl, modelValue, ...o } = props;
      id = api.render(el.value, { ...o, callback: (t) => { emit("update:modelValue", t); emit("verify", t); }, expiredCallback: () => { emit("update:modelValue", ""); emit("expire"); }, errorCallback: (c) => emit("error", c)});
    });
    onBeforeUnmount(() => { live = false; if (id) api.remove(id); });
    expose({ execute: () => api.execute(id), reset: () => api.reset(id) });
    return () => h("div", { ref: el });
  },
});

# Vue: the slider in your page

**Captcha.vue, a new file next to your form component.** Paste all of it into the new file.

```vue
<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
const props = defineProps({ action: { type: String, default: "signup" } });
const emit = defineEmits(["verify"]);
const box = ref(null);
let id;
const API = "https://api.sentinelcaptcha.com", SITE_KEY = "YOUR_SITE_KEY";
let loading;
function load() {
  return (loading ??= new Promise((ok, fail) => {
    if (window.sentinel) return ok(window.sentinel);
    const s = document.createElement("script");
    s.src = API + "/v1/widget.js"; s.async = true; s.dataset.render = "explicit";
    s.onload = () => ok(window.sentinel); s.onerror = fail;
    document.head.append(s);
  }));
}
onMounted(async () => {
  const s = await load();
  id = s.render(box.value, { sitekey: SITE_KEY, action: props.action, callback: (t) => emit("verify", t) });
});
onBeforeUnmount(() => id && window.sentinel.remove(id));
</script>

<template><div ref="box"></div></template>
```

**In your form, just above the submit button, after importing Captcha from "./Captcha.vue"**

```vue
<Captcha action="signup" />
```

# Svelte: the slider in your page

**Captcha.svelte, a new file next to your form component.** Paste all of it into the new file.

```svelte
<script>
import { onMount } from "svelte";
export let action = "signup";
let box;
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
onMount(() => {
  let id;
  load().then((s) => { id = s.render(box, { sitekey: SITE_KEY, action }); });
  return () => id && window.sentinel.remove(id);
});
</script>

<div bind:this={box}></div>
```

**In your form, just above the submit button, after importing Captcha from "./Captcha.svelte"**

```svelte
<Captcha action="signup" />
```

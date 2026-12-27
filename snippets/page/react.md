# React: the slider in your page

**Captcha.jsx, a new file next to your form component.** Paste all of it into the new file. In Next.js, keep the first line.

```tsx
"use client";
import { useEffect, useRef } from "react";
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

export function Captcha({ action = "signup", onVerify }) {
  const box = useRef(null);
  useEffect(() => {
    let live = true, id;
    load().then((s) => { if (live) id = s.render(box.current, { sitekey: SITE_KEY, action, callback: onVerify }); });
    return () => { live = false; if (id) window.sentinel.remove(id); };
  }, [action]);
  return <div ref={box} />;
}
```

**In your form, just above the submit button, after importing Captcha from "./Captcha"**

```tsx
<form action="/signup" method="post">
  {/* your fields */}
  <Captcha action="signup" />
  <button>Send</button>
</form>
```

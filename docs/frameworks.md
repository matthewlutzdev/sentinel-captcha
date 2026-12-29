# Framework guides

> The easiest way is the [copy-and-paste code](https://sentinelcaptcha.com/developers), which needs nothing else. If you prefer a ready-made component, copy its folder from `sdk/` in our [public repository](https://github.com/matthewlutzdev/sentinel-captcha) into your project. **None of them are on npm, PyPI, Packagist or crates.io.** A package there with a similar name isn’t ours, so don’t install one.

## React

Copy `sdk/react` into your project as `sentinel`, next to this file.

```tsx
import { useRef, useState } from "react";
import { Sentinel, type SentinelHandle } from "./sentinel";

export function Contact() {
  const widget = useRef<SentinelHandle>(null);
  const [token, setToken] = useState("");

  async function submit(form: FormData) {
    const res = await fetch("/api/contact", { method: "POST", body: form });
    if (!res.ok) widget.current?.reset(); // tokens work once
  }

  return (
    <form action={submit}>
      <textarea name="message" required />
      <Sentinel ref={widget} sitekey="YOUR_SITE_KEY" action="contact"
        onVerify={setToken} onExpire={() => setToken("")} />
      <button disabled={!token}>Send</button>
    </form>
  );
}
```

## Next.js

Use the React component in a client component. Verify in a server action or route handler, and keep `SENTINEL_SECRET` without the `NEXT_PUBLIC_` prefix. Copy `sdk/node` into your project as `sentinel-server`, next to this file.

```tsx
"use server";
import { Sentinel } from "./sentinel-server/index.js";

const sentinel = new Sentinel({ secret: process.env.SENTINEL_SECRET! });

export async function send(form: FormData) {
  const check = await sentinel.verify(form.get("sentinel-response"), { action: "contact" });
  if (!check.success) return { error: "Please verify and try again." };
}
```

## Vue

Copy `sdk/vue` into your project as `sentinel`, next to this file.

```vue
<script setup>
import { ref } from "vue";
import { Sentinel } from "./sentinel/index.js";
const token = ref("");
</script>

<template>
  <form method="post">
    <Sentinel sitekey="YOUR_SITE_KEY" action="contact" v-model="token" />
    <button :disabled="!token">Send</button>
  </form>
</template>
```

## Svelte

Copy `sdk/svelte` into your project as `sentinel`, next to this file.

```svelte
<script>
  import { sentinel } from "./sentinel/index.js";
  let token = "";
</script>

<div use:sentinel={{ sitekey: "YOUR_SITE_KEY", action: "contact", callback: (t) => (token = t) }}></div>
```

## WordPress

No code needed. [Install the plugin](wordpress.md).

## Wix, Squarespace, GoDaddy and Shopify

These builders handle their own forms and give you no place to check the result, so Sentinel can't protect those forms. A slider without that check would only be decoration. It works on them only for a form that sends to a server or function of your own.

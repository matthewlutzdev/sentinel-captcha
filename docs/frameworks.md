# Framework guides

> The easiest way is the [copy-and-paste code](https://sentinelcaptcha.com/developers), which needs no package. The packages below are in our [public repository](https://github.com/deafbi/sentinel-captcha) under `sdk/` and haven't been published to npm, PyPI, Packagist or crates.io yet, so for now they install from a local path.

## React

```tsx
import { useRef, useState } from "react";
import { Sentinel, type SentinelHandle } from "@sentinel/react";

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

Use the React component in a client component. Verify in a server action or route handler, and keep `SENTINEL_SECRET` without the `NEXT_PUBLIC_` prefix.

```tsx
"use server";
import { Sentinel } from "@sentinel/node";

const sentinel = new Sentinel({ secret: process.env.SENTINEL_SECRET! });

export async function send(form: FormData) {
  const check = await sentinel.verify(form.get("sentinel-response"), { action: "contact" });
  if (!check.success) return { error: "Please verify and try again." };
}
```

## Vue

```vue
<script setup>
import { ref } from "vue";
import { Sentinel } from "@sentinel/vue";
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

```svelte
<script>
  import { sentinel } from "@sentinel/svelte";
  let token = "";
</script>

<div use:sentinel={{ sitekey: "YOUR_SITE_KEY", action: "contact", callback: (t) => (token = t) }}></div>
```

## WordPress

No code needed.

1. [Download the plugin](https://sentinelcaptcha.com/sentinel-wordpress.zip).
2. In WordPress open **Plugins** → **Add New** → **Upload Plugin**, choose the file, then **Install Now** and **Activate**.
3. Open **Settings** → **Sentinel** and paste your site key and secret from the **Install** page of your dashboard. Save.

It protects sign-in, registration, lost-password and comment forms, and every **Contact Form 7** form. Open your contact page in a private window and send yourself a message to try it.

Other form plugins, such as WPForms, Gravity Forms and Elementor Forms, aren't checked yet. `[sentinel action="contact"]` shows the slider in any form, but only protects it if that form's handler also calls `sentinel_verify_check( 'contact' )`.

Keep the secret out of the database by defining it in `wp-config.php`:

```php
define( 'SENTINEL_SITE_KEY', 'sk_…' );
define( 'SENTINEL_SECRET', 'ss_…' );
```

If you lock yourself out of sign-in, rename the plugin's folder to turn it off.

## Wix, Squarespace, GoDaddy and Shopify

These builders handle their own forms and give you no place to check the result, so Sentinel can't protect those forms. A slider without that check would only be decoration. It works on them only for a form that sends to a server or function of your own.

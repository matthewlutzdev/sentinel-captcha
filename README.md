<a href="https://sentinelcaptcha.com"><img src="https://raw.githubusercontent.com/matthewlutzdev/sentinel-captcha/main/images/npm.png" width="100%" alt="Sentinel. A CAPTCHA with no puzzles. Next to it, the slider in green with a tick, saying Nice to meet you."></a>

# sentinel-captcha

**A free CAPTCHA with one slide and no puzzles.** Your visitor slides once, and your server checks the result with one call.

[Try it](https://sentinelcaptcha.com/demo) · [Get a free key](https://sentinelcaptcha.com/signup) · [Docs](https://sentinelcaptcha.com/docs) · [Code](https://github.com/matthewlutzdev/sentinel-captcha)

```bash
npm install sentinel-captcha
```

<p align="center"><img src="https://raw.githubusercontent.com/matthewlutzdev/sentinel-captcha/main/images/slide.gif" width="460" alt="The slider: the circle is dragged to the right, the track turns green and says Verified."></p>

## 1. Show the slider

**React**

```jsx
import { useState } from "react";
import { Sentinel } from "sentinel-captcha/react";

export function SignUp() {
  const [token, setToken] = useState("");
  return (
    <form action="/signup" method="post">
      <input name="email" type="email" required />
      <Sentinel sitekey="YOUR_SITE_KEY" action="signup" onVerify={setToken} onExpire={() => setToken("")} />
      <input type="hidden" name="token" value={token} />
      <button disabled={!token}>Sign up</button>
    </form>
  );
}
```

**Vue**

```vue
<script setup>
import { ref } from "vue";
import { Sentinel } from "sentinel-captcha/vue";
const token = ref("");
</script>

<template>
  <Sentinel sitekey="YOUR_SITE_KEY" action="signup" v-model="token" />
</template>
```

**Svelte**

```svelte
<script>
  import { sentinel } from "sentinel-captcha/svelte";
  let token = "";
</script>

<div use:sentinel={{ sitekey: "YOUR_SITE_KEY", action: "signup", callback: (t) => (token = t) }} />
```

## 2. Check it on your server

This step is what protects the form. Without it, a bot can post to your form and never open the page.

```js
import { Sentinel } from "sentinel-captcha";

const sentinel = new Sentinel({ secret: process.env.SENTINEL_SECRET });

const check = await sentinel.verify(token, { action: "signup" });
if (!check.success) throw new Error("Please slide to verify and try again.");
```

Keep the secret on your server. A token works once.

## Which of your forms can a bot fill in?

This looks through your code and lists the forms nothing protects. It works with any CAPTCHA, needs no account, and nothing leaves your computer.

```bash
npx sentinel-captcha
```

## What’s inside

| Import | What it is |
|---|---|
| `sentinel-captcha` | The check for your server, for Node.js 20 or newer |
| `sentinel-captcha/react` | A component for React 19 |
| `sentinel-captcha/vue` | A component for Vue 3 |
| `sentinel-captcha/svelte` | An action for Svelte |

It has no dependencies of its own, and it includes types. For PHP, Python, Go, Rust, WordPress and more, see the [docs](https://sentinelcaptcha.com/docs).

## What it can’t do

No CAPTCHA stops every bot, and passing doesn’t prove that someone is human. We ran 13 kinds of bot through the slider, and 2 still pass. Those are our own tests, not an independent audit. [See every result](https://sentinelcaptcha.com/test-results).

## Help

Open an [issue](https://github.com/matthewlutzdev/sentinel-captcha/issues). For a security problem, use the [contact form](https://sentinelcaptcha.com/contact?topic=security) instead.

MIT licensed. Made by [Matt Lutz](https://matt-lutz.com).

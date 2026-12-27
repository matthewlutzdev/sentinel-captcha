# Next.js: the check on your server

**lib/sentinel.js, a new file.** Paste all of it. Don’t import it from a component that runs in the browser.

```tsx
export async function checkSentinel(token) {
  try {
    const res = await fetch("https://api.sentinelcaptcha.com/v1/siteverify", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ secret: process.env.SENTINEL_SECRET, response: String(token ?? ""), action: "signup" }),
      cache: "no-store",
      signal: AbortSignal.timeout(5000),
    });
    return await res.json();
  } catch {
    return { success: false };
  }
}
```

**app/signup/route.js, or the same two lines at the start of your server action**

```tsx
import { checkSentinel } from "@/lib/sentinel";

export async function POST(request) {
  const form = await request.formData();
  const check = await checkSentinel(form.get("sentinel-response"));
  if (!check.success) return new Response("Please slide to verify, then try again.", { status: 403 });
  // your existing code continues here
}
```

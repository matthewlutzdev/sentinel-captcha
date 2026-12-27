# Node.js: the check on your server

**sentinel.mjs, a new file next to your server file.** Paste all of it. Works on Node 18 or later, Bun and Deno.

```js
export async function checkSentinel(token) {
  try {
    const res = await fetch("https://api.sentinelcaptcha.com/v1/siteverify", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ secret: process.env.SENTINEL_SECRET, response: String(token ?? ""), action: "signup" }),
      signal: AbortSignal.timeout(5000),
    });
    return await res.json();
  } catch {
    return { success: false };
  }
}
```

**Express: the route your form posts to. The two check lines come before anything else**

Express needs app.use(express.urlencoded({ extended: true })) to read forms.

```js
import { checkSentinel } from "./sentinel.mjs"; // top of the file

app.post("/signup", async (req, res) => {
  const check = await checkSentinel(req.body["sentinel-response"]);
  if (!check.success) return res.status(403).send("Please slide to verify, then try again.");
  // your existing code continues here
});
```

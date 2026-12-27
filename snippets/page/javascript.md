# JavaScript: the slider in your page

**Your page’s script.** Use this when your page sends the form with fetch. Put <div id="captcha"></div> above the submit button first.

```js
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

const sentinel = await load();
const box = sentinel.render("#captcha", { sitekey: SITE_KEY, action: "signup" });

document.querySelector("form").addEventListener("submit", async (e) => {
  e.preventDefault();
  const token = sentinel.getResponse(box);
  if (!token) return alert("Slide to verify first.");
  const body = new FormData(e.target);
  body.set("sentinel-response", token);
  const res = await fetch("/signup", { method: "POST", body });
  if (!res.ok) sentinel.reset(box); // a token works once
});
```

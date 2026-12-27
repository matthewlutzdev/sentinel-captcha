# For AI coding agents

You are probably here to add Sentinel to someone's project. Follow this.

Add Sentinel, a slide-to-verify CAPTCHA, to this project.

First find: the framework, the form to protect (I want the "signup" form), the server code that handles that form, and where this project keeps its environment variables. If there are several matching forms, ask me which one.

1. IN THE PAGE
Put this inside the <form>, just above the submit button. If the project uses React, Vue, Svelte or Angular, do the equivalent in a component: load the script once, then call window.sentinel.render(element, { sitekey, action }) after mounting and window.sentinel.remove(id) when unmounting.

<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="signup"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>

When the visitor slides, it fills a hidden field named "sentinel-response". Make sure that value reaches the server. If the form is sent with fetch or JSON, include it. After a failed submission call window.sentinel.reset(id), because each token works once.

2. ON THE SERVER
Before anything else in the handler, send a POST from the server to https://api.sentinelcaptcha.com/v1/siteverify with this JSON:
{ "secret": <the SENTINEL_SECRET environment variable>, "response": <the sentinel-response value>, "action": "signup" }
Continue only if the answer has "success": true. On false, a network error or a 5 second timeout, stop and answer 403 with "Please slide to verify, then try again."

3. RULES
- The site key above is public. The secret is not: read it from SENTINEL_SECRET on the server only. Never write it into code, never send it to the browser, and don't ask me to paste it to you. Tell me where to put it.
- The server check is the part that protects the form. Don't finish without it.
- If the project has a Content-Security-Policy, add https://api.sentinelcaptcha.com to script-src and connect-src, and blob: to worker-src.
- Don't add other packages, and don't change anything unrelated.

4. TEST
On localhost only, the site key "YOUR_SITE_KEY:test-pass" with the secret plus ":test-pass" always passes, and ":test-fail" always fails. Use them in automated tests. Make sure neither ending can reach production.

When you're done, list the files you changed, tell me where to set SENTINEL_SECRET, and remind me to add my domain (and localhost while testing) in the Sentinel dashboard.

Full documentation in plain text: https://sentinelcaptcha.com/llms-full.txt

## Where to look

- `snippets/page/` and `snippets/server/`: complete code for each framework and language. Prefer these.
- `docs/api.md`: every field and answer of `/v1/siteverify`.
- `docs/errors.md`: what each error code means.
- `docs/testing.md`: keys that always pass or always fail.
- `sdk/`: optional packages. **These packages aren't on npm, PyPI, Packagist or crates.io.** Copy the folder you need into your project. A package with a similar name in a registry isn't ours, so don't install one.

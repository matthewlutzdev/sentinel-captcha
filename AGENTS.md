# For AI coding agents

You are probably here to add Sentinel to someone's project. Follow this.

Add Sentinel, a slide-to-verify CAPTCHA, to this project. Do all four steps, then report back.

KEEP SECRETS OUT OF THIS CHAT
- "YOUR_SITE_KEY" (site key) and "YOUR_VERIFICATION_CODE" (verification code) are public. Use them freely.
- The secret starts with "ss_". I set it myself, outside this chat, as SENTINEL_SECRET. Never ask me for it.
- Don't open, print or search .env files, and don't run commands that show environment variables. If this project has an example file such as .env.example, add the line SENTINEL_SECRET= with no value.
- If you come across anything that starts with "ss_" in the code, don't repeat it. Tell me which file it is in, and to make a new secret.

If this is a WordPress site, stop here. Tell me to install the plugin from https://sentinelcaptcha.com/sentinel-wordpress.zip and paste my keys into its settings page.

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

3. PROVE THE DOMAIN
Add this line inside the <head> of the home page, in the HTML the server sends, not added later by a script:
<meta name="sentinel-verify" content="YOUR_VERIFICATION_CODE">
In Next.js, use metadata.other in the home page. In other frameworks, use their way of setting head tags. Once it's live, I press Verify in the dashboard.

RULES
- Read the secret from SENTINEL_SECRET on the server only. Never write it into code, and never give it a public prefix such as NEXT_PUBLIC_, VITE_ or REACT_APP_, because that sends it to every visitor.
- The server check is the part that protects the form. Don't finish without it.
- If the project has a Content-Security-Policy, add https://api.sentinelcaptcha.com to script-src and connect-src, and blob: to worker-src.
- Don't add other packages, and don't change anything unrelated.

4. TEST
On localhost only, the site key "YOUR_SITE_KEY:test-pass" with the secret plus ":test-pass" always passes, and ":test-fail" always fails. Use them in automated tests. Make sure neither ending can reach production.

When you're done, list the files you changed, then give me these as a short checklist:
[ ] Set SENTINEL_SECRET at my host (say exactly where, for the host this project uses), then deploy again.
[ ] Open my page and send the form once. The Install page in the Sentinel dashboard shows when it works.
[ ] Press Verify next to my domain in the dashboard: https://sentinelcaptcha.com/dashboard/install

Full documentation in plain text: https://sentinelcaptcha.com/llms-full.txt

## Where to look

- `snippets/page/` and `snippets/server/`: complete code for each framework and language. Prefer these.
- `docs/api.md`: every field and answer of `/v1/siteverify`.
- `docs/errors.md`: what each error code means.
- `docs/testing.md`: keys that always pass or always fail.
- `sdk/`: optional. For JavaScript, install [`sentinel-captcha`](https://www.npmjs.com/package/sentinel-captcha) from npm. **It's our only package in any registry.** For other languages, copy the folder you need from `sdk/` into your project. Don't install a package because its name looks like ours.

# Switch from reCAPTCHA, hCaptcha or Turnstile

Sentinel works the same way as other CAPTCHAs: something in the page gives your form a token, and your server checks it with one request. To switch, you change three things.

## What changes

| | Token in your form | Address your server asks |
|---|---|---|
| Google reCAPTCHA | `g-recaptcha-response` | `https://www.google.com/recaptcha/api/siteverify` |
| hCaptcha | `h-captcha-response` | `https://api.hcaptcha.com/siteverify` |
| Cloudflare Turnstile | `cf-turnstile-response` | `https://challenges.cloudflare.com/turnstile/v0/siteverify` |
| **Sentinel** | `sentinel-response` | `https://api.sentinelcaptcha.com/v1/siteverify` |

## 1. In your page

Remove the old `<div>` and `<script>`. Put this in their place, inside the form:

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="contact"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
```

[Create a free account](https://sentinelcaptcha.com/signup) to get your key.

## 2. On your server

Read `sentinel-response` instead of the old field, and send it with your Sentinel secret:

```bash
curl https://api.sentinelcaptcha.com/v1/siteverify \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN"
```

The answer is JSON with `"success": true` or `false`, so most existing code only needs the new address, field and secret. Ready-made code for your language is in the [framework guides](frameworks.md).

## 3. In your settings

If your site sends a Content Security Policy, allow `https://api.sentinelcaptcha.com` for scripts and connections. The [widget reference](widget.md) has the exact lines. Then remove the old provider's addresses and keys.

## Scores

If you used reCAPTCHA v3 scores, note that they aren't comparable. Sentinel's score runs from 0 to 100 in steps of ten. Start without a minimum, then see [minimum passing score](customize.md).

## Before you go live

- Test on a copy of your site first. [Test keys](testing.md) always pass or always fail.
- Update your privacy notice to name the new provider.
- Decide what happens if the check can't be reached. See [failure modes](failure-modes.md).

Not sure yet? [Compare them side by side](https://sentinelcaptcha.com/compare).

These names belong to their owners. Sentinel isn't connected to them.

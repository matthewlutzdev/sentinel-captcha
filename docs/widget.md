# Widget reference

## Options

Set these as `data-` attributes on a `.sentinel` element, or pass them to `sentinel.render()`.

| Attribute | JavaScript | Values |
|---|---|---|
| `data-sitekey` | `sitekey` | Your public site key. Required. |
| `data-action` | `action` | Up to 32 letters, digits, `-` or `_`. Selects a policy and is returned to your server. |
| `data-cdata` | `cdata` | Up to 255 characters, returned unchanged. Don't put personal data here. |
| `data-trigger` | `trigger` | `auto` does the background work when the widget is about to scroll into view or the visitor starts on the form, so sliding answers at once (default). `click` contacts Sentinel only once the slider is touched. `manual` waits for `execute()`. |
| `data-size` | `size` | `normal` (344 px), `compact` (216 px), `flexible` (full width) or `invisible`. |
| `data-look` | `look` | `dashboard` uses the design saved in your dashboard. `code` ignores it. Left out, the dashboard is used unless the code sets a design itself. |
| `data-width` | `width` | Pixels, such as `320`, or a percentage, such as `100%`. Overrides `data-size`. From 200 px up to its container. [More](customize.md) |
| `data-height` | `height` | Height of the track in pixels, 40 to 60. Standard is 44. |
| `data-align` | `align` | `start`, `center` or `end`, when there is room beside the slider. |
| `data-hint` | `hint` | The words in the track, up to 40 characters. Left out, each visitor sees their own language. |
| `data-fullpage` | `fullpage` | `always` covers the page until the visitor passes. `attack` does so only while [attack mode](policies.md) is on. |
| `data-language` | `language` | `en`, `es`, `fr`, `de`, `pt`, `ja`, `ar`, or `auto`. |
| `data-radius` | `radius` | Corner radius in pixels. |
| `data-label` | `label` | Replaces the slider's accessible name. |
| `data-field-name` | `fieldName` | Hidden field name. Default `sentinel-response`. |
| `data-interaction-signals` | `interactionSignals` | `true` sends a count of clicks, taps and key presses. Off by default. Only turn it on with a lawful basis such as consent. |
| `data-callback` | `callback` | Called with the token. The attribute takes a global function's name. |
| `data-expired-callback` | `expiredCallback` | The token expired. The slider returns to the start. |
| `data-error-callback` | `errorCallback` | Called with an [error code](errors.md). |

## JavaScript API

```html
<script src="https://api.sentinelcaptcha.com/v1/widget.js" data-render="explicit" data-onload="start" async></script>
<script>
  function start() {
    const id = sentinel.render("#check", { sitekey: "YOUR_SITE_KEY", action: "signup" });
  }
</script>
```

| Method | Does |
|---|---|
| `sentinel.render(target, options)` | Draws a widget and returns its id. |
| `sentinel.execute(id)` | Starts a check and resolves with the token. Rejects with an error that has a `code`. |
| `sentinel.getResponse(id)` | The current token, or `undefined`. |
| `sentinel.reset(id)` | Discards the token and starts over. Call it after a failed submission, because tokens work once. |
| `sentinel.remove(id)` | Removes the widget and its hidden field. |

The window receives a `sentinel:ready` event when the API is available.

## Invisible mode

Nothing is shown and there is no slide. If the check fails, the slider appears so the visitor can try again, and your error callback runs.

The simplest way checks as soon as the page opens and keeps the token fresh:

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="signup"
     data-size="invisible" data-trigger="auto"></div>
```

Or run it when the form is sent:

```js
const id = sentinel.render("#check", { sitekey: "YOUR_SITE_KEY", size: "invisible" });

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  await sentinel.execute(id);
  form.submit();
});
```

An invisible check sees less than a slide does, so more bots get past it. Use the slider where it matters most. Because visitors can't see it, mention Sentinel in your privacy notice.

## Full page

`data-fullpage="always"` covers the page with the slider until the visitor passes. The same tab isn't asked again for 30 minutes. With `attack`, it appears only during attack mode, so you can leave it in place.

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-fullpage="attack"></div>
```

It keeps people and simple bots off the page. A bot that never opens the page isn't affected, so keep checking every form on your server. With `attack`, the page stays usable if Sentinel can't be reached.

## Content Security Policy

```text
script-src https://api.sentinelcaptcha.com;
connect-src https://api.sentinelcaptcha.com;
worker-src blob:;
```

`worker-src` is optional. Without it the work runs in short slices on the main thread.

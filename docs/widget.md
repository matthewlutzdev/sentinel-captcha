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
| `data-width` | `width` | Pixels, such as `320`, or a percentage, such as `100%`. Overrides `data-size`. From 200 px up to its container. [More](customize.md) |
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

Nothing is shown and there is no slide. If the check fails, your error callback runs, so tell the visitor what to do next.

```js
const id = sentinel.render("#check", { sitekey: "YOUR_SITE_KEY", size: "invisible" });

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  await sentinel.execute(id);
  form.submit();
});
```

Because visitors can't see it, mention Sentinel in your privacy notice.

## Content Security Policy

```text
script-src https://api.sentinelcaptcha.com;
connect-src https://api.sentinelcaptcha.com;
worker-src blob:;
```

`worker-src` is optional. Without it the work runs in short slices on the main thread.

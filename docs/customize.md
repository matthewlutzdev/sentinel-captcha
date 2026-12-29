# Customize the slider

You choose how wide it is, how round it is, its language and what it protects. **The colours are the same on every site**, so people recognise it: black and white, green when verified, red when not.

There are two ways. Pick one for each website under [Design](https://sentinelcaptcha.com/dashboard/editor).

## From your dashboard

Paste the plain code once, with no design in it. Then change the slider under **Design** and choose **Save and publish**. Your pages follow within a minute, and you never touch the code again.

If the code sets any design itself, such as `data-width`, the code wins and the dashboard is ignored for that slider. To make it ignore the dashboard without setting anything, add `data-look="code"`. To use the dashboard and still change one thing on one page, add `data-look="dashboard"` and that one attribute.

If your dashboard design can't be loaded within two seconds, the standard slider appears instead.

## From your own code

Choose **From my own code** under Design, or skip the dashboard and add the attributes below by hand.

## Your keys

You get two when you add a website in the [console](https://sentinelcaptcha.com/dashboard/install).

| Key | Looks like | Where it goes |
|---|---|---|
| Site key | `sk_…` | In your page. It's public, and only works on the domains you list. |
| Secret | `ss_…` | Only on your server, as `SENTINEL_SECRET`. Never in page code. |

## Width

Add `data-width` to the element. The number is in pixels.

```html
<div class="sentinel"
     data-sitekey="YOUR_SITE_KEY"
     data-action="signup"
     data-width="400"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
```

| You write | You get |
|---|---|
| nothing | 344 px |
| `data-width="400"` | 400 px |
| `data-width="100%"` | As wide as your form |
| `data-width="240"` | Small. Under 280 px the words disappear and the ring shows where to slide. |

It is never narrower than 200 px and never wider than the element around it, so it fits on phones without extra work. It is 64 px high. `data-height` changes the track inside from 40 to 60 px, never so small that it is hard to touch.

## Language

| You write | You get |
|---|---|
| nothing, or `data-language="auto"` | Chosen for each visitor: first your page's own `<html lang="…">`, then the languages set in their browser, then English |
| `data-language="es"` | Always that language |

Available: English `en`, Spanish `es`, French `fr`, German `de`, Portuguese `pt`, Japanese `ja`, Arabic `ar`.

If your page says `<html lang="en">` but you'd like something else, set the language yourself.

## Corners, language and size together

```html
<div class="sentinel"
     data-sitekey="YOUR_SITE_KEY"
     data-action="signup"
     data-width="100%"
     data-radius="14"
     data-language="es"></div>
```

## In JavaScript

```js
sentinel.render("#check", {
  sitekey: "YOUR_SITE_KEY",
  action: "signup",
  width: 400,          // or "100%"
  radius: 14,
  language: "auto",
  callback: (token) => { /* the visitor passed: send the form */ },
});
```

In React and Vue, use the same names as props: `<Sentinel sitekey="YOUR_SITE_KEY" action="signup" width="100%" />`.

## Checking the result

Your server sends the token and your secret to the API. Do this every time: the slider alone stops nobody.

```bash
curl https://api.sentinelcaptcha.com/v1/siteverify \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN"
```

## Minimum passing score

Every answer has a `score` from 0 to 100, in steps of ten. Higher is better. Send `min_score` to refuse anyone below it.

```bash
curl https://api.sentinelcaptcha.com/v1/siteverify \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN" \
  --data-urlencode "min_score=70"
```

| `min_score` | Effect | Suits |
|---|---|---|
| not sent | Your site's policy decides | Most forms |
| `50` | A little stricter | Comments, contact forms |
| `70` | Strict. Some real people will need another way in. | Sign-up, password reset |
| `90` | Almost nothing unusual allowed. Expect to turn some real people away. | Rarely a good idea on its own |

A low score comes back as `"success": false` with `score-too-low`. Offer those people another way, such as an emailed code, because some will be real.

**The score isn't the chance that someone is human.** A high score doesn't prove a person was there.

**Why it isn't a `data-` option:** anything in your page can be changed by the bot reading it. On your server it can't. To refuse people while they slide, choose a stricter level under [Policies](policies.md) instead.

Every option is in the [widget reference](widget.md), and every field of the answer is in the [verification API](api.md).

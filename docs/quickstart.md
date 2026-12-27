# Quickstart

You need a page with a form and a server that handles it. There are two pieces of code to paste. In a hurry? [Have your AI add it](ai.md).

## 1. Get an account number

[Generate one](https://sentinelcaptcha.com/signup). It's 16 digits, and it's the whole account: no name, email address or password. Save it, because nobody can recover it for you.

Enter your website's address. The **Install** page then shows the code below with your own site key in it, for whichever language you use, and tells you which file each piece goes in.

## 2. Paste the slider into your page

Put this inside your `<form>`, just above the submit button.

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="signup"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
```

When the visitor slides and it turns green, the widget fills a hidden field called `sentinel-response`. It is submitted with your form.

> Trying it on your own computer? Add `localhost` to the website's domains in the console, and use the same code.

## 3. Check the result on your server

The slider alone protects nothing. Anyone can post to your form without it. Save your secret as `SENTINEL_SECRET` in your server's settings, then check the token before doing anything else.

```js
const res = await fetch("https://api.sentinelcaptcha.com/v1/siteverify", {
  method: "POST",
  headers: { "content-type": "application/json" },
  body: JSON.stringify({ secret: process.env.SENTINEL_SECRET, response: form["sentinel-response"], action: "signup" }),
});
const check = await res.json();
if (!check.success) return deny();
```

There is ready-made code for [Node.js, Next.js, PHP, Python, Ruby, Go, Java, C#, Rust, Elixir and Perl](https://sentinelcaptcha.com/developers). It needs no Sentinel package.

## 4. Try it

Open your page, slide, and send the form. The **Install** page shows each step as it reaches us, so you can see which one is missing if something isn't working.

## Before you go live

- Pass the `action` you expect, so a token from a low-risk form can't be used on a sensitive one.
- Remove `localhost` from your production site's domains.
- Decide what happens if Sentinel is unreachable. The code above should refuse. See [failure modes](failure-modes.md).

# Stop spam on your contact form

Most form spam comes from scripts that never open your page in a normal way. Start with the easy steps and add more only if you still get spam.

## 1. Check it on your server

Spam scripts skip the page and send straight to the address behind your form. Anything that runs only in the browser, including any CAPTCHA, does nothing until your server checks it too.

## 2. Add a hidden field

Add a field people can't see, and drop messages that fill it in. It's free and stops simple scripts. Hide it with CSS, and give it `tabindex="-1"`, `autocomplete="off"` and `aria-hidden="true"` so that nobody fills it by accident.

## 3. Limit how often one address can send

A few messages an hour from one network is plenty for a contact form. Many people can share an address, for example at a school or on a phone network, so don't set it to one.

## 4. Add a CAPTCHA

This raises the cost for scripts that get past the first steps. With Sentinel, people slide once and there are no puzzles:

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="contact"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
```

Then check `sentinel-response` on your server before you send the email. The [Quickstart](quickstart.md) has both pieces, and [WordPress](wordpress.md) needs no code.

## 5. Look at what still gets through

If the messages look written by hand, they may be. No CAPTCHA stops a person who is paid to type. For those, filter links and words you never want, or hold first messages for review.

## What to avoid

- **Blocking whole countries or every VPN.** Real customers use both.
- **Making the form hard for everyone.** A puzzle that stops bots also loses people, and it's worst for those with a disability.
- **Hiding the form behind a script.** It breaks for some people, and scripts can run scripts.

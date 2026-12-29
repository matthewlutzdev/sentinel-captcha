<a href="https://sentinelcaptcha.com"><img src="images/banner.png" alt="Sentinel. Just slide. A CAPTCHA with no puzzles."></a>

<p align="center">
  <a href="https://sentinelcaptcha.com/demo"><b>Try it</b></a> &nbsp;·&nbsp;
  <a href="https://sentinelcaptcha.com/signup"><b>Get a free key</b></a> &nbsp;·&nbsp;
  <a href="docs/quickstart.md">Docs</a> &nbsp;·&nbsp;
  <a href="AGENTS.md">For AI agents</a> &nbsp;·&nbsp;
  <a href="https://sentinelcaptcha.com/status">Status</a>
</p>

<p align="center"><img src="images/slide.gif" width="460" alt="The slider: the circle is dragged to the right, the track turns green and says Verified."></p>

# Sentinel CAPTCHA

**A free CAPTCHA with no puzzles, and an alternative to reCAPTCHA, hCaptcha and Turnstile.** The visitor slides once. Your server checks the result with one request. It works with React, Next.js, Vue, Svelte, Angular, WordPress, PHP, Python, Node.js, Go, Ruby, Java, C#, Rust and plain HTML.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="images/stats-dark.png">
  <img src="images/stats-light.png" alt="384,440 attack requests sent, 0 got through. 1,200 ordinary checks, 0 refused. 11 of 13 kinds of bot refused, 2 still pass.">
</picture>

<sub>From our own tests on 2026-12-27, on our own computers. Nobody independent has checked them yet. [See every test, including what got through](https://sentinelcaptcha.com/test-results).</sub>

## Which of your forms can a bot fill in?

Run this in your project’s folder. It’s free, needs no account, works with any CAPTCHA, and nothing leaves your computer.

```bash
npx github:matthewlutzdev/sentinel-captcha#40b4860c18cadcf7bf9f970ad0b3231c57ddd02aa294ac57a8f191a24fa1f48e
```

<img src="images/doorcheck.png" width="100%" alt="doorcheck in a terminal, on a sample project: sign-up and password reset are open, login shows Turnstile but nothing checks the answer, and contact goes to Formspree.">

Add `--prompt` for instructions your AI assistant can follow, or `--ci` to catch new forms before they go live. [What it can and can’t see](docs/doorcheck.md).

## Add it in three steps

**1.** [Get a site key and a secret](https://sentinelcaptcha.com/signup).

**2.** Put this inside your form, just above the submit button:

```html
<div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="signup"></div>
<script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
```

**3.** On your server, check the `sentinel-response` field before doing anything else:

```bash
curl https://api.sentinelcaptcha.com/v1/siteverify \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN" \
  --data-urlencode "action=signup"
```

Continue only if the answer has `"success": true`.

> [!IMPORTANT]
> Step 3 is what protects the form. Without it, a bot can post to your form and never open the page. Keep the secret on your server.

## How it works

```mermaid
sequenceDiagram
    participant V as Visitor
    participant S as Sentinel
    participant Y as Your server
    V->>S: Slides
    S-->>V: One-time token
    V->>Y: Sends your form with the token
    Y->>S: Is this token good?
    S-->>Y: success: true, with a signed proof
```

## Copy and paste

| In your page | On your server |
|---|---|
| [HTML](snippets/page/html.md), [JavaScript](snippets/page/javascript.md), [React](snippets/page/react.md), [Vue](snippets/page/vue.md), [Svelte](snippets/page/svelte.md), [Angular](snippets/page/angular.md) | [Node.js](snippets/server/node-js.md), [Next.js](snippets/server/next-js.md), [PHP](snippets/server/php.md), [Python](snippets/server/python.md), [Ruby](snippets/server/ruby.md), [Go](snippets/server/go.md), [Java](snippets/server/java.md), [C#](snippets/server/csharp.md), [Rust](snippets/server/rust.md), [Elixir](snippets/server/elixir.md), [Perl](snippets/server/perl.md), [cURL](snippets/server/curl.md) |

None of these need a package. If you prefer one, see `sdk/` and `wordpress/`. Copy the folder you need into your project and import it by its path. **Never install a package because its name looks like ours.** Only use one that [our website](https://sentinelcaptcha.com/docs/frameworks) links to.

## Let your AI add it

Give your assistant [AGENTS.md](AGENTS.md), or paste the prompt from [the guide](docs/ai.md). Never paste your secret into a chat.

## Documentation

- [Quickstart](docs/quickstart.md)
- [Customize the slider](docs/customize.md)
- [Widget reference](docs/widget.md)
- [Framework guides](docs/frameworks.md)
- [WordPress](docs/wordpress.md)
- [Switch from another CAPTCHA](docs/switch.md)
- [Verification API](docs/api.md)
- [Bots and crawlers](docs/bots.md)
- [Add it with your AI](docs/ai.md)
- [Lovable, Bolt, Replit, v0](docs/ai-builders.md)
- [Stop contact form spam](docs/form-spam.md)
- [Find forms bots can use](docs/doorcheck.md)
- [Error codes](docs/errors.md)
- [The public ledger](docs/ledger.md)
- [Policies and levels](docs/policies.md)
- [Failure modes](docs/failure-modes.md)
- [Accessible integration](docs/accessibility.md)
- [Testing](docs/testing.md)

## Questions people ask

**Is it free?** Yes, with unlimited checks. [Paid plans](https://sentinelcaptcha.com/pricing) add websites, people and support.

**How is it different from reCAPTCHA, hCaptcha and Turnstile?** There's a [side-by-side comparison](https://sentinelcaptcha.com/compare), including when to pick one of them instead. [Switching](docs/switch.md) takes three changes.

**Does it track visitors?** The widget sets no cookies and takes no canvas, audio or font fingerprints. The [privacy page](https://sentinelcaptcha.com/privacy) lists everything it uses.

**Does it work in an app made with Lovable, Bolt, Replit or v0?** Yes, if the app has a backend. [Here's how](docs/ai-builders.md).

**Can people use it without a mouse?** Yes, with a keyboard or one tap. The slider has a name and announces the result for screen readers, but we haven't tested it with real ones yet. [More about accessibility](docs/accessibility.md).

**Is the whole service in this repository?** No. This is the code you add to your site. The service that does the checking runs at sentinelcaptcha.com and isn't open source.

## What it can't do

No CAPTCHA stops every bot, and passing doesn't prove that someone is human. Keep your own rate limits on anything valuable. Our own [test results](https://sentinelcaptcha.com/test-results) say what got through.

Found a security problem? Use the [contact form](https://sentinelcaptcha.com/contact?topic=security), not a public issue.

## Help and contributing

Open an [issue](https://github.com/matthewlutzdev/sentinel-captcha/issues) for a problem with this code, or read [how to contribute](CONTRIBUTING.md).

## License

The code here is under the [MIT License](LICENSE).

<a href="https://sentinelcaptcha.com"><img src="images/banner.png" alt="Sentinel. Just slide. A CAPTCHA with no puzzles."></a>

<p align="center">
  <a href="https://sentinelcaptcha.com/demo"><b>Try it</b></a> &nbsp;·&nbsp;
  <a href="https://sentinelcaptcha.com/signup"><b>Get a free key</b></a> &nbsp;·&nbsp;
  <a href="docs/quickstart.md">Docs</a> &nbsp;·&nbsp;
  <a href="AGENTS.md">For AI agents</a> &nbsp;·&nbsp;
  <a href="https://sentinelcaptcha.com/status">Status</a>
</p>

<p align="center"><img src="images/slide.gif" width="460" alt="The slider: the circle is dragged to the right, the track turns green and says Verified."></p>

The visitor slides once. Your server checks the result with one request. It's free to start.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="images/stats-dark.png">
  <img src="images/stats-light.png" alt="384,440 attack requests sent, 0 got through. 1,200 ordinary checks, 0 refused. 11 of 13 kinds of bot refused, 2 still pass.">
</picture>

<sub>From our own tests on 2026-12-27, on our own computers. Nobody independent has checked them yet. [See every test, including what got through](https://sentinelcaptcha.com/test-results).</sub>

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
  -H "Content-Type: application/json" \
  -d '{"secret":"YOUR_SECRET","response":"TOKEN_FROM_THE_FORM","action":"signup"}'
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

None of these need a package. If you prefer one, see `sdk/` and `wordpress/`. **These packages aren't on npm, PyPI, Packagist or crates.io.** Copy the folder you need into your project. A package with a similar name in a registry isn't ours, so don't install one.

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
- [Error codes](docs/errors.md)
- [The public ledger](docs/ledger.md)
- [Policies and levels](docs/policies.md)
- [Failure modes](docs/failure-modes.md)
- [Accessible integration](docs/accessibility.md)
- [Testing](docs/testing.md)

## What it can't do

No CAPTCHA stops every bot, and passing doesn't prove that someone is human. Keep your own rate limits on anything valuable. Our own [test results](https://sentinelcaptcha.com/test-results) say what got through.

Found a security problem? Use the [contact form](https://sentinelcaptcha.com/contact?topic=security), not a public issue.

## Licence

The code here is under the [MIT licence](LICENSE).

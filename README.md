# Sentinel

A CAPTCHA with no puzzles. The visitor slides once, and your server checks the result with one request. Free, with no email needed to sign up.

This repository has everything you need to **add Sentinel to a site**. The service itself runs at [sentinelcaptcha.com](https://sentinelcaptcha.com) and isn't part of it.

## Add it in three steps

1. [Get a site key and a secret](https://sentinelcaptcha.com/signup).
2. Put this inside your form, just above the submit button:

   ```html
   <div class="sentinel" data-sitekey="YOUR_SITE_KEY" data-action="signup"></div>
   <script src="https://api.sentinelcaptcha.com/v1/widget.js" async defer></script>
   ```

3. On your server, check the `sentinel-response` field before doing anything else:

   ```bash
   curl https://api.sentinelcaptcha.com/v1/siteverify \
     -H "Content-Type: application/json" \
     -d '{"secret":"YOUR_SECRET","response":"TOKEN_FROM_THE_FORM","action":"signup"}'
   ```

   Continue only if the answer has `"success": true`.

**Step 3 is what protects the form.** Without it, a bot can post to your form and never open the page. Keep the secret on your server.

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

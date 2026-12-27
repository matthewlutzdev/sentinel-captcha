# Testing

## Locally

Add `localhost` to a site's domains. The code you copied then works on your own computer as it is, because it talks to our API.

## In automated browser tests

Add an ending to your own site key and secret. They then give the same answer every time and touch none of your statistics.

| Site key | Secret | Result |
|---|---|---|
| `YOUR_SITE_KEY:test-pass` | `YOUR_SECRET:test-pass` | Always passes |
| `YOUR_SITE_KEY:test-fail` | `YOUR_SECRET:test-fail` | Always refused |

```ts
await page.getByRole("button", { name: "Verify you’re human" }).click();
await expect(page.locator('[name="sentinel-response"]')).not.toHaveValue("");
```

Test site keys work only on `localhost`, `127.0.0.1` and names ending in `.localhost`. Answers to test secrets contain `"test": true`.

**A secret ending in `:test-pass` accepts the test token, which anyone can send, so it must never reach your live server.** Keep it in your test settings, and refuse to start in production if `SENTINEL_SECRET` contains `:test-`.

## Testing the real checks

The default policy refuses automated test browsers. On a separate site for tests, set **Refuse** to **Never**. The slider then passes after some extra work. Allow 30 seconds for it.

## Load testing

Please don't load-test our API. For load tests of your own site use the test keys above, and keep the number of checks small. They don't change your statistics.

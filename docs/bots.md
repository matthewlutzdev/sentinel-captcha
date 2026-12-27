# Bots and crawlers

Not every bot is unwelcome. Under **Bots & Crawlers** in the console you decide which ones you let in.

## Give a bot its own key

Use this for a bot or AI agent that sends your forms with your permission: a monitoring script, a partner's integration, your own assistant. Add it in the console, choose which forms it may use and which addresses it comes from, and copy its key.

The bot swaps its key for a token, then sends that token with your form as `sentinel-response`.

```bash
curl https://api.sentinelcaptcha.com/v1/agent \
  -H "Authorization: Bearer BOT_KEY" \
  -H "Content-Type: application/json" \
  -d '{"action":"checkout"}'
```

```json
{ "success": true, "error-codes": [], "token": "eyJhbGciOi…", "expires_in": 300, "agent": "Order assistant" }
```

Your server checks it in the same way as any other. The answer says which bot it was:

```json
{ "success": true, "level": 0, "score": null, "agent": { "name": "Order assistant" } }
```

Each token works once, on your site only. `min_level` and `min_score` don't apply to your own bots. **To refuse them on a form, refuse when `agent` is present.** Turning a bot off takes effect within five seconds.

## Is that really Googlebot?

Anyone can write "Googlebot" in their User-Agent. Your server can ask us before treating a visitor as one:

```bash
curl https://api.sentinelcaptcha.com/v1/crawler \
  -H "Content-Type: application/json" \
  -d '{"secret":"YOUR_SECRET","user_agent":"Mozilla/5.0 (compatible; Googlebot/2.1)","ip":"66.249.66.1"}'
```

```json
{ "success": true, "error-codes": [], "crawler": { "name": "Googlebot", "operator": "Google", "purpose": "search" }, "verified": true, "allowed": true }
```

| Field | Meaning |
|---|---|
| `crawler` | Who it says it is, or `null` for anything we don't know |
| `verified` | `true` if the address belongs to that operator, `false` if it doesn't. `null` if it can't be checked: we check Google, Microsoft and Apple. |
| `allowed` | Your own choice from the console. Always `false` for an impostor. |

Keep the answer for each address for an hour instead of asking on every page view.

## robots.txt and sitemap.xml

The console writes both files for you to copy or download. Put them where your home page is.

**robots.txt is a request, not a lock.** Search engines and most AI companies say they follow it. Assistants that open a page because a person asked, such as ChatGPT-User and Perplexity-User, may not. Bad bots ignore it. Protect anything private with a sign-in.

To make a sitemap we read your home page and follow its links, up to 100 pages. We only look at domains on your website's list, follow your robots.txt, and call ourselves `SentinelSitemap`. Links made by JavaScript can't be seen, so add those pages yourself.

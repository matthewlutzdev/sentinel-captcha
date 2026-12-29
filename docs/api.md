# Verification API

## Is it up?

`GET /v1/status` is open to everyone. It answers `200` when everything works and `503` when something doesn't.

```bash
curl https://api.sentinelcaptcha.com/v1/status
```

```json
{ "status": "ok", "time": "2026-01-15T10:30:00.000Z", "components": { "api": true, "database": true, "replay_protection": true } }
```

Send your secret as `Authorization: Bearer YOUR_SECRET` to find out whether it works, without using up a token. The answer then has `"account": { "active": true, "sitekey": "sk_…" }`. A wrong secret gets `401`.

**Everything else needs an account:** your site key in the page, or your secret on the server. The only other exception is the [public ledger](ledger.md).

## POST /v1/siteverify

Redeems a token. Call it from your server only. It accepts JSON or form-encoded bodies.

| Field | | |
|---|---|---|
| `secret` | required | Your site's secret. |
| `response` | required | The token from the widget. |
| `action` | recommended | Fails unless the token was issued for this action. |
| `hostname` | optional | Fails unless the token was issued on this hostname. |
| `remoteip` | optional | The visitor's IP address as your server sees it. Adds `same_network` to the answer. |
| `min_score` | optional | 0 to 100. Fails with `score-too-low` if the visitor scored lower. [How to choose](customize.md) |
| `min_level` | optional | 1, 2 or 3. Fails with `level-too-low` if the visitor completed less. |
| `idempotency_key` | optional | Lets you repeat the same request safely, for example after a timeout. Use a new random value for each token. |

```bash
curl https://api.sentinelcaptcha.com/v1/siteverify \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN" \
  --data-urlencode "action=signup"
```

The body can be JSON or an ordinary form. Build it with a JSON encoder or `--data-urlencode`, never by joining text: the token comes from the visitor. A JSON body that names a field twice is refused with status 400.

### Success

```json
{
  "success": true,
  "error-codes": [],
  "challenge_ts": "2026-01-15T10:30:00.000Z",
  "hostname": "example.com",
  "action": "signup",
  "cdata": null,
  "level": 1,
  "score": 100,
  "risk": { "band": "low" },
  "work": 69632,
  "receipt": "b41f…",
  "proof": "eyJhbGciOi…"
}
```

| Field | Meaning |
|---|---|
| `level` | The highest step the visitor completed: 1, 2 or 3. |
| `score` | 0 to 100 in steps of ten. Higher is better. It isn't a probability. |
| `risk.band` | `low`, `elevated` or `high`. How it's worked out isn't disclosed, to anyone. |
| `agent` | Only for a [bot you gave a key to](bots.md). Holds its `name`. The visitor is that bot, not a person. |
| `receipt` | The SHA-256 of `proof`, which is what goes on the ledger. See [the ledger](ledger.md). |
| `proof` | Our signed statement about this check. See below. |
| `work` | The number of hashes this check takes on average. |
| `same_network` | Only if you sent `remoteip`. `false` means the token was made on another network. That can be a token farm, or a phone that switched from Wi-Fi to mobile. |
| `degraded` | Present and `true` if replay protection was unavailable and your policy chose to continue. |

A visitor can have a `high` risk band and still succeed, because they completed the step your policy required. If that isn't enough for you, check `score` and `level` yourself.

### Failure

`success` is `false` and `error-codes` says why. See [error codes](errors.md). A token that fails on `action`, `hostname`, `min_score` or `min_level` isn't used up.

Tokens last five minutes unless your policy says otherwise.

## The proof

`proof` is a signed statement (a JWS, using Ed25519) holding the website, the time, the level reached and every puzzle answer the visitor's device found. It says nothing about scoring. Changing one character breaks the signature, and the receipt on the ledger fixes its content for good.

```ts
import { verifyProof } from "./sentinel-server/index.js"; // sdk/node from our public repository
const result = verifyProof(check.proof, { nodeKey: NODE_KEY, site: SITE_KEY }); // contacts nobody
```

Take `NODE_KEY` once from `node` in `/ledger/v1/info` and keep it. You can also paste a proof into the [ledger page](https://sentinelcaptcha.com/ledger).

It proves that the work was done, that nothing was altered, and when and where the check passed. **It doesn't prove that a person was there.** No hash or signature can.

## POST /v1/agent

For a bot or AI agent you trust. It sends the key you gave it and gets a token to send with your form. See [bots and crawlers](bots.md).

## POST /v1/crawler

Tells your server whether a visitor really is the search engine or AI crawler it says it is, and whether you welcome it. See [bots and crawlers](bots.md).

## POST /v1/feedback

Tell Sentinel that a visitor who passed turned out to be abusive. Send `secret`, `response` (the token) and `outcome: "abuse"`, within a day. Later checks on your site from the same network, or from that kind of browser after several reports, then need extra work. Reports affect only your own site.

## Browser endpoints

The widget calls `/v1/challenge`, `/v1/solve` and `/v1/stage`. Their format can change at any time, so don't build on them.

## Health

`GET /healthz` returns 200 while the service is running. `GET /readyz` also checks the database and the replay store.

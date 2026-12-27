# Failure modes

Any dependency can fail. Decide in advance whether your form should then stop or carry on. There are two separate settings.

| | Fail closed (default) | Fail open |
|---|---|---|
| During an outage | Nobody gets through, including real people | Everyone gets through, including bots |
| Suits | Account creation, payments, anything costly to undo | Contact forms, newsletters, low-value actions |
| Risk | An outage at Sentinel becomes an outage of your form | An attacker who can cause or wait for an outage gets in |

## When your server can't reach Sentinel

This is set in your server SDK.

```ts
const sentinel = new Sentinel({ secret, failMode: "open" });

const check = await sentinel.verify(token);
if (check.unavailable) queueForReview(submission);
```

With `failMode: "open"`:

- A token that can't be checked because Sentinel is unreachable is accepted, with `unavailable: true` and `degraded: true`.
- **A missing token is a special case.** The widget may not have loaded, but an attacker can also leave the token out on purpose. The Node.js client checks for itself whether Sentinel is reachable, and accepts only if it isn't. The other clients always refuse an empty token.

## When Sentinel can't check for replays

Tokens work once because each redemption is recorded in a shared store. If that store is down, the engine can still confirm that a token is genuine, unexpired and yours, but not that it hasn't been used. This is the policy setting **If replay protection is down**.

- **Refuse** returns `service-unavailable`.
- **Continue** succeeds with `degraded: true`. One token could be reused until it expires.

Rate limits also pause while the store is down, and each occurrence appears under **Security Events**.

## When the database is down

Sites that were active in the last few minutes keep verifying on saved configuration for up to five minutes. Counters are held in memory and written when the database returns. If the process stops before then, they are lost.

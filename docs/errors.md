# Error codes

## From siteverify

| Code | Meaning | What to do |
|---|---|---|
| `missing-input-secret` | No secret was sent. | Check your server's configuration. |
| `invalid-input-secret` | The secret is unknown or was turned off. | Compare it with the list under API Credentials. |
| `missing-input-response` | No token was sent. | Ask the visitor to verify. |
| `invalid-input-response` | The token is malformed, or belongs to another site. | Ask the visitor to verify again. |
| `timeout-or-duplicate` | The token expired or was already redeemed. | Reset the widget and try again. |
| `action-mismatch` | The token is for a different action. | Compare `data-action` with your server's value. |
| `hostname-mismatch` | The token is for a different hostname, or one you've since removed. | Check the site's domains. |
| `score-too-low` | The visitor passed, but below the `min_score` you sent. | Ask for something else, such as an emailed code. |
| `level-too-low` | The visitor completed a lower level than the `min_level` you sent. | Give the action a policy that asks for that level. |
| `invalid-agent-key` | From `/v1/agent`: the bot's key is wrong, expired or turned off. | Make a new one under Bots & Crawlers. |
| `action-not-allowed` | From `/v1/agent`: that bot may not use this action. | Change the bot's actions, or the action it asks for. |
| `site-locked` | You turned on attack mode with "Block everyone". | Turn it off under Attack Mode. |
| `site-disabled` | The site is turned off or the account is suspended. | Check the console. |
| `address-not-allowed` | The secret was used from an address that isn't on the site's list. | Your own server? Open the website in the dashboard and press **Allow** under Server addresses. If not, make a new secret and stop the old one. |
| `rate-limited` | Too many bad secrets came from this address. | Check the secret, then wait ten minutes. |
| `service-unavailable` | Replay protection is down and your policy fails closed. | Retry shortly. |

## From the widget

These are passed to `errorCallback`. Visitors see a short message and a way to try again.

| Code | Meaning |
|---|---|
| `invalid-sitekey` | The key is wrong or the site is turned off. |
| `invalid-origin` | This page's domain isn't on the site's list. Pages must use HTTPS, except on localhost. |
| `rate-limited` | Too many checks from this network or for this site. |
| `network-blocked` | You chose to block this visitor's network. The slider tells them. |
| `site-locked` | Attack mode is set to "Block everyone". |
| `quota-exceeded` | The account has a monthly limit and has reached it. Free accounts have none. |
| `account-suspended` | The account is suspended. |
| `challenge-expired` | The check took too long or was already used. |
| `verification-failed` | Your policy refused this visitor. |
| `network-error` | Sentinel couldn't be reached. |
| `maintenance` | An operator has paused new checks. |
| `script-load-failed` | React, Vue and Svelte only: the widget script didn't load. |

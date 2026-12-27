# Policies and levels

A policy decides how much work a check needs and when to refuse it. The visitor only ever slides. Every site has a default policy, and any `action` can have its own.

## Protection levels

Three buttons in the console fill in everything for you.

| Level | Effect | Cost |
|---|---|---|
| **Everyday** | Most people pass at once. If something looks off, the device does extra work. Clear automation is refused. | Ordinary visitors notice nothing |
| **Strict** | Every device does the extra work, and it takes less to be refused | Some real people are turned away |
| **Shield** | Strict, with more work and a second look at every browser | A few seconds of waiting on slower phones, and more real people turned away |

Even Shield isn't a guarantee. It makes abuse slower and catches more of it.

## Fine-tuning

| Setting | Default | Meaning |
|---|---|---|
| Mode | Adaptive | **Adaptive** decides for each visitor. **Extra work** always uses Level 2. **Second look** always uses Level 3. |
| Extra device work | When something looks off | When a visitor gets Level 2: the device works for a second or two longer. |
| Second look | Never | When a visitor gets Level 3: twice the work of Level 2, then the browser is checked again. |
| Refuse | Clear automation | When the slider turns red. |
| Token lifetime | 300 s | How long your server has to redeem a token. |
| If replay protection is down | Refuse | See [failure modes](failure-modes.md). |

Start with the defaults and watch **Verification Analytics** for a week. Something an ordinary person could also cause costs a second of work and is never a refusal by itself. **Be careful with the stricter choices for Refuse.** They turn away real people, more so on shared office and mobile networks.

We don't publish what is checked or how it adds up, here or anywhere else. That would help bots more than it helps you.

Level 2 makes abuse more expensive. It doesn't tell a person from a bot that hides, so keep your own limits on anything valuable.

## Networks

Under **Networks** you decide how your site treats Tor, VPNs, data centres and proxies. The default treats everyone alike. You can also:

- count it as one small warning sign,
- ask for extra device work, with or without a second look,
- block it.

You can always allow or always block single addresses and ranges. An address you allow skips these rules and attack mode, but automation there is still caught.

Many ordinary people use a VPN, so blocking them loses real visitors. Extra work costs them a second or two instead. The page shows how many of your checks came from each kind in the last week, so look before you choose. The lists are public and never complete: proxies in people's homes aren't on them. iCloud Private Relay is never treated as a VPN.

## Attack mode

One switch, for a time you choose or until you turn it off.

| Setting | Effect |
|---|---|
| **Harden** | Every visitor does the most work and gets a second look, and it takes less to be refused. |
| **Block everyone** | No check passes, including your own bots. Tokens made just before stop working. Only addresses you always allow get through. |

Sentinel protects forms. It can't absorb a flood of ordinary page loads: your host or a service in front of it does that.

## Check the level on your server

If an action needs Level 2, say so on the server as well. A visitor who completed Level 1 for another action can't then get through by accident.

```ts
const check = await sentinel.verify(token, { action: "checkout", minLevel: 2 });
```

## Rate limits

Each site has a limit per network per minute (default 60) and in total per minute (default 6,000). A network is one IPv4 address or an IPv6 /56. Schools, offices and mobile carriers put many people behind one address, so be generous with the first.

Only the limit per network refuses anyone. Above the total, every check needs more work but none is refused, so an attacker can't use your limit to lock your visitors out.

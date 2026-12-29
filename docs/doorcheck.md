# Find the forms bots can use

`doorcheck` is a free command that reads your website’s code and lists every form a bot could fill in: sign-up, login, password reset, contact, comments and more. It works with any CAPTCHA, or none.

You need [Node.js](https://nodejs.org) 20 or newer. Open a terminal in your project’s folder and run:

```bash
npx sentinel-captcha@1.0.0
```

You don’t need an account, and nothing leaves your computer. The number at the end is one exact version, so a later one never runs on your computer unless you choose it.

## What it tells you

| It says | It means |
|---|---|
| OPEN | A form bots like, with no check |
| HALF | The page shows a CAPTCHA, but no code asks whether it was passed. A bot can skip it |
| CHECKED | The page shows a CAPTCHA, and your code asks for the answer |
| HOSTED | Another company, such as Formspree or Netlify, receives the form |
| LOOK | It can’t tell what the form is for |

It also warns you when the name of a variable says that a secret is sent to every visitor, such as `NEXT_PUBLIC_CAPTCHA_SECRET`.

## Let your AI close the doors

This prints instructions you can paste into Cursor, Claude Code, Lovable or another assistant:

```bash
npx sentinel-captcha@1.0.0 --prompt
```

They tell it to check the answer on your server, and never to ask you for a secret key.

## Check it automatically

With `--ci` the command fails when a door is open, so you hear about it before a new form goes live:

```bash
npx sentinel-captcha@1.0.0 --ci
```

`--json` gives the result as data.

## What it can’t see

It reads code and makes a good guess. It can’t see:

- a rate limit, a firewall or a plugin that already protects the form
- forms built without a `<form>` tag
- code in another repository, so `HALF` can be wrong if your server lives elsewhere

It leaves out folders for signed-in people, such as `dashboard` and `settings`, as well as tests and libraries. It never opens `.env` files.

Use it on your own code. It doesn’t visit websites.

## Next

- [Five steps against form spam](form-spam.md)
- [Add Sentinel, free and without puzzles](quickstart.md)

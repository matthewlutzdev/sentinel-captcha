# Add it with your AI

Use Claude, ChatGPT, Cursor, Copilot or another assistant that can edit your project? Give it one prompt and it can put both pieces in place.

1. Open **Install** in the [console](https://sentinelcaptcha.com/dashboard/install) and press **Copy the prompt**. Your own site key and domain verification code are already in it. Both are public.
2. Paste it to your assistant, with your project open.
3. Put your secret in your server's settings yourself, as `SENTINEL_SECRET`. **Never paste the secret into a chat.** The prompt tells the assistant not to ask for it, not to open your `.env` files, and not to repeat a secret it finds.
4. Publish, then slide on your own page. **Install** shows whether your server checked the result.
5. Press **Verify** next to your domain. The assistant has already added the line that proves it.

Using a builder such as Lovable or Bolt? See [Lovable, Bolt, Replit and v0](ai-builders.md).

Read what your assistant changed before you publish it. The usual mistake is leaving out the server check, and without that the slider protects nothing.

## For AI assistants

- [llms.txt](https://sentinelcaptcha.com/llms.txt) is a short summary with the prompt.
- [AGENTS.md](https://github.com/matthewlutzdev/sentinel-captcha/blob/main/AGENTS.md) has instructions for coding agents, next to complete code for each language.
- [llms-full.txt](https://sentinelcaptcha.com/llms-full.txt) is all of this documentation as plain text.

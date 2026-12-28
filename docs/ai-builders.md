# Add a CAPTCHA to a Lovable, Bolt, Replit or v0 app

Apps made with an AI builder often go live with a sign-up form that any script can fill in. Sentinel adds a slider to that form. The builder writes the code, and you put in one secret yourself.

## What you need

- A free [Sentinel account](https://sentinelcaptcha.com/signup), with your app's address added as a website. Use the address people really visit, such as `my-app.lovable.app` or your own domain.
- An app with a **backend**: a server, or a function that runs on one. The slider alone doesn't protect a form. Something the visitor can't change has to check the result.

## The steps

1. In Sentinel, open [Install](https://sentinelcaptcha.com/dashboard/install) and press **Copy the prompt**. Your public site key is already in it.
2. Paste it into your builder's chat.
3. Put your Sentinel secret into the builder's own place for secrets, named `SENTINEL_SECRET`. **Never paste it into the chat.**
4. Publish, open your app at its real address, and slide.
5. Look at **Install** again. It shows whether your backend really checked the result.

## Where the secret goes

| Builder | Where to look | Add this to the prompt |
|---|---|---|
| Lovable | The project's **Secrets** | "Check the token in an edge function, and only create the account there if it passes." |
| Bolt | The secrets or environment variables of the backend you connected, such as Supabase | "Check the token in a server function, not in the browser." |
| Replit | The app's **Secrets** | "Check the token in the server route that handles the form." |
| v0 | **Environment variables** of the project | "Check the token in a server action or route handler." |

These tools change often, so a menu may have moved. A name that starts with `VITE_` or `NEXT_PUBLIC_` is sent to every visitor, so never use one for the secret.

## If the app uses Supabase sign-in

When the page calls Supabase directly to create an account, a bot can call it directly too and skip your form. Ask your builder to do the sign-up in an edge function that checks the slider first, and to turn off public sign-ups in Supabase so that function is the only way in.

## It doesn't show up?

- **The preview looks empty.** Builders show previews on a different address. Test at the published one, or add the preview's address to your website in Sentinel too.
- **"This website isn't allowed".** The address in the browser isn't on your list. Add it under [Websites](https://sentinelcaptcha.com/dashboard/websites).
- **It slides, but Install says the server never checked.** Ask your builder: "Show me the code that sends the token to `/v1/siteverify`, and make sure the form stops if it fails."

These names belong to their owners. Sentinel isn't connected to them.

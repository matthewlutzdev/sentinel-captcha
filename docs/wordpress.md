# Add a CAPTCHA to WordPress

Stop spam comments, fake registrations and password guessing on a WordPress site with one slide and no puzzles. It takes a few minutes and no code.

## Install it

1. [Create a free account](https://sentinelcaptcha.com/signup) and add your website. You get a site key and a secret.
2. [Download the plugin](https://sentinelcaptcha.com/sentinel-wordpress.zip).
3. In WordPress open **Plugins** → **Add New** → **Upload Plugin**, choose the file, then **Install Now** and **Activate**.
4. Open **Settings** → **Sentinel**, paste your site key and secret, and save.

## What it protects

| Form | Protected |
|---|---|
| Sign-in, registration and lost password | Yes |
| Password sign-in through XML-RPC, which programs use to skip the sign-in page | Turned off. [Application passwords](https://wordpress.org/documentation/article/application-passwords/) still work |
| Comments | Yes |
| Contact Form 7 | Yes, every form |
| WPForms | Yes, every form. Tested with the free version |
| WooCommerce sign-in, registration and lost password | Yes, including sign-in at the checkout |
| WooCommerce checkout itself, Gravity Forms, Elementor Forms | Not yet |

Each of the two can be turned off under **Settings** → **Sentinel**. Do that for WooCommerce if your theme has its own sign-in form and the slider doesn't show there, because customers couldn't sign in otherwise.

**On WooCommerce, update to version 0.5.0.** Older versions didn't check the shop's own sign-in form, and refused its lost password form because the slider was missing there.

`[sentinel action="contact"]` shows the slider in any other form. It only protects that form if the code that handles it also calls `sentinel_verify_check( 'contact' )`.

**It starts once both keys are saved.** Until then every form goes through as before, and a red message on your admin pages says so.

## If you use the WordPress app or another program

Sign in to it with an application password. In WordPress open **Users** → **Profile** → **Application Passwords**, type a name and press **Add**. Your own password works only on the sign-in page, where the slider is.

## Try it

Open your site in a private window and leave a comment, or send yourself a message. The check appears under **Live** in your dashboard within seconds.

## Change how it looks

Set the size and words under [Design](https://sentinelcaptcha.com/dashboard/editor) in your dashboard. More in [Customize the slider](customize.md).

## Keep the secret out of the database

Put it in `wp-config.php` instead:

```php
define( 'SENTINEL_SITE_KEY', 'sk_…' );
define( 'SENTINEL_SECRET', 'ss_…' );
```

If you lock yourself out of sign-in, rename the plugin's folder to turn it off.

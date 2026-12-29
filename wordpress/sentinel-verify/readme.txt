=== Sentinel Verify ===
Contributors: matthewlutzdev
Tags: captcha, spam, login, comments, contact form 7
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.4.1
License: MIT
License URI: https://opensource.org/license/mit

A CAPTCHA with one slide and no puzzles, for sign-in, registration, comments and Contact Form 7.

== Description ==

Visitors slide once, or press a key. There are no pictures to click on. Your server then asks Sentinel whether the result is good before it accepts the form.

It protects:

* Sign-in, registration and lost password
* Comments
* Every Contact Form 7 form
* Password guessing through XML-RPC. Application passwords still work there

`[sentinel action="contact"]` shows the slider in another form. It only protects that form if the code that handles it also calls `sentinel_verify_check( 'contact' )`.

You need a free account at [sentinelcaptcha.com](https://sentinelcaptcha.com/signup). Checks are free and unlimited.

== External services ==

This plugin connects to Sentinel, a CAPTCHA service at sentinelcaptcha.com. It can't work without it, and nothing is sent until you save your site key and secret.

* **In the visitor's browser:** pages with a protected form load the slider from `https://api.sentinelcaptcha.com/v1/widget.js`. The slider sends Sentinel your site key, how it was used, and technical details about the browser. As with any web request, Sentinel also sees the visitor's IP address.
* **From your server:** when a protected form is sent, your website sends your secret, the visitor's one-time token and the name of the form to `https://api.sentinelcaptcha.com/v1/siteverify`. What the visitor typed into the form isn't sent.

[Terms](https://sentinelcaptcha.com/terms) and [privacy policy](https://sentinelcaptcha.com/privacy).

== Installation ==

1. Create a free account at [sentinelcaptcha.com](https://sentinelcaptcha.com/signup) and add your website. You get a site key and a secret.
2. Install and activate this plugin.
3. Open Settings, then Sentinel, paste both keys and save.

Until both keys are saved, every form goes through as before, and a message on your admin pages says so.

== Frequently Asked Questions ==

= I use the WordPress app. Will it still work? =

Yes, with an application password. Open Users, then Profile, then Application Passwords to make one. Your own password works only on the sign-in page.

= Can I keep the secret out of the database? =

Yes. Define `SENTINEL_SITE_KEY` and `SENTINEL_SECRET` in `wp-config.php`.

= What happens if Sentinel can't be reached? =

You choose under Settings, then Sentinel: hold the form back, which is the default, or let it through.

= I locked myself out =

Rename the plugin's folder to turn it off.

== Changelog ==

= 0.4.1 =
* A description of what is sent to Sentinel, and details for the plugin directory.

= 0.4.0 =
* Stops password guessing through XML-RPC.
* Warns you when a key is missing.
* Only talks to Sentinel over HTTPS.

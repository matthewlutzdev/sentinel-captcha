# cURL: the check on your server

**Any terminal or shell script.** This is the whole API. Any language that can send an HTTPS request can use it. Keep --data-urlencode: the token comes from the visitor, and must never be pasted into JSON or a -d text by hand.

```bash
curl -s "https://api.sentinelcaptcha.com/v1/siteverify" \
  --data-urlencode "secret=$SENTINEL_SECRET" \
  --data-urlencode "response=$TOKEN" \
  --data-urlencode "action=signup"
```

**Continue only when the answer says "success": true**

```bash
{"success":true, "action":"signup", "receipt":"…", "proof":"…"}
```

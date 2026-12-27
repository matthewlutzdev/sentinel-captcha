# cURL: the check on your server

**Any terminal or shell script.** This is the whole API. Any language that can send an HTTPS request can use it.

```bash
curl -s "https://api.sentinelcaptcha.com/v1/siteverify" \
  -H "content-type: application/json" \
  -d "{\"secret\":\"$SENTINEL_SECRET\",\"response\":\"$TOKEN\",\"action\":\"signup\"}"
```

**Continue only when the answer says "success": true**

```bash
{"success":true, "action":"signup", "receipt":"…", "proof":"…"}
```

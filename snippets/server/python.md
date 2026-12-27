# Python: the check on your server

**sentinel.py, a new file next to your app.** Paste all of it. No packages to install.

```python
import json, os, urllib.error, urllib.request

def check_sentinel(token):
    data = json.dumps({"secret": os.environ["SENTINEL_SECRET"], "response": str(token or ""), "action": "signup"}).encode()
    request = urllib.request.Request("https://api.sentinelcaptcha.com/v1/siteverify", data, {"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(request, timeout=5) as r:
            return json.load(r)
    except urllib.error.HTTPError as e:
        try:
            return json.load(e)
        except ValueError:
            return {"success": False}
    except (OSError, ValueError):
        return {"success": False}
```

**The function that handles your form. The check comes first**

```python
from sentinel import check_sentinel  # top of the file

# Flask
@app.post("/signup")
def signup():
    if not check_sentinel(request.form.get("sentinel-response")).get("success"):
        return "Please slide to verify, then try again.", 403
    # your existing code continues here

# Django: the same check, first thing in your view
#   if not check_sentinel(request.POST.get("sentinel-response")).get("success"):
#       return HttpResponseForbidden("Please slide to verify, then try again.")
```

# Go: the check on your server

**sentinel.go, a new file in the same folder as your handler.** Paste all of it. Change package main if your folder uses another name.

```go
package main

import (
	"bytes"
	"encoding/json"
	"net/http"
	"os"
	"time"
)

type SentinelCheck struct {
	Success bool   `json:"success"`
	Proof   string `json:"proof"`
	Receipt string `json:"receipt"`
}

var sentinelHTTP = &http.Client{Timeout: 5 * time.Second}

func CheckSentinel(token string) (check SentinelCheck) {
	body, _ := json.Marshal(map[string]string{"secret": os.Getenv("SENTINEL_SECRET"), "response": token, "action": "signup"})
	res, err := sentinelHTTP.Post("https://api.sentinelcaptcha.com/v1/siteverify", "application/json", bytes.NewReader(body))
	if err != nil {
		return
	}
	defer res.Body.Close()
	if json.NewDecoder(res.Body).Decode(&check) != nil {
		return SentinelCheck{}
	}
	return
}
```

**The first lines of the handler your form posts to**

```go
if !CheckSentinel(r.FormValue("sentinel-response")).Success {
	http.Error(w, "Please slide to verify, then try again.", http.StatusForbidden)
	return
}
```

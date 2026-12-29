// Package sentinel verifies Sentinel tokens on your server. Standard library only.
package sentinel

import (
	"bytes"
	"context"
	"crypto/rand"
	"encoding/hex"
	"encoding/json"
	"errors"
	"io"
	"net/http"
	"regexp"
	"strings"
	"time"
)

type Client struct {
	Secret   string
	APIURL   string       // defaults to https://api.sentinelcaptcha.com
	HTTP     *http.Client // defaults to a client with a 5 second timeout
	FailOpen bool         // accept a non-empty token when Sentinel is unreachable
}

type Expect struct {
	Action   string
	Hostname string
	MinLevel int
	MinScore int // 0 to 100, higher is stricter; 0 leaves it to your policy
}

type Risk struct {
	Band string `json:"band"`
}

// Agent is one of your own bots, let through with a key you gave it.
type Agent struct {
	Name string `json:"name"`
}

type Result struct {
	Success     bool     `json:"success"`
	Errors      []string `json:"error-codes"`
	ChallengeTS string   `json:"challenge_ts"`
	Hostname    string   `json:"hostname"`
	Action      string   `json:"action"`
	CData       string   `json:"cdata"`
	Level       int      `json:"level"`
	Score       int      `json:"score"` // 0 to 100 in steps of ten, higher is better
	Risk        Risk     `json:"risk"`
	Agent       *Agent   `json:"agent"` // set when this was one of your own bots, not a visitor
	Degraded    bool     `json:"degraded"`
	Unavailable bool     `json:"-"` // Sentinel could not be reached; FailOpen decided Success
}

// The secret is only ever sent encrypted, or to this same machine.
var safeURL = regexp.MustCompile(`(?i)^https://|^http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(/|$)`)

var defaultHTTP = &http.Client{Timeout: 5 * time.Second}

// Verify reports a failed check in Result, not as an error. The error is for misuse, such as a missing secret.
func (c *Client) Verify(ctx context.Context, token string, want Expect) (Result, error) {
	if c.Secret == "" {
		return Result{}, errors.New("sentinel: secret is required")
	}
	if c.APIURL != "" && !safeURL.MatchString(c.APIURL) {
		return Result{}, errors.New("sentinel: APIURL must start with https://")
	}
	if token == "" {
		return Result{Errors: []string{"missing-input-response"}}, nil
	}
	id := make([]byte, 16)
	if _, err := rand.Read(id); err != nil {
		return Result{}, err
	}
	in := map[string]any{"secret": c.Secret, "response": token, "idempotency_key": hex.EncodeToString(id)}
	if want.Action != "" {
		in["action"] = want.Action
	}
	if want.Hostname != "" {
		in["hostname"] = want.Hostname
	}
	if want.MinScore != 0 {
		in["min_score"] = want.MinScore
	}
	body, err := json.Marshal(in)
	if err != nil {
		return Result{}, err
	}
	api, client := c.APIURL, c.HTTP
	if api == "" {
		api = "https://api.sentinelcaptcha.com"
	}
	if client == nil {
		client = defaultHTTP
	}
	for attempt := 0; attempt < 2; attempt++ {
		req, err := http.NewRequestWithContext(ctx, http.MethodPost, strings.TrimRight(api, "/")+"/v1/siteverify", bytes.NewReader(body))
		if err != nil {
			return Result{}, err
		}
		req.Header.Set("Content-Type", "application/json")
		res, err := client.Do(req)
		if err != nil {
			continue
		}
		var out Result
		err = json.NewDecoder(io.LimitReader(res.Body, 1<<20)).Decode(&out)
		res.Body.Close()
		if err != nil || res.StatusCode >= 500 {
			continue
		}
		if out.Success && out.Agent == nil && out.Level < want.MinLevel {
			out.Success, out.Errors = false, []string{"level-too-low"}
		}
		return out, nil
	}
	return Result{Success: c.FailOpen, Degraded: c.FailOpen, Unavailable: true, Errors: []string{"service-unavailable"}}, nil
}

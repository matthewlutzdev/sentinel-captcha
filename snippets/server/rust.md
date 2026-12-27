# Rust: the check on your server

**src/sentinel.rs, a new file.** Run cargo add ureq@2 --features json and cargo add serde_json, then paste all of it.

```rust
use std::time::Duration;

pub fn check(token: &str) -> bool {
    let body = serde_json::json!({
        "secret": std::env::var("SENTINEL_SECRET").unwrap_or_default(),
        "response": token,
        "action": "signup",
    });
    match ureq::post("https://api.sentinelcaptcha.com/v1/siteverify").timeout(Duration::from_secs(5)).send_json(body) {
        Ok(r) => r.into_json::<serde_json::Value>().map(|v| v["success"] == true).unwrap_or(false),
        Err(_) => false,
    }
}
```

**The first lines of the handler your form posts to**

```rust
mod sentinel; // top of main.rs

// Axum. The check waits for the network, so it runs on a blocking thread.
let ok = tokio::task::spawn_blocking(move || sentinel::check(&token)).await.unwrap_or(false);
if !ok { return Err(StatusCode::FORBIDDEN); }
```

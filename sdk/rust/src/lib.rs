//! Server-side verification for Sentinel. Blocking; call it from `spawn_blocking` in async servers.
use serde::{Deserialize, Serialize};
use std::time::Duration;

#[derive(Debug, Default, Deserialize)]
pub struct Risk {
    pub band: String,
}

/// One of your own bots, let through with a key you gave it.
#[derive(Debug, Default, Deserialize)]
pub struct Agent {
    pub name: String,
}

#[derive(Debug, Default, Deserialize)]
pub struct Verification {
    pub success: bool,
    #[serde(default, rename = "error-codes")]
    pub errors: Vec<String>,
    pub hostname: Option<String>,
    pub action: Option<String>,
    pub cdata: Option<String>,
    #[serde(default)]
    pub level: u8,
    pub risk: Option<Risk>,
    /// Set when this was one of your own bots, not a visitor.
    pub agent: Option<Agent>,
    #[serde(default)]
    pub degraded: bool,
    /// Sentinel could not be reached; `fail_open` decided `success`.
    #[serde(skip)]
    pub unavailable: bool,
}

#[derive(Default)]
pub struct Expect<'a> {
    pub action: Option<&'a str>,
    pub hostname: Option<&'a str>,
    pub min_level: u8,
    /// 0 to 100, higher is stricter. `None` leaves it to your policy.
    pub min_score: Option<u8>,
}

#[derive(Serialize)]
struct Body<'a> {
    secret: &'a str,
    response: &'a str,
    idempotency_key: String,
    #[serde(skip_serializing_if = "Option::is_none")]
    action: Option<&'a str>,
    #[serde(skip_serializing_if = "Option::is_none")]
    hostname: Option<&'a str>,
    #[serde(skip_serializing_if = "Option::is_none")]
    min_score: Option<u8>,
}

pub struct Client {
    secret: String,
    url: String,
    fail_open: bool,
    agent: ureq::Agent,
}

impl Client {
    pub fn new(secret: impl Into<String>) -> Self {
        let agent = ureq::Agent::config_builder()
            .timeout_global(Some(Duration::from_secs(5)))
            .http_status_as_error(false)
            .build()
            .into();
        Self { secret: secret.into(), url: "https://api.sentinelcaptcha.com".into(), fail_open: false, agent }
    }
    /// Panics unless the address starts with https://, so the secret is never sent unencrypted. Plain http works on this same machine only.
    pub fn api_url(mut self, url: &str) -> Self {
        let (low, local) = (url.to_lowercase(), ["localhost", "127.0.0.1", "[::1]"]);
        let host = low.strip_prefix("http://").and_then(|r| r.split('/').next()).unwrap_or("");
        let ok = low.starts_with("https://") || local.iter().any(|h| host.strip_prefix(h).is_some_and(|p| p.is_empty() || (p.starts_with(':') && p[1..].bytes().all(|b| b.is_ascii_digit()))));
        assert!(ok, "sentinel: api_url must start with https://");
        self.url = url.trim_end_matches('/').into();
        self
    }
    pub fn fail_open(mut self, yes: bool) -> Self {
        self.fail_open = yes;
        self
    }
    /// A failed check is a value, not an error. An empty token always fails, even with `fail_open`.
    pub fn verify(&self, token: &str, expect: Expect) -> Verification {
        if token.is_empty() {
            return Verification { errors: vec!["missing-input-response".into()], ..Default::default() };
        }
        let body = Body {
            secret: &self.secret,
            response: token,
            idempotency_key: uuid::Uuid::new_v4().to_string(),
            action: expect.action,
            hostname: expect.hostname,
            min_score: expect.min_score,
        };
        for _ in 0..2 {
            let Ok(mut res) = self.agent.post(format!("{}/v1/siteverify", self.url)).send_json(&body) else { continue };
            if res.status().is_server_error() {
                continue;
            }
            let Ok(mut out) = res.body_mut().read_json::<Verification>() else { continue };
            if out.success && out.agent.is_none() && out.level < expect.min_level {
                out.success = false;
                out.errors = vec!["level-too-low".into()];
            }
            return out;
        }
        Verification { success: self.fail_open, degraded: self.fail_open, unavailable: true, errors: vec!["service-unavailable".into()], ..Default::default() }
    }
}

"""Server-side verification for Sentinel. Standard library only, Python 3.9+."""
from __future__ import annotations

import json
import re
import urllib.error
import urllib.request
import uuid
from dataclasses import dataclass, field
from typing import Any, Optional


@dataclass(frozen=True)
class Result:
    success: bool
    errors: list = field(default_factory=list)
    unavailable: bool = False
    data: dict = field(default_factory=dict)

    def __bool__(self) -> bool:
        return self.success


class Sentinel:
    def __init__(self, secret: str, api_url: str = "https://api.sentinelcaptcha.com", timeout: float = 5.0, fail_open: bool = False):
        if not secret:
            raise ValueError("secret is required")
        if not re.match(r"https://|http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?(/|$)", api_url, re.I):
            raise ValueError("api_url must start with https://")
        self._secret, self._api, self._timeout, self._fail_open = secret, api_url.rstrip("/"), timeout, fail_open

    def verify(self, token: Optional[str], *, action: Optional[str] = None, hostname: Optional[str] = None, min_level: int = 1, min_score: Optional[int] = None) -> Result:
        """Never raises for a failed check or an outage. An empty token always fails, even with fail_open."""
        if not token:
            return Result(False, ["missing-input-response"])
        body: dict[str, Any] = {"secret": self._secret, "response": token, "idempotency_key": str(uuid.uuid4())}
        if action is not None:
            body["action"] = action
        if hostname is not None:
            body["hostname"] = hostname
        if min_score is not None:
            body["min_score"] = min_score
        request = urllib.request.Request(f"{self._api}/v1/siteverify", json.dumps(body).encode(), {"Content-Type": "application/json", "User-Agent": "sentinel-verify-python/0.1"})
        for _ in range(2):
            try:
                try:
                    with urllib.request.urlopen(request, timeout=self._timeout) as response:
                        data = json.load(response)
                except urllib.error.HTTPError as error:
                    if error.code >= 500:
                        continue
                    data = json.load(error)
            except (OSError, ValueError):
                continue
            if data.get("success") is True and not data.get("agent") and data.get("level", 0) < min_level:
                return Result(False, ["level-too-low"], data=data)
            return Result(data.get("success") is True, data.get("error-codes", []), data=data)
        return Result(self._fail_open, ["service-unavailable"], unavailable=True)

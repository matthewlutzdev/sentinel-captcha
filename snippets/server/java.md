# Java: the check on your server

**Sentinel.java, a new file in the same package as your controller.** Paste all of it and add your package line at the top. Java 11 or later.

```java
import java.net.URI;
import java.net.http.*;
import java.time.Duration;

public final class Sentinel {
  private static final HttpClient HTTP = HttpClient.newBuilder().connectTimeout(Duration.ofSeconds(5)).build();

  public static boolean check(String token) {
    // Tokens are letters, digits and - _ . only, so nothing else is worth sending.
    if (token == null || !token.matches("[\\w.-]{1,8192}")) return false;
    String body = "{\"secret\":\"" + System.getenv("SENTINEL_SECRET") + "\",\"response\":\"" + token + "\",\"action\":\"signup\"}";
    try {
      HttpRequest request = HttpRequest.newBuilder(URI.create("https://api.sentinelcaptcha.com/v1/siteverify"))
          .timeout(Duration.ofSeconds(5)).header("Content-Type", "application/json")
          .POST(HttpRequest.BodyPublishers.ofString(body)).build();
      // Status 200 is only ever sent for a token that passed.
      HttpResponse<String> response = HTTP.send(request, HttpResponse.BodyHandlers.ofString());
      return response.statusCode() == 200 && response.body().startsWith("{\"success\":true");
    } catch (InterruptedException e) {
      Thread.currentThread().interrupt();
      return false;
    } catch (java.io.IOException e) {
      return false;
    }
  }
}
```

**The controller method that handles your form**

```java
// Spring
@PostMapping("/signup")
public ResponseEntity<String> signup(@RequestParam("sentinel-response") String token) {
  if (!Sentinel.check(token)) return ResponseEntity.status(403).body("Please slide to verify, then try again.");
  // your existing code continues here
}
```

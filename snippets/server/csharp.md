# C#: the check on your server

**Sentinel.cs, a new file in your project.** Paste all of it. .NET 6 or later.

```csharp
using System.Net.Http.Json;
using System.Text.Json;

public static class Sentinel
{
    private static readonly HttpClient Http = new() { Timeout = TimeSpan.FromSeconds(5) };

    public static async Task<bool> CheckAsync(string? token)
    {
        try
        {
            var response = await Http.PostAsJsonAsync("https://api.sentinelcaptcha.com/v1/siteverify", new Dictionary<string, string?>
            {
                ["secret"] = Environment.GetEnvironmentVariable("SENTINEL_SECRET"),
                ["response"] = token ?? "",
                ["action"] = "signup",
            });
            var check = await response.Content.ReadFromJsonAsync<JsonElement>();
            return check.GetProperty("success").GetBoolean();
        }
        catch (Exception e) when (e is HttpRequestException or TaskCanceledException or JsonException or KeyNotFoundException)
        {
            return false;
        }
    }
}
```

**The endpoint your form posts to**

```csharp
// ASP.NET Core
app.MapPost("/signup", async (HttpRequest request) =>
{
    var form = await request.ReadFormAsync();
    if (!await Sentinel.CheckAsync(form["sentinel-response"])) return Results.Text("Please slide to verify, then try again.", statusCode: 403);
    // your existing code continues here
    return Results.Ok();
});
```

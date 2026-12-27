# Elixir: the check on your server

**lib/sentinel.ex, a new file.** Paste all of it. Elixir 1.14 or later, with the jason package Phoenix already has. Add :inets and :ssl to extra_applications in mix.exs.

```elixir
defmodule Sentinel do
  def check(token) do
    body = Jason.encode!(%{secret: System.fetch_env!("SENTINEL_SECRET"), response: to_string(token), action: "signup"})
    ssl = [verify: :verify_peer, cacerts: :public_key.cacerts_get(), depth: 4,
           customize_hostname_check: [match_fun: :public_key.pkix_verify_hostname_match_fun(:https)]]

    with {:ok, {{_, 200, _}, _, reply}} <-
           :httpc.request(:post, {~c"https://api.sentinelcaptcha.com/v1/siteverify", [], ~c"application/json", body}, [timeout: 5000, ssl: ssl], body_format: :binary),
         {:ok, %{"success" => true} = check} <- Jason.decode(reply) do
      {:ok, check}
    else
      _ -> :error
    end
  end
end
```

**The controller action that handles your form**

```elixir
# The first lines of the Phoenix action your form posts to
def create(conn, params) do
  case Sentinel.check(params["sentinel-response"]) do
    {:ok, _check} -> save(conn, params) # your existing code
    :error -> conn |> put_status(403) |> text("Please slide to verify, then try again.")
  end
end
```

# Ruby: the check on your server

**app/lib/sentinel.rb in Rails, or a new file next to your app.** Paste all of it. No gems to install.

```ruby
require "json"
require "net/http"

module Sentinel
  def self.check(token)
    uri = URI("https://api.sentinelcaptcha.com/v1/siteverify")
    http = Net::HTTP.new(uri.host, uri.port)
    http.use_ssl = uri.scheme == "https"
    http.open_timeout = http.read_timeout = 5
    body = { secret: ENV.fetch("SENTINEL_SECRET"), response: token.to_s, action: "signup" }.to_json
    JSON.parse(http.post(uri.path, body, "Content-Type" => "application/json").body)
  rescue SystemCallError, SocketError, IOError, Timeout::Error, OpenSSL::SSL::SSLError, JSON::ParserError
    { "success" => false }
  end
end
```

**The first lines of the action that handles your form**

```ruby
# The first lines of the Rails action your form posts to
unless Sentinel.check(params["sentinel-response"])["success"]
  return render plain: "Please slide to verify, then try again.", status: :forbidden
end
```

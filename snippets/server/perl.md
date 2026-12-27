# Perl: the check on your server

**Sentinel.pm, a new file next to your script.** Paste all of it. An https address also needs the IO::Socket::SSL module.

```perl
package Sentinel;
use strict; use warnings;
use HTTP::Tiny; use JSON::PP;

sub check {
    my ($token) = @_;
    my $res = HTTP::Tiny->new(timeout => 5, verify_SSL => 1)->post("https://api.sentinelcaptcha.com/v1/siteverify", {
        headers => { "Content-Type" => "application/json" },
        content => encode_json({ secret => $ENV{SENTINEL_SECRET}, response => "" . ($token // ""), action => "signup" }),
    });
    my $check = eval { decode_json($res->{content}) };
    return $check && $check->{success} ? 1 : 0;
}
1;
```

**The first lines of the script your form posts to**

```perl
use lib "."; use Sentinel;

unless (Sentinel::check(scalar $cgi->param("sentinel-response"))) {
    print $cgi->header(-status => 403), "Please slide to verify, then try again.";
    exit;
}
```

import assert from "node:assert/strict";
import { execFileSync, spawnSync } from "node:child_process";
import { mkdirSync, mkdtempSync, readFileSync, rmSync, symlinkSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { test } from "node:test";
import { formsIn, prompt, report, scan } from "./index.mjs";
const site = (files, fn) => { const d = mkdtempSync(join(tmpdir(), "doors-")); try { for (const [f, t] of Object.entries(files)) { mkdirSync(dirname(join(d, f)), { recursive: true }); writeFileSync(join(d, f), t); } return fn(d); } finally { rmSync(d, { recursive: true, force: true }); } };
const kinds = (s) => formsIn(s).map((f) => f.kind), run = (...a) => spawnSync(process.execPath, [new URL("index.mjs", import.meta.url).pathname, ...a], { encoding: "utf8" });
const LOGIN = '<form action="/login"><input name="email"><input type="password" name="password"><button>Sign in</button></form>', CONTACT = '<form method="post"><input name="email" type="email"><textarea name="message"></textarea></form>';

test("knows what a form is for", () => {
  assert.deepEqual(kinds(LOGIN), ["Login"]); assert.deepEqual(kinds(CONTACT), ["Contact"]);
  assert.deepEqual(kinds('<form><input type="email"><input type="password"><input type="password" name="confirm"></form>'), ["Sign-up"]);
  assert.deepEqual(kinds('<form action="/register"><input type="email"><input type="password"></form>'), ["Sign-up"]);
  assert.deepEqual(kinds('<form action="/forgot"><input type="email"></form>'), ["Password reset"]);
  assert.deepEqual(kinds('<form><input type="email"><button>Join</button></form>'), ["Newsletter"]);
  assert.deepEqual(kinds('<form id="comments"><textarea name="comment"></textarea></form>'), ["Comment"]);
  assert.deepEqual(kinds('<form><input type="file"></form>'), ["Upload"]); assert.deepEqual(kinds('<form><PaymentElement /><input name="name"></form>'), ["Checkout"]);
});
test("the name of the file helps", () => {
  const of = (file, s) => formsIn(s, file).map((f) => f.kind)[0], mail = '<form><input type="email" name="email"></form>', pass = '<form><input type="password"><input type="password"></form>';
  assert.equal(of("a/ForgotPassword.tsx", mail), "Password reset"); assert.equal(of("EmailSignIn.tsx", mail), "Login"); assert.equal(of("Footer.tsx", mail), "Newsletter"); assert.equal(of("ResetPassword.vue", pass), "Password reset"); assert.equal(of("UpdatePassword.tsx", pass), "Form"); assert.equal(of("Editor.js", '<form><textarea name="body"></textarea></form>'), "Form");
});
test("leaves alone what no bot wants, and what is commented out", () => {
  for (const s of ['<form action="/search"><input type="search" name="q"></form>', '<form method="get"><select name="sort"></select></form>', '<form action="/logout" method="post"><input type="hidden" name="csrf"><button>Sign out</button></form>', `<!-- ${LOGIN} -->`, `{/* ${LOGIN} */}`, `  // ${LOGIN}`, "<formula><input></formula>", "a form"]) assert.deepEqual(kinds(s), [], s);
});
test("reads React and Vue, with arrow functions in the tag", () => {
  const s = 'export default () => (\n  <form onSubmit={(e) => { if (a > b) go(e) }} className="x">\n    <Input type="email" name="email" />\n    <Textarea name="message" />\n  </form>\n)'; assert.deepEqual(formsIn(s).map((f) => [f.kind, f.line]), [["Contact", 2]]);
  assert.deepEqual(kinds('<template><form @submit.prevent="go"><input v-model="p" type="password"></form></template>'), ["Login"]); assert.equal(formsIn(LOGIN + CONTACT).length, 2);
});
test("open, half, checked and hosted", () => {
  const box = (c) => CONTACT.replace("</form>", `${c}</form>`), state = (files) => site(files, (d) => scan(d).doors.map((x) => x.state));
  assert.deepEqual(state({ "a.html": CONTACT }), ["open"]); assert.deepEqual(state({ "a.html": CONTACT.replace("<form", "<!-- no captcha yet --><form") }), ["open"]);
  for (const c of ['<div class="sentinel" data-sitekey="k"></div>', '<div class="g-recaptcha"></div>', '<div class="h-captcha"></div>', '<div class="cf-turnstile"></div>', "<altcha-widget></altcha-widget>", "<Turnstile siteKey={k} />", "<Sentinel sitekey={k} />", "<MyCaptcha />"]) {
    assert.deepEqual(state({ "a.jsx": box(c) }), ["half"], c); assert.deepEqual(state({ "a.jsx": box(c), "api/send.py": 'requests.post("https://x/siteverify", data=d)' }), ["checked"], c);
  }
  assert.deepEqual(state({ "a.jsx": box("<Turnstile />"), "api.js": "// TODO call siteverify" }), ["half"]); assert.deepEqual(state({ "a.html": CONTACT.replace("<form", '<form action="https://formspree.io/f/x"') }), ["elsewhere"]);
  site({ "a.html": box('<input name="honeypot">') }, (d) => assert.match(report(scan(d)), /stops only simple bots/));
});
test("forms for signed-in people, and ones it can't place, aren't called open", () => {
  site({ "app/dashboard/x.html": LOGIN, "app/(protected)/y.html": CONTACT, "src/pages/admin.vue": CONTACT, "a.html": '<form method="post"><input name="colour"></form>', "administrators.html": LOGIN }, (d) => { const r = scan(d); assert.deepEqual([r.inside, r.look, r.open], [3, 1, 1]); assert.match(report(r), /Left out: 3 forms/); assert.ok(!prompt(r).includes("a.html:1 (Form)")); });
  assert.deepEqual(kinds('<form onSubmit={go}><p>Allow checkout bots</p><textarea name="x"></textarea></form>'), ["Form"]);
});
test("a secret in a public variable is named, and no value is ever shown", () => {
  site({ "a.ts": 'const k = process.env.NEXT_PUBLIC_CAPTCHA_SECRET ?? "ss_topsecretvalue"; const ok = process.env.CAPTCHA_SECRET;', ".env": "VITE_X_SECRET=dontread" }, (d) => { const r = scan(d); assert.deepEqual(r.leaks.map((l) => l.name), ["NEXT_PUBLIC_CAPTCHA_SECRET"]); for (const t of [report(r), prompt(r), JSON.stringify(r)]) assert.ok(!/topsecret|dontread/.test(t)); });
});
test("stays in the folder, skips libraries and tests, and can't be made to write to the terminal", () => {
  site({ "a.html": LOGIN }, (other) => site({ "node_modules/x/a.html": LOGIN, "tests/a.html": LOGIN, "b.test.jsx": LOGIN, ".next/a.html": LOGIN, "big.html": LOGIN + " ".repeat(1_000_001), "x\u001b[2Jy.html": LOGIN }, (d) => { symlinkSync(other, join(d, "link")); symlinkSync(join(other, "a.html"), join(d, "l.html")); const r = scan(d); assert.equal(r.doors.length, 1); assert.deepEqual(r.unread, ["big.html"]); assert.ok(!report(r).includes("\u001b")); assert.ok(!prompt(r).includes("\u001b")); }));
});
test("has no way to reach the network", () => { const code = readFileSync(new URL("index.mjs", import.meta.url), "utf8"); assert.ok(!/\bfetch\s*\(|node:(http|https|net|dns|tls|dgram|child_process)|\beval\s*\(|import\s*\(|writeFile/.test(code)); });
test("awkward files don't slow it down", () => {
  for (const s of ["<form ".repeat(20_000), "<form>".repeat(5000), "<!--".repeat(100_000), `<form>${"<input ".repeat(50_000)}`, "{/*".repeat(100_000), "<form {".repeat(5000), `<form>${"<selectinput".repeat(20_000)}</form>`, "a".repeat(900_000), " ".repeat(900_000), "\n".repeat(900_000), `<form><input type="email">`.repeat(30_000), `<form><input type="email"></form>\n`.repeat(20_000), "<_".repeat(400_000)]) { const t = Date.now(); formsIn(s); assert.ok(Date.now() - t < 4000, `${s.slice(0, 12)} took ${Date.now() - t} ms`); }
});
test("the command", () => {
  site({ "a.html": LOGIN }, (d) => { assert.equal(run(d).status, 0); assert.match(run(d).stdout, /1 of 1 door on your site looks open to bots/); assert.equal(run(d, "--ci").status, 1); assert.equal(JSON.parse(run(d, "--json").stdout).open, 1); assert.match(run(d, "--prompt").stdout, /a\.html:1 \(Login\)/); });
  site({ "a.txt": "x" }, (d) => { assert.equal(run(d, "--ci").status, 0); assert.match(run(d).stdout, /No pages or code found/); }); for (const a of [["--nope"], ["/no/such/folder"], [".", "."]]) assert.equal(run(...a).status, 2); assert.equal(run("--help").status, 0);
});

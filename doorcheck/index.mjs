#!/usr/bin/env node
// doorcheck: finds the forms in your code that a bot could fill in. It reads files in one folder and prints what it found.
// Nothing leaves your computer: there is no network code here, and .env files are never opened. No dependencies.
import { readdirSync, readFileSync, realpathSync, statSync } from "node:fs";
import { join, relative, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const SKIP = new Set(["node_modules", "vendor", "dist", "build", "out", "coverage", "target", "venv", "__pycache__", "bower_components", "test-results"]);
const PAGE = /\.(html?|jsx?|tsx?|mjs|cjs|vue|svelte|astro|php|erb|ejs|hbs|twig|liquid|njk|jinja2?|cshtml|razor|mdx)$/i;
const CODE = /\.(jsx?|tsx?|mjs|cjs|vue|svelte|astro|php|py|rb|go|java|kt|cs|rs|ex|exs)$/i;
const TEST = /(\.(test|spec|stories)\.\w+$)|(^|[\\/])(__tests__|tests?|e2e|cypress|fixtures|__mocks__)[\\/]/i;
const MOST = 1_000_000, FILES = 50_000;

/** Signs that a page shows a check for bots. */
const SHOWN = [
  ["Sentinel", /sentinelcaptcha\.com|class(Name)?=["'{`]+sentinel\b|<Sentinel\b|sentinel-(widget|response)/],
  ["reCAPTCHA", /g-recaptcha|recaptcha\/(api|enterprise)|grecaptcha|<re_?captcha\b|react-google-recaptcha/i],
  ["hCaptcha", /h-captcha|hcaptcha\.com|<hcaptcha\b/i],
  ["Turnstile", /cf-turnstile|challenges\.cloudflare\.com|<(Vue)?Turnstile\b/i],
  ["ALTCHA", /<altcha-widget|<Altcha\b/i], ["Friendly Captcha", /frc-captcha|friendly-challenge|friendlycaptcha/i],
  ["BotID", /\bBotIdClient\b|botid\/client/], ["Arkose", /arkoselabs|funcaptcha/i], ["Procaptcha", /procaptcha/i],
  ["a CAPTCHA", /<\w*Captcha\w*\b|\b(name|id|class|className)=["'][^"']*captcha/i],
];
/** Signs that a server asks whether the check was passed. */
const ASKED = /siteverify|recaptcha_?enterprise|createAssessment|checkBotId|verifySolution|verify_?(captcha|turnstile|hcaptcha|recaptcha|sentinel)|sentinel[_-]verify|(captcha|turnstile|sentinel)\w*\.verify\s*\(|arkose[\w./-]*verify|procaptcha[\w./-]*verify/i;
const TRAP = /honey_?-?pot|\bhp_\w+|bot-field/i;
/** The company that receives these forms filters them itself, or says it does. */
const HOSTED = [["Netlify", /data-netlify|netlify(=|\s|>)/i], ["Formspree", /formspree\.io/i], ["Typeform", /typeform\.com/i], ["HubSpot", /hsforms|hubspot/i], ["Mailchimp", /list-manage\.com/i], ["Basin", /usebasin\.com/i], ["Google Forms", /docs\.google\.com\/forms/i], ["Tally", /tally\.so/i]];
/** A secret with one of these beginnings is sent to every visitor by the build tool. */
const LEAK = /\b(?:NEXT_PUBLIC|NUXT_PUBLIC|EXPO_PUBLIC|REACT_APP|VITE|GATSBY|PUBLIC)_[A-Z0-9_]*(?:SECRET|PRIVATE_KEY)[A-Z0-9_]*\b/g;
const RISK = {
  "Sign-up": "fake accounts", "Login": "password guessing with leaked lists", "Password reset": "floods of reset emails, sent in your name", "Contact": "spam in your inbox",
  "Comment": "spam links on your pages", "Checkout": "testing stolen cards", "Newsletter": "fake addresses that hurt your sender reputation", "Upload": "junk filling your storage", "Form": "junk submissions",
};

/** Comments become spaces, so that line numbers stay right and a mention in a comment isn't mistaken for a check. */
const without = (s, from, to) => { let out = "", at = 0; for (;;) { const a = s.indexOf(from, at), b = a < 0 ? -1 : s.indexOf(to, a + from.length); if (b < 0) return out + s.slice(at); out += s.slice(at, a) + s.slice(a, b + to.length).replace(/[^\n]/g, " "); at = b + to.length; } };
const quiet = (s) => without(without(without(s, "<!--", "-->"), "{/*", "*/}"), "<%--", "--%>").replace(/^[ \t]*\/\/.*$/gm, (c) => " ".repeat(c.length));
const lineOf = (s, i) => { let n = 1; for (let k = s.indexOf("\n"); k !== -1 && k < i; k = s.indexOf("\n", k + 1)) n++; return n; };

/** Pages that people only reach once they have signed in, going by their folder. Bots mostly don't. */
const INSIDE = /(^|[\\/])[([]?(dashboard|admin|backoffice|account|settings|profile|\w*account-?_?forms?|console|portal|internal|authenticated|authed|protected|private)[)\]]?([\\/.]|$)/i;
/** What a form is for, or null when a bot gains nothing from it: searches, sign-out buttons, forms without anything to fill in. */
export function kindOf(tag, body, file = "") {
  const name = file.split(/[\\/]/).pop() ?? "", all = tag + body, fields = (body.match(/<(\w*(?:input|field|textarea|select|upload)\w*)\b(?![^>]{0,1500}type=["'{]+(?:hidden|submit|button)["'}]+)/gi) ?? []).filter((f) => !/fieldset|optgroup|selectitem|selectvalue|selecttrigger|selectcontent|fieldlabel|fielderror/i.test(f)).length;
  if (!fields) return null;
  const password = (body.match(/type=["'{]+password/gi) ?? []).length, email = /type=["'{]+email|name=["'{]+\w*e-?mail/i.test(body);
  if (/role=["'{]+search|type=["'{]+search|name=["'{]+(q|query|search|s)["'}]/i.test(all) && !password && !email) return null;
  if (/method=["'{]+get\b/i.test(tag) && !password && !email) return null;
  if (/card-?number|cc-(number|exp|csc)|CardElement|PaymentElement/i.test(all) || /checkout/i.test(tag)) return "Checkout";
  if (/(update|change|confirm)-?_?password/i.test(name)) return "Form";
  if (/forgot|reset-?_?password|password-?_?reset/i.test(name) || (/forgot|reset-?_?password|password-?_?reset/i.test(all) && password !== 1)) return "Password reset";
  if (password > 1 || (password && /sign-?_?\s?up|register|create (an |your )?account|new-password/i.test(all))) return "Sign-up";
  if (password || (email && /(sign|log)-?_?in/i.test(name))) return "Login";
  if (/sign-?_?\s?up\b|register|create (an |your )?account/i.test(tag + (body.match(/<button[\s\S]{0,300}/i)?.[0] ?? "")) && email) return "Sign-up";
  if (/type=["'{]+file/i.test(body)) return "Upload";
  if (/<textarea|<\w*textarea/i.test(body)) return /comment|review|reply/i.test(name + all) ? "Comment" : email || /contact|message|enquir|inquir|feedback/i.test(name + all) ? "Contact" : "Form";
  if (/newsletter|subscribe|waitlist/i.test(all) || (email && fields === 1)) return "Newsletter";
  return "Form";
}
/** Every form in one page of code. */
export function formsIn(source, file = "") {
  const s = quiet(source), found = [], re = /<form\b/gi, page = SHOWN.find(([, r]) => r.test(s)); let m, tries = 0;
  while (tries++ < 200 && (m = re.exec(s))) { // 200 in one file is plenty, and keeps a strange file from taking long
    // The end of the opening tag: the first > that isn't inside quotes, braces or an arrow function.
    let i = m.index, deep = 0, quote = ""; for (; i < s.length && i < m.index + 20_000; i++) { const c = s[i]; if (quote) { if (c === quote) quote = ""; } else if (c === '"' || c === "'" || c === "`") quote = c; else if (c === "{") deep++; else if (c === "}") deep--; else if (c === ">" && deep <= 0 && s[i - 1] !== "=") break; }
    const tag = s.slice(m.index, i + 1), rest = s.slice(i + 1, i + 1 + 50_000), e = rest.search(/<\/form\s{0,20}>/i), body = rest.slice(0, e < 0 ? 20_000 : e), kind = kindOf(tag, body, file); re.lastIndex = i + 1;
    if (!kind) continue;
    const shown = SHOWN.find(([, r]) => r.test(tag + body)) ?? page, host = HOSTED.find(([, r]) => r.test(tag));
    found.push({ line: lineOf(s, m.index), kind, check: shown?.[0] ?? null, trap: TRAP.test(tag + body), hosted: host?.[0] ?? null });
  }
  return found;
}
/** Looks through a folder. Links to other places aren't followed. */
export function scan(folder) {
  const root = resolve(folder), doors = [], leaks = [], seen = new Set(); let files = 0, asked = false, cut = false; const unread = [];
  const walk = (dir) => {
    let list; try { list = readdirSync(dir, { withFileTypes: true }).sort((a, b) => a.name.localeCompare(b.name)); } catch { unread.push(relative(root, dir)); return; }
    for (const d of list) {
      if (files >= FILES) { cut = true; return; }
      const path = join(dir, d.name), rel = relative(root, path);
      if (d.isDirectory()) { if (!SKIP.has(d.name) && !d.name.startsWith(".")) walk(path); continue; }
      if (!d.isFile() || d.name.startsWith(".") || !(PAGE.test(d.name) || CODE.test(d.name)) || /\.min\.\w+$/.test(d.name) || TEST.test(rel)) continue;
      let text; try { if (statSync(path).size > MOST) { unread.push(rel); continue; } text = readFileSync(path, "utf8"); } catch { unread.push(rel); continue; }
      files++; const s = quiet(text); if (!asked && CODE.test(d.name) && ASKED.test(s)) asked = true;
      if (PAGE.test(d.name)) for (const f of formsIn(text, rel)) doors.push({ file: rel, ...f });
      for (const [name] of s.matchAll(LEAK)) if (!seen.has(name)) { seen.add(name); leaks.push({ file: rel, line: lineOf(s, s.indexOf(name)), name }); }
    }
  };
  walk(root);
  for (const d of doors) d.state = d.hosted && !d.check ? "elsewhere" : !d.check && INSIDE.test(d.file) ? "inside" : !d.check ? (d.kind === "Form" ? "look" : "open") : asked ? "checked" : "half";
  const count = (x) => doors.filter((d) => d.state === x).length;
  return { files, doors, leaks, unread, cut, open: count("open"), half: count("half"), checked: count("checked"), elsewhere: count("elsewhere"), look: count("look"), inside: count("inside") };
}

/** Names of files and variables come from somebody's disk, so nothing in them may steer the terminal. */
const safe = (s) => String(s).replace(/[\u0000-\u001f\u007f-\u009f\u200b-\u200f\u2028-\u202e\u2066-\u2069]/g, "?");
const s_ = (n, one, many = `${one}s`) => `${n} ${n === 1 ? one : many}`;
export function report(r, color = false) {
  const c = (n) => (t) => (color ? `\u001b[${n}m${t}\u001b[0m` : t), red = c("1;31"), yellow = c("1;33"), green = c("1;32"), dim = c(2), bold = c(1), out = [""];
  const say = { open: [red("OPEN   "), (d) => `${RISK[d.kind][0].toUpperCase()}${RISK[d.kind].slice(1)}.${d.trap ? " It has a hidden trap field, which stops only simple bots." : ""}`], half: [yellow("HALF   "), (d) => `Shows ${d.check}, but nothing here asks whether it was passed.`], checked: [green("CHECKED"), (d) => `${d.check}, and your code asks for the answer.`], look: [dim("LOOK   "), () => "Can’t tell what it’s for. Fine if only signed-in people see it."], elsewhere: [dim("HOSTED "), (d) => `${d.hosted} receives it. Look at its spam settings.`] };
  if (!r.doors.length) out.push(bold(r.files ? "No forms found that a bot would want." : "No pages or code found in this folder."), dim(`Read ${s_(r.files, "file")}. Forms built without a <form> tag aren't seen.`));
  else {
    const bad = r.open + r.half, all = bad + r.checked + r.elsewhere; out.push(bold(bad ? `${bad} of ${s_(all, "door")} on your site ${bad === 1 ? "looks" : "look"} open to bots` : all ? "No open doors found" : "No doors found that bots usually try"), "");
    for (const k of ["open", "half", "elsewhere", "checked", "look"]) for (const d of r.doors.filter((x) => x.state === k)) out.push(`  ${say[k][0]}  ${bold(d.kind.padEnd(14))} ${safe(d.file)}:${d.line}`, `           ${dim(say[k][1](d))}`);
  }
  if (r.inside) out.push("", dim(`Left out: ${s_(r.inside, "form")} in folders for signed-in people, such as dashboard or settings.`));
  if (r.leaks.length) { out.push("", red(`${s_(r.leaks.length, "secret")} sent to every visitor, going by the name`)); for (const l of r.leaks) out.push(`  ${bold(safe(l.name))}  ${dim(`${safe(l.file)}:${l.line}`)}`); out.push(dim("  A name with this beginning is put into the public page. Rename it, use it only on the server, and replace the secret.")); }
  if (r.open || r.half) out.push("", bold("How to close them"), "  Add any CAPTCHA you like, and ask its server for the answer in your own backend. Rate limits help too.", `  Run it again with ${bold("--prompt")} to get instructions for your AI assistant.`);
  out.push("", dim(`Read ${s_(r.files, "file")}. Nothing left your computer. This reads code and can be wrong: a form may have`), dim("a rate limit, or be protected outside this folder by a plugin, a firewall or another repository."));
  if (r.unread.length || r.cut) out.push(dim(`Not read: ${r.cut ? "everything after the first 50,000 files" : s_(r.unread.length, "file or folder", "files or folders")}.`));
  out.push("", dim("doorcheck is free, by the maker of Sentinel, a CAPTCHA without puzzles: https://sentinelcaptcha.com"), ""); return out.join("\n");
}
export function prompt(r) {
  const bad = r.doors.filter((d) => d.state === "open" || d.state === "half"); if (!bad.length) return "No open doors were found, so there is nothing to fix.\n";
  return `Protect these forms from bots. Work through them one at a time and show me each change.\n\n${bad.map((d) => `- ${safe(d.file)}:${d.line} (${d.kind}): ${d.state === "open" ? "no check at all" : `shows ${d.check}, but the server never verifies it`}`).join("\n")}\n
Rules:
1. Ask me which CAPTCHA I want before adding one. If I have no preference, Sentinel is free and has no puzzles: https://sentinelcaptcha.com/docs/ai-builders
2. Always verify the answer on the server before doing anything else. A check only in the page stops nobody.
3. Never ask me for a secret key, never print one, and never put one in code that reaches the browser. Read it from an environment variable that I set myself.
4. If the check can't be reached, refuse the form with a clear message.
5. Limit how often one address can use the login, sign-up and password reset forms.
`;
}
const HELP = `doorcheck [folder]\n\nFinds the forms in your code that a bot could fill in. Nothing leaves your computer.\n\n  --prompt   instructions for your AI assistant\n  --json     the result as data\n  --ci       exit with 1 if a door is open, for automatic checks\n`;
const me = () => { try { return realpathSync(process.argv[1]) === realpathSync(fileURLToPath(import.meta.url)); } catch { return false; } };
if (me()) {
  const args = process.argv.slice(2), flags = args.filter((a) => a.startsWith("-")), [folder = ".", ...more] = args.filter((a) => !a.startsWith("-")), odd = flags.find((f) => !["--prompt", "--json", "--ci", "--help", "-h"].includes(f));
  if (flags.includes("--help") || flags.includes("-h")) process.stdout.write(HELP);
  else if (odd || more.length) { process.stderr.write(`${odd ? `Unknown option ${safe(odd)}` : "Give one folder"}.\n\n${HELP}`); process.exitCode = 2; }
  else if (!statSync(folder, { throwIfNoEntry: false })?.isDirectory()) { process.stderr.write(`There is no folder called ${safe(folder)}.\n`); process.exitCode = 2; }
  else { const r = scan(folder); process.stdout.write(flags.includes("--json") ? `${JSON.stringify(r, null, 2)}\n` : flags.includes("--prompt") ? prompt(r) : report(r, process.stdout.isTTY && !process.env.NO_COLOR)); if (flags.includes("--ci") && (r.open || r.half || r.leaks.length)) process.exitCode = 1; }
}

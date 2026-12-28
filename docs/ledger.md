# The public ledger

Every accepted check gets a receipt, and receipts are recorded in a chain of blocks that anyone can read. The work visitors' devices do is what seals each block. A block is made when 100 checks are waiting, or after an hour with what there is. A block is never empty.

**We run the ledger, and only we can add to it.** Everyone else can look things up and check the arithmetic. There's nothing to join, no coin, and no way for an outsider to take it over. Checks keep working even if the ledger stops.

## List a website

Open the website in the console and turn on **List on the public ledger**. Once the next block is made, anyone can look up its site key and domains. Its settings and secret are never published.

**This can't be undone completely.** You can delist a site at any time, but earlier blocks still show that it was there. Don't list a private or internal domain.

## Check a receipt

A successful `siteverify` includes a `receipt`. Ask the ledger for its proof:

```bash
curl https://api.sentinelcaptcha.com/ledger/v1/receipts/RECEIPT
```

```json
{
  "status": "recorded",
  "height": 1204,
  "confirmations": 6,
  "settled": false,
  "block": "0000a1…",
  "batch": "7f3c…",
  "proof": [{ "side": "r", "hash": "91be…" }]
}
```

`waiting` means it hasn't reached a block. `settled` turns true after 12 confirmations. To check the proof yourself, start with `sha256("l" + receipt)`. For each step, hash `"n"` followed by the left and right values in hex. The result should equal `batch`, which appears in the block. We keep receipts for 30 days.

## Endpoints

| Request | Returns |
|---|---|
| `GET /ledger/v1/info` | Height, total work and counts |
| `GET /ledger/v1/blocks` | Recent blocks. Page with `before` and `limit`. |
| `GET /ledger/v1/blocks/:hash` | One block in full |
| `GET /ledger/v1/sites?q=` | Listed websites |
| `GET /ledger/v1/receipts/:receipt` | Where a receipt is recorded, and its proof |

## Rules

- A block is found when `sha256(puzzle.index.answer)` is below the target. The puzzle comes from the block's header, so work can't be moved to another block.
- Blocks from before December 2026 can be empty, and stay because later blocks build on them. Difficulty follows the last 20 blocks and changes by at most a factor of two each time.
- Only blocks signed for by our own servers, continuing from the newest block, are added. There is no way to send us one.
- When a block is due and no visitor completes it within a minute, our server uses about 5% of one core to find it itself.

## What it can and can't show

- **It never affects who passes.** Bot decisions don't read the ledger, and a test enforces that.
- **A proof needs no ledger to check.** It is signed, and holds all of its work.
- **It can't show that someone is human,** or that our decision was right.
- **It has one operator: us.** That's why nobody else can take it over, and also why you have to trust us to run it honestly. Keep your proofs. A saved proof and receipt show what was recorded, whatever happens later.

# New client setup (Takeaway Theme storefront looks)

How to turn a copy of the Inkfire master into a client's site. Only Inkfire runs these steps. The owner gets access at the very end.

**Safety:** every command that changes the site refuses to run on the master (`takeaway.inkfire.dev`, plus any extra hosts in the `tt_master_host` option). It also refuses on a copy whose stored home URL does not match the domain it is opened on, which means the search-replace has not happened yet. Commands that only read (`list`, `schema`, `get`, `setup check`) always work.

Run every command as an administrator: `wp --user=<admin> takeaway ...`. Add `--format=json` to any command when an AI agent is driving it over MCP or WP-CLI.

## 1. Duplicate the master

Clone the master to the client's domain or subdomain (host panel clone, or a `wp db export` and file copy). Never work on the master itself.

## 2. Replace the domain

```bash
wp search-replace 'https://takeaway.inkfire.dev' 'https://client-domain.co.uk' --all-tables --precise
wp cache flush
```

## 3. First check

```bash
wp --user=<admin> takeaway setup check
```

The first row, `domain`, must say `ok`. Everything else is a to-do list for the steps below.

## 4. Pick the look

```bash
wp takeaway look list
wp --user=<admin> takeaway look apply burger
```

The customer chooses a preset from the showroom. Only Inkfire switches looks.

## 5. Content, media and menu

```bash
wp --user=<admin> takeaway content schema --format=json        # every editable path, type and current value
wp --user=<admin> takeaway content import client-content.json  # flat {"path": value} map, all or nothing
wp --user=<admin> takeaway content set home.title "Hot, fast, local"
wp --user=<admin> takeaway media import ./shopfront.jpg --to=about.image --alt="The shop on North Street"
wp --user=<admin> takeaway media import ./smash.png --to=product:double-smash:cut
wp --user=<admin> takeaway menu import client-menu.csv --replace-starter
```

- A content import that has any bad path saves nothing and lists every failing path.
- `menu starter <look> [--yes]` loads the look's demo dishes, marked so `setup check` can find them later. Use it only for a sales preview.

## 6. Paid modules

```bash
wp --user=<admin> takeaway features list
wp --user=<admin> takeaway features set loyalty on
```

Roadmap modules cannot be switched on. The front end shows a module only while it is on and its show toggle is on.

## 7. Check again

```bash
wp --user=<admin> takeaway setup check
```

These items must all be `ok` before launch:

- domain
- showroom plugin removed
- no copied orders
- no copied leads
- no demo dishes
- siteurl
- FluentSMTP
- live Stripe
- legal pages
- business details
- search engines allowed

## 8. Hand over

```bash
wp --user=<admin> takeaway handover --owner-email=owner@client.co.uk --name="Owner Name"
```

This creates the owner (or moves an existing user) with the `takeaway_owner` role. It prints a password-reset link and never sets or shows a password. If no module key exists, it prints one once: store it in the Inkfire vault, because owners need it to change modules.

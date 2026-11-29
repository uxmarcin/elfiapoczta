# Elfia Poczta – elfiapoczta.pl

Listy od elfa Psotka: landing, zamówienie z płatnością Stripe (BLIK, Przelewy24, karta, Apple Pay, Google Pay), strona z listami do druku i codzienne przypomnienia mailem.

## Jak to działa

1. Rodzic wypełnia formularz na stronie (`site/index.html`) i przechodzi do płatności Stripe (`site/api/checkout.php`).
2. Dane dziecka zapisują się w metadanych płatności Stripe – nie ma osobnej bazy danych.
3. Po płatności rodzic trafia na `sukces.php`, a webhook (`api/webhook.php`) wysyła mu mail z linkiem do listów.
4. `listy.php` generuje spersonalizowane listy A4 do druku, legitymację, mapę i certyfikat.
5. Codziennie o 18:00 GitHub Actions wywołuje `api/cron.php`, który wysyła mail z listem na jutro.

Treść listów jest w `site/inc/listy-tresc.php`.

## Konfiguracja (jednorazowo)

### 1. Sekrety w GitHubie
Repozytorium → **Settings → Secrets and variables → Actions → New repository secret**:

| Sekret | Skąd |
| --- | --- |
| `FTP_PASSWORD` | hasło do konta `ftp@elfiapoczta.pl` |
| `STRIPE_SECRET_KEY` | Stripe → Developers → API keys → Secret key (`sk_live_…`, do testów `sk_test_…`) |
| `STRIPE_WEBHOOK_SECRET` | Stripe → Developers → Webhooks (krok 3), `whsec_…` |
| `APP_SECRET` | dowolny długi losowy ciąg znaków (podpisuje linki do listów) |
| `CRON_KEY` | inny długi losowy ciąg znaków |
| `RESEND_API_KEY` | opcjonalnie, z resend.com – lepsza dostarczalność maili niż `mail()` hostingu |

W zakładce **Variables** (opcjonalnie): `OWNER_EMAIL` (powiadomienia o zamówieniach), `MAIL_FROM`, `FTP_DIR` (domyślnie wykrywany `public_html`), `FTP_PROTOCOL` (domyślnie `ftps`; jeśli serwer nie obsługuje FTPS, ustaw `ftp`), `FTP_SERVER` (domyślnie `s65.cyber-folks.pl`), `FTP_USERNAME` (domyślnie `ftp@elfiapoczta.pl`).

### 2. Stripe – metody płatności
Stripe → **Settings → Payment methods**: włącz **BLIK**, **Przelewy24**, **Cards**, **Apple Pay**, **Google Pay**. Strona płatności sama pokaże te, które są włączone.

### 3. Stripe – webhook
Stripe → **Developers → Webhooks → Add endpoint**:
- URL: `https://elfiapoczta.pl/api/webhook.php`
- zdarzenia: `checkout.session.completed`, `checkout.session.async_payment_succeeded`

Skopiuj „Signing secret” do sekretu `STRIPE_WEBHOOK_SECRET`.

### 4. Wdrożenie
Każdy push na `main` wysyła katalog `site/` na FTP (`.github/workflows/deploy.yml`). Ręcznie: Actions → „Wdrożenie na FTP” → Run workflow.

## Do uzupełnienia przed startem
- Dane firmy w stopce (`site/index.html`), `regulamin.html` i `polityka-prywatnosci.html` (fragmenty w nawiasach kwadratowych).
- Magiczny pakiet: piosenkę i grę wigilijną wysyłasz ręcznie (przychodzi powiadomienie na `OWNER_EMAIL`).

# SDK-K — Petr Konupka

Finální web pro sdk-k.cz, připravený z návrhu 6. PHP 8.1+ a SMTP; není určený pro statické nasazení na Vercelu.

## Stav

- Vzhled, šest realizací, zvětšování fotografií a informační stránky připravené.
- Google Analytics je vypnuté. Analytický souhlas se nyní nesbírá.
- Formulář má PHP zpracování a SMTP přes `smtp.sdk-k.cz:465` (SMTPS).
- Ostré doručení se musí ověřit na Webkitty se soukromou konfigurací. Bez ní formulář vrací chybu, nikdy falešné potvrzení o odeslání.
- `noindex` zůstává zapnuté do dokončení spuštění.

## Připojení Webkitty

1. V technické zóně vyberte multihosting → Web Files → Git Version Control.
2. Clone URL: `https://github.com/jit-unic/sdk-k.git`
3. Repository Path: nový samostatný adresář pro sdk-k.cz (např. `sdk-k`, pokud se nepoužívá). Nepoužívejte kořen jiného webu.
4. Deployment Branch: `main`. Použijte Update / Deploy a přiřaďte doméně skutečný kořen tohoto repozitáře.
5. Zapněte a ověřte HTTPS. `DirectoryIndex index.php` je připravený v `.htaccess`.

Novější změny se nasazují přes Deploy. Ukončení propojení funkcí Remove může smazat cílový adresář; nepoužívejte jej jako aktualizaci.

## Soukromá konfigurace (jen na serveru)

Vedle adresáře webu, nikoli do něj, vytvořte `sdk-k-private/mail.php` podle `mail.example.php`:

```text
parent/
  sdk-k/                  ← tento repozitář a kořen sdk-k.cz
    index.php
    send.php
  sdk-k-private/          ← mimo kořen webu a mimo Git
    mail.php
    rate/                 ← vytvoří aplikace; musí být zapisovatelný PHP
```

Do `password` vložte heslo schránky `konupka@sdk-k.cz`. Do `rate_secret` samostatný náhodný řetězec alespoň 32 znaků (např. `php -r 'echo bin2hex(random_bytes(32));'`). Omezte oprávnění podle uživatele PHP u hostingu (typicky adresář 700 a soubor 600, pokud PHP běží pod stejným uživatelem).

Skutečný soubor s heslem nikdy nevkládejte do GitHubu, formuláře podpory ani e-mailu. Veřejný je pouze prázdný vzor.

## Nastavení PHP

Rozšíření: `openssl`, `fileinfo`, `session`. Povolit uploady; `upload_max_filesize` alespoň 5M, `post_max_size` alespoň 12M, `max_file_uploads` alespoň 5. PHP 8.1+.

Přílohy: JPG, PNG, WebP, PDF, nejvýše 5, jednotlivě 5 MB a celkem 10 MB. PHP kontroluje skutečný MIME typ. Přílohy se předávají do e-mailu z dočasných souborů PHP; nevzniká veřejná složka uploadů.

## Ověření před spuštěním

- GitHub Actions kontroluje PHP syntax a validaci přes HTTP bez SMTP a bez reálného odesílání.
- Na Webkitty ověřte doručení bez příloh a s přílohami, složku spam a chybový stav při nedostupném SMTP. Potvrzení SMTP není důkaz doručení do schránky.
- Ověřte DKIM/SPF/DMARC, HTTPS a oddělení soukromého adresáře.
- Ověřte retenční nastavení technických logů a zpracovatelské podmínky hostingu.
- Zkontrolujte právní informace vůči skutečnému provozu; po zapojení GA jsou nutné nové informace a souhlasy před načtením měření.
- Po dokončení odstraňte `noindex` z hlavní stránky a případně informačních stránek. Search Console ověřte přes DNS.

## Závislosti a práva

PHPMailer v7.0.0, zdroje ve `vendor/phpmailer/src`, LGPL licence v `vendor/phpmailer/LICENSE`. Fotografie a logo nejsou tímto repozitářem poskytovány k volnému dalšímu užití.

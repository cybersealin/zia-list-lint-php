# zia-list-lint (PHP)

A small PHP library to validate, normalize and de-duplicate URL and domain lists before you import them into **Zscaler Internet Access (ZIA)** custom URL categories or allow/deny lists.

Bad entries (stray schemes, ports, uppercase hosts, duplicates, typos) are a common reason for failed or messy list imports. Linting the list first saves time.

## Install

```bash
composer require cybersealin/zia-list-lint
```

## Usage

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use CyberSeal\ZiaListLint\Linter;

$lines = file('urls.txt', FILE_IGNORE_NEW_LINES);
$result = Linter::lint($lines);

print_r($result['valid']);      // cleaned, unique entries
print_r($result['invalid']);    // line number, entry and reason
print_r($result['duplicates']); // entries that appeared more than once
```

## What it does

- Removes `http://` / `https://`, query strings, fragments and ports
- Lowercases hostnames and trims trailing slashes
- Keeps wildcard-style entries such as `.example.com`
- Skips blank lines and `#` comments
- Reports invalid hosts and duplicates

## Related

- Rust version: [zia-list-lint on crates.io](https://crates.io/crates/zia-list-lint)
- Zscaler deployment and managed services by CyberSeal: https://www.thecyberseal.com/services/zscaler

## License

MIT

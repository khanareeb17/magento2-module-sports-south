# AkStackPro Sports South Integration for Magento 2

Magento 2 extension that connects your store to **Sports South Web Services** and automatically synchronizes product inventory from their API into Magento.

This module fetches on-hand inventory data from Sports South, saves it as CSV files under `var/sport_south/`, and processes those files into Magento using the **AkStackPro Import Inventory** engine. It supports full nightly syncs and incremental hourly delta updates.

---

## Features

- **Sports South API integration** — connects to the Sports South Inventory SOAP/ASMX web service
- **Full inventory sync** — downloads complete on-hand inventory (`OnhandUpdate`)
- **Incremental sync** — downloads only changes since a given date/time (`IncrementalOnhandUpdate`)
- **Automated cron jobs** — configurable nightly and hourly schedules
- **CLI commands** — run sync manually from the command line
- **Batch processing** — configurable batch size for large catalogs
- **Encrypted credentials** — API password stored securely in Magento configuration
- **Debug logging** — optional detailed logging to `var/log/sports_south_inventory_import.log`
- **Ak Stack Pro admin integration** — appears under **Ak Stack Pro → Sports South Integration** in the admin menu

---

## Requirements

| Requirement | Version |
|-------------|---------|
| Magento | 2.4.x (Open Source / Adobe Commerce) |
| PHP | 8.1, 8.2, or 8.3 |
| Sports South account | Valid API credentials (username, customer number, password) |

### Required AkStackPro modules

This module **cannot run standalone**. Install these dependencies first:

| Module | Repository |
|--------|------------|
| **AkStackPro Core** | [github.com/khanareeb17/magento2-module-core](https://github.com/khanareeb17/magento2-module-core) |
| **AkStackPro Import Inventory** | [github.com/khanareeb17/magento2-module-import-inventory](https://github.com/khanareeb17/magento2-module-import-inventory) |

**Install order:**

1. AkStackPro Core
2. AkStackPro Import Inventory
3. AkStackPro Sport South *(this module)*

---

## Installation

### Option A — Composer (recommended)

Add the AkStackPro repository to your Magento `composer.json` (if not already added), then run:

```bash
composer require akstackpro/module-core
composer require akstackpro/module-import-inventory
composer require akstackpro/module-sport-south
```

Then enable and upgrade:

```bash
php bin/magento module:enable AkStackPro_Core AkStackPro_ImportInventory AkStackPro_SportSouth
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento cache:flush
```

### Option B — Manual installation

1. Clone or download the dependent modules into `app/code/AkStackPro/`:

   ```
   app/code/AkStackPro/
   ├── Core/
   ├── ImportInventory/
   └── SportSouth/
   ```

2. Enable and upgrade:

   ```bash
   php bin/magento module:enable AkStackPro_Core AkStackPro_ImportInventory AkStackPro_SportSouth
   php bin/magento setup:upgrade
   php bin/magento cache:flush
   ```

---

## Configuration

Navigate to:

**Admin → Ak Stack Pro → Sports South Integration → Settings**

Or:

**Stores → Configuration → Ak Stack Pro → Sports South Web Services**

| Setting | Description |
|---------|-------------|
| **Enable Module** | Turn the Sports South integration on or off |
| **Inventory API Endpoint** | Sports South API URL (default: `http://webservices.theshootingwarehouse.com/smart/inventory.asmx`) |
| **Username** | Your Sports South API username |
| **Customer Number** | Your Sports South customer number |
| **Password** | Your Sports South API password (stored encrypted) |
| **Source** | Source identifier sent to Sports South (max 6 characters for third-party providers, or your account number) |
| **Batch Size** | Number of records processed per batch (default: `100`) |
| **Cron (Nightly Full Sync)** | Cron expression for full inventory sync (default: `0 0 * * *` — midnight daily) |
| **Cron (Hourly Delta)** | Cron expression for incremental sync (default: `0 * * * *` — every hour) |
| **Debug Logging** | Enable verbose logging for troubleshooting |

> Also configure **Ak Stack Pro → Compass Integration → Settings** (Import Inventory module) for MSI source code, attribute set, and email notifications.

---

## Product setup

Products must be mapped to Sports South using the **`sports_south_id`** product attribute. The module matches API inventory data to Magento products using this attribute.

Ensure your catalog products have the correct `sports_south_id` value before running a sync.

---

## Usage

### Automated sync (cron)

Once enabled and configured, two cron jobs run automatically:

| Cron Job | Type | Default Schedule |
|----------|------|------------------|
| `asp_sports_south_nightly_sync` | Full on-hand update | Daily at midnight |
| `asp_sports_south_hourly_sync` | Incremental delta update | Every hour |

Cron group: `sports_south_inventory_sync` (runs in a separate process).

Verify cron is running on your server:

```bash
php bin/magento cron:run --group=sports_south_inventory_sync
```

### Manual sync (CLI)

**Full inventory sync:**

```bash
php bin/magento asp:sportsouth:setinventory
```

**Incremental sync:**

```bash
php bin/magento asp:sportsouth:setinventoryincremental
```

**Incremental sync with a specific date/time:**

```bash
php bin/magento asp:sportsouth:setinventoryincremental --SinceDateTime="2025-06-15T14:30:00.000-05:00"
```

If `--SinceDateTime` is omitted, today's date is used.

---

## How it works

```
Sports South API
      │
      ▼
Download CSV → var/sport_south/
      │
      ▼
AkStackPro Import Inventory (batch processing)
      │
      ▼
Magento product inventory updated (MSI / catalog inventory)
```

1. The module sends an authenticated request to the Sports South API.
2. The API response is parsed and saved as a CSV file in `var/sport_south/`.
3. The **Import Inventory** module reads and processes the CSV in batches.
4. Product stock quantities are updated in Magento based on `sports_south_id` mapping.

---

## Logging

| Log file | Purpose |
|----------|---------|
| `var/log/sports_south_inventory_import.log` | Sports South sync activity |
| `var/log/inventory_import.log` | CSV import processing (Import Inventory module) |

Enable **Debug Logging** in configuration for more detailed output.

---

## Uninstallation

```bash
php bin/magento module:disable AkStackPro_SportSouth
php bin/magento setup:upgrade
php bin/magento cache:flush
```

To remove via Composer:

```bash
composer remove akstackpro/module-sport-south
```

---

## Support

- **Website:** [https://akstackpro.com](https://akstackpro.com)
- **Issues:** Open a GitHub issue in this repository

---

## License

Proprietary — Copyright © 2026 [AkStackPro](https://akstackpro.com). All rights reserved.

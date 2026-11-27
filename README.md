# Event Icons – Matomo Plugin

## Description

Replace the generic grey event icons in Matomo's **Visitor Log** and **Live (Real-time)** widget with meaningful Material Design icons. Each event category/action pair can be assigned its own icon – from over 2,100 included icons – so you can instantly recognise event types at a glance. Hold **Cmd** (macOS) or **Alt** while clicking an event icon to copy its tooltip text instead of opening the linked page.

### How it works

1. Go to **System → Event Icons** and select a website.
2. Click **Load event types** to detect recent events from the last 90 days.
3. Assign an icon to each category/action pair using the built-in icon picker.
4. Save – the icons update immediately in the visitor log and live widget.

The plugin bundles all Material Design icons as compact JSON path data (~570 KB). Icons are served as static SVG files directly by the web server – no PHP request per icon, no external API calls or dependencies.

### Features

- Individual Material Design icons per event category/action
- Works in Visitor Log and Live (Real-time) widget
- Auto-detects existing event types from recent tracking data
- 2,100+ icons included – searchable picker
- Immediate update – no page reload needed
- Cmd-/Alt-click an event icon to copy its tooltip text
- Lightweight – no external dependencies

## Requirements

- Matomo 6.x (>=6.0.0-b1, <7.0.0-b1)
- PHP 8.1 or newer

For Matomo 5, use the 1.x versions of this plugin (branch `5.x-dev`).

## Installation

1. Copy the `plugins/EventIcons` folder into your Matomo installation:
   ```bash
   cp -r plugins/EventIcons /path/to/matomo/plugins/EventIcons
   ```
2. Go to **System → Plugins** in the Matomo admin and activate **EventIcons**.
3. Clear the Matomo cache: **System → General Settings → Clear cache**.

## Usage

1. Navigate to **System → Event Icons** in the Matomo admin.
2. Select a website and click **Load event types** – detected categories/actions appear in a table.
3. Click the icon cell of a row to open the icon picker. Search or browse, then click an icon to select it.
4. Use **Bulk assign** to set the same icon for multiple rows at once.
5. Click **Save selected** to persist the mapping.

The icons are replaced immediately in the visitor log and live widget – no page reload needed.

## Development with Docker

This repository contains the plugin only; it does not include a Docker Compose file. To run the plugin against a local Matomo instance, create a separate development directory with this structure:

```text
matomo-event-icons-dev/
├── docker-compose.yml
└── plugins/
    └── EventIcons/       # this plugin repository
```

For example:

```bash
mkdir -p matomo-event-icons-dev/plugins
git clone https://github.com/tim-peters/matomo-event-icons-plugin.git \
  matomo-event-icons-dev/plugins/EventIcons
```

Create `matomo-event-icons-dev/docker-compose.yml` with the following contents:

```yaml
services:
  matomo:
    image: matomo:6
    ports:
      - "8080:80"
    environment:
      MATOMO_DATABASE_HOST: db
      MATOMO_DATABASE_DBNAME: matomo
      MATOMO_DATABASE_USERNAME: matomo
      MATOMO_DATABASE_PASSWORD: matomo
    depends_on:
      - db
    volumes:
      - matomo_data:/var/www/html
      - ./plugins/EventIcons:/var/www/html/plugins/EventIcons

  db:
    image: mariadb:10.11
    environment:
      MYSQL_ROOT_PASSWORD: rootpassword
      MYSQL_DATABASE: matomo
      MYSQL_USER: matomo
      MYSQL_PASSWORD: matomo
    volumes:
      - db_data:/var/lib/mysql

volumes:
  matomo_data:
  db_data:
```

Start the development environment from that directory:

```bash
cd matomo-event-icons-dev
docker compose up -d
```

### After `docker compose up -d`

The command downloads the Matomo and MariaDB images if necessary, creates the containers and named volumes, and starts both services in the background. The plugin directory is mounted into the Matomo container, so changes to PHP, Twig, JavaScript, or CSS files are visible without rebuilding the image.

Open [http://localhost:8080](http://localhost:8080). On the first run, Matomo opens its installation wizard. Complete the wizard using the database values from the Compose file:

- Database server: `db`
- Database name: `matomo`
- Database user: `matomo`
- Database password: `matomo`

After Matomo is installed, go to **System → Plugins**, activate **EventIcons**, and then open **System → Event Icons**. The named volumes preserve the Matomo installation and database between restarts. Use `docker compose ps` to check the services and `docker compose logs -f matomo` if the page is not available yet.

For JavaScript changes to appear in the merged asset bundle, clear the Matomo cache:

```bash
docker compose exec matomo sh -c 'rm -rf /var/www/html/tmp/templates_c/* /var/www/html/tmp/assets/* /var/www/html/tmp/cache/*'
```

## Generating test data

After Matomo is installed, you can generate local event data through Matomo's Tracking API. The following example creates 30 events for site ID `1` with several different category/action pairs:

```bash
for i in $(seq 1 30); do
  category=$([ $((i % 3)) -eq 0 ] && printf 'Checkout' || ([ $((i % 2)) -eq 0 ] && printf 'Navigation' || printf 'Video'))
  action=$([ $((i % 3)) -eq 0 ] && printf 'Complete purchase' || ([ $((i % 2)) -eq 0 ] && printf 'Open menu' || printf 'Play'))
  visitor_id=$(printf '%016x' "$i")

  curl -sS -G 'http://localhost:8080/matomo.php' \
    --data-urlencode 'idsite=1' \
    --data-urlencode 'rec=1' \
    --data-urlencode "_id=$visitor_id" \
    --data-urlencode "e_c=$category" \
    --data-urlencode "e_a=$action" \
    --data-urlencode "e_n=Test event $i" \
    --data-urlencode 'url=http://localhost:8080/test-page' \
    --data-urlencode "rand=$i" \
    > /dev/null
done
```

Change `idsite=1` if the test website has a different site ID. After sending the requests, open **System → Event Icons**, select the website, and click **Load event types**. The generated events should appear as category/action pairs. This uses anonymous tracking and is intended only for local development.

## Adding custom icons

The plugin bundles 2,100+ Material Design icons, but you can add custom ones:

1. Place your SVG file in `plugins/EventIcons/icons/material/`.
2. Rebuild `material-paths.json`:
   ```bash
   python3 -c "
   import os, json, re
   paths = {}
   for f in sorted(os.listdir('icons/material')):
       if not f.endswith('.svg'): continue
       name = f[:-4]
       with open(f) as fh: content = fh.read()
       m = re.search(r'<svg[^>]*>(.*?)</svg>', content, re.DOTALL)
       if m: paths[name] = m.group(1).strip()
   with open('icons/material-paths.json', 'w') as fh:
       json.dump(paths, fh, separators=(',', ':'))
   print(f'Extracted {len(paths)} icons')
   ```
3. Sync the static SVG files that are served to the browser:
   ```bash
   php scripts/generate-icons.php
   ```
   Icons are rendered inside a 24x24 viewBox wrapper (same as the previous PHP rendering). Use `--prune` to also remove SVG files that no longer exist in the JSON.
4. Clear the Matomo cache.

## License

GPL-3.0+ (see [LICENSE](LICENSE))

The bundled Material Design icons by Google are licensed under Apache 2.0 (see [NOTICE](NOTICE)).

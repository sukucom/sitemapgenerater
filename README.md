# ProSitemapGen

A professional, queue-based XML Sitemap Generator built in Core PHP. Designed specifically to bypass shared hosting timeout limits (like `max_execution_time`) by using asynchronous JavaScript batching.

## Features

- **Queue-Based Asynchronous Crawling**: Processes URLs in manageable chunks (default 5 pages per AJAX request) preventing server timeouts.
- **Smart URL Normalization**: Automatically converts relative links to absolute, removes `#` fragments, and strips trailing slashes to prevent duplicate SEO entries.
- **Domain Locking**: Only crawls internal links belonging to the starting domain.
- **Dynamic SEO Priorities**: Automatically assigns `<priority>` and `<changefreq>` based on click-depth from the homepage:
  - Homepage (Depth 0): Priority 1.0, Daily
  - Level 1 Pages (Depth 1): Priority 0.8, Weekly
  - Level 2+ Pages (Depth 2+): Priority 0.6, Monthly
- **Scalable XML Generation**: Generates compliant Google Sitemaps (`sitemaps.org/0.9`). If discovered links exceed 50,000, it automatically generates a `sitemapindex` with chunked `.xml` files bundled in a `.zip`.
- **CSV Export**: Easily export tabular crawl data for analysis.
- **Sleek UI**: Modern interface with a live progress bar built on Bootstrap 5.

## Project Structure

```text
/
├── index.php                 # Frontend UI & config form
├── crawler.php               # Backend PHP logic handling AJAX queue & DOM parsing
├── sitemap-generator.php     # Export handler for XML & CSV formats
├── assets/
│   ├── css/style.css         # UI Styling
│   └── js/main.js            # AJAX queue controller & UI interaction
└── tmp/                      # (Git ignored) JSON state files like queue.json, visited.json
```

## Requirements

- PHP 7.4 or PHP 8.x
- cURL extension enabled (fallback to `file_get_contents` available)
- DOM extension enabled (`DOMDocument` for HTML parsing)
- `tmp/` directory must be writable by the web server (e.g., `chmod 777 tmp`)

## Setup Instructions

1. **Clone or Upload**: Place the project files onto your web server (e.g., inside `htdocs` or `public_html`).
2. **Permissions**: The `tmp/` folder must be writable for the queue JSON system to save state during chunks. Run:
   ```bash
   chmod -R 777 tmp/
   ```
3. **Run**: Navigate to `http://your-server.com/sitemapgenerater/index.php` in your browser.
4. **Configure**: Enter a target URL (must include `https://`), set your max links and depth targets, and hit Start!

## Troubleshooting

- **Crawler stuck at 0%**: Check if the `tmp/` folder has correct write permissions.
- **Error Logs**: Enable `file_put_contents` debug logging inside `crawler.php` to trace cURL or HTTP header issues during `fetchUrl()`.

## License

Open-source under the MIT License. Feel free to fork and improve!

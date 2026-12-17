# Youth2Work — PHP/MySQL Edition

Native PHP 8.2+ and MySQL implementation of the documented Youth2Work core workflows. Designed for XAMPP or Apache/PHP hosting.

## Included
- Candidate, employer and administrator roles
- Registration/login with password hashing and session regeneration
- Candidate profile and skills
- Public published-job listings and candidate applications
- External job discovery: embedded Google Programmable Search results (when configured) plus administrator-curated listings with keyword, location and employment-type filters; third-party application links
- Administrator-only external listing management (create, edit, pause, expire and remove) with HTTPS URL validation and optional expiry dates
- Employer verification requests and admin approval/rejection
- Job creation for verified employers
- Private CV upload with file size/type/signature checks and OPSWAT MetaDefender scanning (fail-closed)
- Floating Youth2Work chatbot on every page: quick prompts, mobile-responsive chat panel, CSRF-protected requests, rate limiting and safe local FAQ replies when no AI key is configured
- AI-powered chatbot responses, career coach and CV/job comparison via configurable OpenAI-compatible API
- Light/dark theme switch with browser-local preference persistence and responsive dark-theme styles
- Employer skills-overlap shortlist for employer-owned jobs, with human-review warning
- CSRF tokens, PDO prepared statements, output escaping, security headers, upload path protection

## Requirements
- PHP 8.2 or newer; extensions: pdo_mysql, fileinfo, curl, json, mbstring
- MySQL 8+ or MariaDB 10.5+
- Apache with PHP (XAMPP is suitable)
- Optional: OPSWAT MetaDefender API key and an OpenAI-compatible API key/endpoint

## XAMPP setup
1. Extract the `Youth2Work-PHP` folder to `C:\xampp\htdocs\Youth2Work-PHP`.
2. Start Apache and MySQL.
3. In phpMyAdmin, create database `youth2work` and import `sql/schema.sql`.
4. Copy `.env.example` to `.env` and set DB credentials and API keys. If you do not have an AI API key, the floating chatbot still answers common platform and career questions using built-in guidance; AI-generated replies and CV analysis require the configured AI API. CV uploads remain disabled until OPSWAT scanning is configured.
5. To show live Google-indexed web results inside Youth2Work, obtain a SerpAPI API key and set `SERPAPI_API_KEY` in `.env`. Searches are sent from the PHP server to the search provider; result cards render on the External jobs page and do not redirect the search itself.
6. Ensure `storage/private/cvs` is writable by PHP. The folder contains an `.htaccess` deny rule; keep it outside the public web root in production if possible.
7. Open `http://localhost/Youth2Work-PHP/public/`.
8. Create an account. To configure an administrator, set `YOUTH2WORK_ADMIN_EMAIL` in `.env` to the exact email of the account you want to administer. Log out and back in after configuration.

## Production deployment
- Prefer setting the web document root to the `public/` directory.
- Set `APP_ENV=production`, use HTTPS, strong database credentials, and a private storage directory outside the document root.
- Never commit `.env` or API keys to GitHub.
- Review `docs/SECURITY_AND_LIMITATIONS.md`, privacy notice and terms before accepting real users.
- Configure scheduled retention cleanup and backups before production use.

## Important limitations
This is a new PHP implementation based on the documented system behavior, not a verified byte-for-byte export from AppDeploy. CV text is currently supplied by the candidate in a text field for analysis; automatic PDF/DOCX text extraction is not included. The application provides a basic dashboard and core workflows, not a complete replica of every live UI screen. Test all workflows and API integrations before production.


## New user experience enhancements
- **Chatbot:** Select “Ask Youth2Work” in the bottom-right corner. It supports quick prompts and questions about CVs, interviews, applications, skills and employer verification. Without `AI_API_KEY`, it uses a built-in FAQ response set; with a valid key, it uses the configured AI API. The chatbot does not need or request sensitive personal information.
- **Dark mode:** Use the moon/sun control in the navigation bar. The preference is saved in the current browser using local storage and is not sent to the server.

## Quick verification checklist
1. Open the home page and switch between light and dark mode; refresh and confirm the selected theme persists.
2. Open the chatbot and use one of the suggestion buttons.
3. Ask a common question such as “How can I improve my CV?” with no AI key configured and confirm the local response works.
4. If an AI API key is configured, test a custom question and verify that an API outage produces a friendly error.
5. Test the chatbot at mobile viewport sizes and confirm the panel stays within the screen.
6. Test candidate, employer and admin workflows separately after importing the database.


## Progressive Web App (PWA)
Youth2Work now includes a web app manifest, install icons, a service worker, an offline fallback page, an install-app prompt, and update notification. The service worker deliberately does **not** cache authenticated PHP pages, candidate/employer dashboards, applications, chatbot responses, or private CV files. Only the app shell/static assets are cached; job search, account activity, applications and chatbot use still need an internet connection.

### Install on a device
- **Local XAMPP:** open `http://localhost/Youth2Work-PHP/public/` in a supported browser. `localhost` is treated as a secure context for PWA development.
- **Production:** deploy the `public/` directory as the web document root and enable HTTPS. Service workers and install prompts generally require HTTPS outside localhost.
- **Android/desktop Chrome or Edge:** open the site and select **Install app** when the button appears, or use the browser menu's install option.
- **iPhone/iPad:** open the site in Safari, tap **Share**, then **Add to Home Screen**. iOS may not show the in-page install prompt.

### PWA files
- `public/manifest.webmanifest` — app name, scope, display mode and icons
- `public/sw.js` — conservative static-asset caching and offline navigation fallback
- `public/offline.html` — offline notice
- `public/assets/icons/` — 192px, 512px and maskable app icons

### Verify PWA behaviour
1. Serve the app from `localhost` or HTTPS (not a plain HTTP LAN IP).
2. Open DevTools → Application and confirm the manifest and service worker are detected.
3. Install the app and confirm it opens in standalone display mode.
4. Visit a page, go offline and navigate; the offline notice should appear rather than exposing a cached private page.
5. Go online again and refresh. Confirm the app works normally and the browser can update the service worker.
6. Test on Android and iOS separately; install prompts and support differ by browser.


## External job listings module
- Candidates and visitors can open **External jobs** to search third-party job advertisements by keyword, location and employment type.
- External listings open the original publisher in a new tab. Applications are completed on the external site; Youth2Work does not collect applications for these listings.
- Administrators can use **Manage external jobs** to add, edit, pause, expire or remove listings. Only HTTPS URLs are accepted. Expired listings are automatically hidden from the public page.
- The curated directory is manually managed. In addition, the web-search panel can display results from a configured Google Programmable Search Engine. This does not scrape LinkedIn, Indeed or other job boards, does not guarantee every vacancy is indexed, and does not claim an affiliation with those publishers. Check source-site terms and ensure each listing is legitimate before publishing.
- **New database:** `sql/schema.sql` includes the `external_jobs` table. For an existing installation, import `sql/migration_external_jobs.sql` in phpMyAdmin.

### Free embedded web search (no paid API key)
- The External Jobs page embeds the free Google Programmable Search Element. Applicants search and see results in the Youth2Work page; submitting the search does not redirect them to Google's results page.
- Create a search engine at https://programmablesearchengine.google.com/ and configure its search coverage to include the web, if that option is available for your account. Copy the Search engine ID and set `GOOGLE_PSE_CX=YOUR_ENGINE_ID` in `.env`.
- This is the free Standard Search Element, not the paid Search API. Google documents the Standard Search Element as free, with Google branding/ads possible. Individual result clicks naturally open the original publisher.
- No `SERPAPI_API_KEY` or paid search subscription is required. If `GOOGLE_PSE_CX` is empty, the page shows setup instructions and retains curated listings.
- The search engine's scope/configuration determines coverage; search results do not prove that a vacancy is still open. Applicants must verify closing dates and employer details on the source website.

### External listing test checklist
1. Sign in as the configured administrator and open `?page=external-posts`.
2. Add a listing using a valid HTTPS job URL and a future expiry date.
3. Open `?page=external-jobs` in a logged-out browser and verify it is searchable.
4. Edit the listing, pause it, and confirm paused listings no longer appear publicly.
5. Set an expiry date in the past and confirm the listing is hidden from the public page.
6. Try an `http://` URL and confirm the form rejects it.
7. Confirm candidate users cannot access the admin management page or its POST actions.

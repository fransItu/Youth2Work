# Security and deployment notes

## Implemented safeguards
- Passwords use PHP `password_hash()` / `password_verify()`.
- Session ID is regenerated after sign-in and registration; session cookies are HttpOnly and SameSite=Lax.
- Mutating forms validate a session CSRF token.
- Database access uses PDO prepared statements.
- User-controlled text is HTML-escaped at output.
- Candidate uploads are limited to PDF/DOCX, size checked, MIME/signature checked, and accepted only after OPSWAT returns a clean verdict. Missing scanner credentials or scanner errors fail closed.
- CV records and downloads are owner-scoped and download requires `scan_status=clean`.
- Employers cannot publish jobs or view applicant shortlists until verified by an admin.
- Shortlist scores compare declared skills only and display a human-review warning.

## Before real production use
1. Put `.env` outside source control and set a long random `APP_KEY`.
2. Use HTTPS, secure cookie settings, least-privilege DB credentials and a web root pointing to `public/`.
3. Put `storage/private/cvs` outside the public document root. The `.htaccess` denial is only a secondary safeguard for Apache.
4. Add login throttling, password reset and email verification, audit logs, administrator MFA, employer identity/business checks, backups and monitoring.
5. Add a scheduled retention/deletion policy for CVs, applications and AI analysis history.
6. Review privacy notices and terms with the operator/Information Officer and POPIA counsel. Identify all processors, retention periods, cross-border processing, consent and data-subject request workflows.
7. Validate OPSWAT API response semantics against your specific account/API plan and test malicious, oversized, malformed and scanner-timeout files.
8. Test all workflows on a staging copy. This code package has been syntax-checked, but it has not been fully end-to-end tested against a configured MySQL database or live AI/scanner services.

## Current functional limitations
- CV text is pasted by the candidate; PDF/DOCX text extraction is not implemented.
- Shortlist ranking is based on exact skills-label overlap. AI rationale generation and automated employment decisions are intentionally not implemented in this PHP edition.
- No password reset, email verification, messaging, payment, or automated retention cleanup workflow is included.
- The design provides a responsive core UI but is not a screen-by-screen replica of every AppDeploy page.


## Chatbot and theme additions
- The floating chatbot endpoint checks the session CSRF token, limits message size to 1,200 characters, and applies a simple per-session request interval. This is a basic abuse mitigation, not a replacement for server-side rate limiting at the web server or gateway.
- If no `AI_API_KEY` is configured, the chatbot uses a small built-in FAQ set. When the AI API is enabled, user messages are sent to the configured provider; disclose this processing in the final privacy notice before public launch. Do not paste confidential information into the chatbot.
- Dark-mode preference is stored only in browser local storage. It does not store sensitive data.
- Before production, add stronger rate limits, monitoring, and automated tests; verify that the AI provider and OPSWAT data processing terms align with your privacy and POPIA obligations.

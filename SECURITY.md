# Security Policy

## Reporting a Vulnerability

We take the security of Travel Planner seriously. If you discover a security vulnerability, please follow the steps below.

**DO NOT** open a public GitHub issue. Instead, send a private report.

### How to Report

1. **Email**: Send a detailed report to the repository owner via GitHub's private vulnerability reporting
2. **GitHub**: Use the "Report a vulnerability" link under the repository's Security tab

Please include:
- Description of the vulnerability
- Steps to reproduce
- Potential impact
- Suggested fix (if any)

### Response Timeline

- **24h**: Acknowledgment of receipt
- **72h**: Initial assessment and severity rating
- **7 days**: Fix deployed to production (critical issues)
- **14 days**: Fix deployed (medium/low issues)

---

## Security Measures

The project implements the following security controls:

| Control | Status | Description |
|---------|--------|-------------|
| JWT Authentication | ✅ | HMAC-SHA256 tokens, access (24h) + refresh (7d) |
| 2FA (TOTP) | ✅ | Google Authenticator compatible |
| Rate Limiting | ✅ | 60 requests/min per IP |
| CORS | ✅ | Configurable allowed origins |
| CSP with Nonce | ✅ | Content-Security-Policy with per-request nonces |
| HSTS | ✅ | Enabled in production (max-age=31536000) |
| CSRF Protection | ✅ | Token-based for all mutations |
| Password Hashing | ✅ | Bcrypt (PASSWORD_DEFAULT) |
| Audit Logging | ✅ | All actions logged with IP and user agent |
| SQL Injection | ✅ | Prepared statements via PDO |
| XSS Protection | ✅ | CSP + HTTP headers + output encoding |
| Security Headers | ✅ | X-Frame-Options, X-Content-Type-Options, Referrer-Policy |

---

## Environment Variables

The following environment variables are **critical** and must be kept secret:

- `JWT_SECRET` — Used to sign tokens (generate with `php console key:generate`)
- `OPENWEATHER_API_KEY` — OpenWeatherMap API key
- `EXCHANGE_RATE_API_KEY` — ExchangeRate-API key

**Never commit `.env` files to version control.** Use `.env.example` as a template.

---

## Supported Versions

| Version | Supported |
|---------|-----------|
| 2.x (Angular 18) | ✅ |
| 1.x (Angular 17) | ❌ |

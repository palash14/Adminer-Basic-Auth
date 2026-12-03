# `basic-auth.php` — HTTP Basic authentication

Puts a browser username/password prompt in front of Adminer. Requests without valid credentials get `401 Unauthorized` before Adminer renders anything, so the login page itself is hidden from the public.

This is an extra layer on top of Adminer's own database login, not a replacement for it.

## How it works

The check runs in the plugin's constructor, which Adminer calls while loading `adminer-plugins.php`, before any output is sent.

1. Reads the credentials from `PHP_AUTH_USER` / `PHP_AUTH_PW`.
2. If those are empty (common under PHP-FPM/CGI), decodes the raw `Authorization: Basic …` header from `HTTP_AUTHORIZATION` or `REDIRECT_HTTP_AUTHORIZATION`.
3. Compares username and password with `hash_equals` (constant-time).
4. On mismatch, sends `WWW-Authenticate: Basic realm="…"` with status `401` and stops.

## Setup

1. Place the file in the plugins folder:

   ```
   adminer/
   ├── _adminer.php
   ├── adminer-plugins.php
   └── adminer-plugins/
       └── basic-auth.php
   ```

2. Register it in `adminer-plugins.php`, **first in the list**:

   ```php
   <?php // adminer-plugins.php
   return array(
       new AdminerBasicAuth('admin', 'a-long-random-password'),
       // ...other plugins
   );
   ```

### Parameters

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$username` | string | — | Required username |
| `$password` | string | — | Required password |
| `$realm` | string | `'Adminer'` | Text shown in the browser prompt |

## Security notes

- **Use HTTPS.** Basic auth sends the credentials (base64, not encrypted) with every request.
- **Change the default credentials** before deploying. They are stored in plain text in `adminer-plugins.php`; keep that file out of version control or load the values from environment variables, e.g. `new AdminerBasicAuth(getenv('ADMINER_USER'), getenv('ADMINER_PASS'))`.
- There is no rate limiting; combine with your web server or fail2ban if the page is publicly reachable.
- To log out, close the browser. Browsers cache Basic auth credentials for the session.

## Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| Prompt keeps reappearing with correct credentials | PHP-FPM is not receiving the `Authorization` header | Apache: add `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1` (or `CGIPassAuth On`). nginx: add `fastcgi_param HTTP_AUTHORIZATION $http_authorization;` |
| Other plugins run before the prompt | Plugin is not first in the array | Move `new AdminerBasicAuth(...)` to the top of `adminer-plugins.php` |
| Prompt never appears | Web server already handles auth, or plugin file not loaded | Check that `adminer-plugins/basic-auth.php` exists and the class is registered |

## Requirements

- Adminer **5.x**
- PHP **7.0+**

## License

[Apache License 2.0](https://www.apache.org/licenses/LICENSE-2.0)


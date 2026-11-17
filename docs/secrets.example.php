<?php
// Copy to ../ledobur-secrets.php (one level ABOVE the web root, never inside it) and fill in the values.
// Generate the hash with:  php tools/hash-password.php
// Keys left out fall back to config.json in the web root (kept only so the deploy order does not matter).
return array(
    "username" => "admin",
    "passwordHash" => "$2y$10$replace-with-the-output-of-tools-hash-password",
    "turnstileSecret" => "the NEW Cloudflare Turnstile secret (rotate it first)",
);

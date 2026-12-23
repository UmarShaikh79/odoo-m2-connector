# Security policy

## Supported versions

The connector is in early development. Fixes are made for the latest 0.x release only.

## Reporting a vulnerability

Please do not open a public issue. Use **Security → Report a vulnerability** on the
[GitHub repository](https://github.com/UmarShaikh79/odoo-m2-connector/security/advisories/new), which is private.

Include the module, Magento and Odoo versions, the steps to reproduce and what an attacker could do. Remove API keys,
passwords and customer data from logs and screenshots.

## Running the connector safely

- Connect to Odoo over HTTPS only.
- Give the connector its own Odoo user with only the rights listed in the README, and replace its API key if it may
  have leaked.
- Leave debug logging off unless you are looking into a problem. Logs and stored payloads are masked, but Odoo's error
  messages can still contain a name.
- Give the payload preview permission only to admins who may see customer data.

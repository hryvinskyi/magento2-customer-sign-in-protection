# Sign-in protection and security alerts

Wrong second-step codes lock a customer account the same way wrong passwords do. One network that fails too often is shut out of every account for an hour. The security team gets an email when a customer adds or removes a sign-in method, uses a recovery code, or is locked out.

## What changes for customers

- **One failure count per account.** Every second-step code a customer enters counts as a failed sign-in before it is checked: a code from an authenticator app, a recovery code, any method of the suite. A right code ends the count, as a right password does without a second step.
- **The lock.** When the count reaches **Maximum Login Failures to Lockout Account**, the account is locked for **Lockout Time (minutes)**. Both settings are the platform's own, in **Customers** > **Customer Configuration** > **Password Options**. Failures that arrive together are counted one after the other, so none is lost and exactly one of them locks the account.
- **The two lockout settings are saved only as digits.** The platform reads them without checking them, so a mistyped value such as `10x` would lock after some other number of failures, or not at all. This package refuses to save either one unless it is a whole number of 0 or more written with digits alone, in the admin and through `bin/magento config:set` (also with `--lock-env` or `--lock-config`): `"10x" is not a whole number of 0 or more written with digits alone. 0 turns account locking off.` `0` keeps the platform's meaning and turns account locking off. A value written into `app/etc/env.php` or `app/etc/config.php` by hand, saved by code through the configuration writer, or saved before this package was installed is not checked.
- **A right code at the limit.** The code that reaches the limit locks the account only until it is checked. When it is right, the sign-in goes on, the count and the lock end, and no lock alert is sent.
- **What a locked account can do.** It signs in with no password and checks no second-step code until the lock ends. A sign-in method that also answers a second step, such as a passkey, still opens the session and ends the lock: it cannot be guessed. A method that only signs in, such as a one-time code sent by email, is not refused by this package, and it does not end the lock.
- **A right password alone ends nothing** for a customer with a second step. Without this, someone who knows the password could reset the count between batches of guessed codes.
- **One network, one limit.** Wrong passwords, unknown email addresses and wrong codes from one network count together, across all accounts. An IPv6 network is the /64 the address belongs to. When the network reaches **Failed Sign-ins per Network per Hour**, every password sign-in and every code from it is refused until the hour has passed:

| Where | What the visitor sees |
|---|---|
| The storefront's sign-in form | `Too many failed sign-ins came from your network. Try again later.` |
| The platform's sign-in pop-up | The same message. |
| The second step | The code is not checked; the step is refused with the reason `network_limited`, which the storefront words as the same message. |
| The REST, SOAP and GraphQL customer token requests | The platform's general answer to any refused token request: `The account sign-in was incorrect or your account is disabled temporarily. Please wait and try again later.` |

- **Which network.** The address of the visitor comes from `Hryvinskyi_ClientAddress`: the header named in **Stores** > **Configuration** > **General** > **Web** > **Visitor Address** > **Visitor Address Header**, otherwise the address Magento resolves. A store behind a proxy names the header the proxy sets. Without it, Magento's own resolution is used, which reads a forwarded header a visitor can write: the visitor then chooses the address the limit counts, and the address the alerts name.

## Security alerts

While **Send Security Alerts** is **Yes** for the website, every address in **Security Team Emails** gets one email for each of these events:

| Email | When | What it adds |
|---|---|---|
| **Security Alert: Sign-in Method Added** | A customer adds a passkey, an authenticator app or another method. | The method, its name, the details its package gives (for a passkey: its provider). |
| **Security Alert: Sign-in Method Removed** | A method is removed by the customer, by a staff member in the admin, or by an erasure of the account. | The same, and who removed it: `The customer`, `Staff member <admin user name>`, or `A data erasure of the account`. |
| **Security Alert: Recovery Code Used** | A customer signs in with a recovery code. | How many codes are left. |
| **Security Alert: Account Locked** | An account becomes locked. One email per lock, sent once the lock is final: after the wrong password's count is saved, or once the second-step code that reached the limit is found wrong. A right code at the limit sends none. | What locked it (`Wrong passwords` or `Wrong second-step codes`) and when the lock ends, in UTC. |

Every email names the customer (name, ID, email address, website, customer group) and where the request came from: the network address, the location when configured, the device (for example `Chrome on Windows`), the full user agent, and the time in the store's time zone and in UTC. Values the visitor sent are escaped.

## Configuration

**Stores** > **Configuration** > **Customers** > **Sign-in Methods** > **Protection and Alerts**.

| Setting | Scope | Default | What it does |
|---|---|---|---|
| **Send Security Alerts** | Website | No | Sends the four emails above. |
| **Security Team Emails** | Website | Empty | Who gets every alert. Separate addresses with commas, semicolons or line breaks. An entry that is not an email address is refused on save. |
| **Alert Sender** | Store view | General Contact | Who the emails come from. |
| **Method Added Template**, **Method Removed Template**, **Recovery Code Used Template**, **Account Locked Template** | Store view | The templates above | The email of each event. The email uses the default store view of the customer's website. |
| **Country Header**, **City Header** | Global | Empty | The request headers in which the proxy in front of the store sends the visitor's country and city. Leave them empty when nothing in front of the store sets them: a visitor can send any header. |
| **Failed Sign-ins per Network per Hour** | Website | 30 | The network limit. `0` turns it off. A value that is not a whole number of 0 or more written with digits alone (`30/h`, ` 30 `, `-1`) is refused on save, in the admin and through `bin/magento config:set`; written into `app/etc/env.php` by hand, it gives the default of 30. |

## Requirements

- Magento Open Source or Adobe Commerce 2.4.x. The suite is built and tested on 2.4.9.
- PHP 8.1 to 8.5.
- `hryvinskyi/magento2-customer-sign-in-api` and `-customer-sign-in` ^1.1, `hryvinskyi/magento2-rate-limit` ^1.1, `hryvinskyi/magento2-client-address` ^1.1 and `hryvinskyi/magento2-clock` ^1.0.
- The platform's Backend, Config, Customer, Email, Integration and Store modules.

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-customer-sign-in-protection
bin/magento module:enable Hryvinskyi_CustomerSignInProtection
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

Then set **Send Security Alerts** to **Yes** and fill in **Security Team Emails**. Verify: add a sign-in method to a test account on the storefront. Each team address gets **Security Alert: Sign-in Method Added**.

## Extending

| Contract | Pool, in a global `etc/di.xml` | What a module adds |
|---|---|---|
| `Api\AlertRecipientSourceInterface` | `Hryvinskyi\CustomerSignInProtection\Model\AlertRecipients`, `sources` | More people who get an alert: for example the customer's account manager. An address that two sources name gets one email. |
| `Api\CustomerAlertDetailsInterface` | `Hryvinskyi\CustomerSignInProtection\Model\CustomerAlertDetails`, `providers` | More lines about the customer in every alert. |
| `Api\AccountLockListenerInterface` | `Hryvinskyi\CustomerSignInProtection\Model\Lockout\AccountLockListeners`, `listeners` | Something else to do when an account is locked. The lock tells the cause, the end of the lock and the client. Listeners hear a lock once it is final, after its count is saved, and no customer row is held while they run. |

A source, provider or listener that throws is logged, and the others still run. The browser and platform names of the device come from the `browsers` and `platforms` arguments of `Hryvinskyi\CustomerSignInProtection\Model\UserAgentSummary`: each item is a `pattern` and a `label`, and the first item that matches wins.

## Registrations

| Where | What |
|---|---|
| Sign-in engine | Verification admissions `account_lock` and `network_limit`; verification claim `account_lockout`; sign-in listener `account_lockout`; second-step failure listeners `network_limit` and `account_lock_alert`; factor change listener `security_alert`. |
| Configuration | Backend model `Hryvinskyi\CustomerSignInProtection\Model\Config\Backend\LockoutNumberValue` on the platform's `customer/password/lockout_failures` and `customer/password/lockout_threshold`: a virtual type of the sign-in engine's `Hryvinskyi\CustomerSignIn\Model\Config\Backend\NumberOfZeroOrMore`, whose refusal adds `0 turns account locking off.` The engine's `NumberOfZeroOrMore` on **Failed Sign-ins per Network per Hour**. |
| Plugins | `hryvinskyi_customer_sign_in_record_lock` on `Magento\Customer\Model\AuthenticationInterface::processAuthenticationFailure()`; `hryvinskyi_customer_sign_in_network_limit` on `Magento\Customer\Api\AccountManagementInterface::authenticate()`. |
| Observers | In the `frontend`, `webapi_rest`, `webapi_soap` and `graphql` areas, the platform's `customer_unlock` observer of `customer_customer_authenticated` is disabled, and `hryvinskyi_customer_sign_in_deferred_unlock` takes its place. |
| Email templates | `customer_sign_in_protection_template_factor_added`, `_factor_removed`, `_recovery_code_used`, `_account_locked`. |
| Rate-limit bucket | `customer_sign_in_ip`: failed sign-ins per network, sliding hour. |

The package registers no table, cron job, command, route or ACL resource.

## Tests

Run from the Magento root.

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/CustomerSignInProtection/phpunit.xml.dist`.
- Integration: the platform's harness in `dev/tests/integration`, against its own database, one run at a time. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/CustomerSignInProtection/Test/Integration`.
- Static analysis: PHPStan 2.x at level 10 with the package's `phpstan.neon.dist` and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/CustomerSignInProtection/phpcs.xml.dist app/code/Hryvinskyi/CustomerSignInProtection`.

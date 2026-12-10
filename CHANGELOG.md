# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-10

### Added
- Every second-step code entered counts as a failed sign-in of the account before it is checked, so wrong codes lock
  the account under the platform's own lockout settings. A locked account checks no code. A sign-in that proves a
  second step, a passkey's included, ends the count and the lock; a right password ends it only for a customer with no
  second step. Failures that arrive together, wrong passwords included, are counted one after the other under the
  customer's row lock, so none is lost.
- **Failed Sign-ins per Network per Hour** (website scope, default 30, 0 turns it off; a value that is not a whole
  number of 0 or more is refused on save, and gives 30 when written into `app/etc/env.php`): wrong passwords, unknown email addresses and wrong codes from one network, across
  all accounts. At the limit, password sign-ins and codes from that network are refused until the hour has passed. The storefront's sign-in form and pop-up say
  `Too many failed sign-ins came from your network. Try again later.`; the second step is refused with the reason
  `network_limited`. The visitor's address comes from `hryvinskyi/magento2-client-address`.
- **Send Security Alerts** (website scope, default No): an email to every address in **Security Team Emails** when a
  sign-in method is added or removed, a recovery code is used, or an account is locked, with the customer, the
  network address, the location from configurable headers, the device and the time. One lock alert per lock, sent
  once the lock is final and no customer row is held; a right second-step code that reaches the limit sends none.
- The platform's **Maximum Login Failures to Lockout Account** and **Lockout Time (minutes)**
  (`customer/password/lockout_failures`, `customer/password/lockout_threshold`) are saved only as a whole number of 0
  or more written with digits alone, in the admin and through `bin/magento config:set`; 0 still turns account locking
  off. The refusal reads `"10x" is not a whole number of 0 or more written with digits alone. 0 turns account locking
  off.` Their backend model is a virtual type of the sign-in engine's `NumberOfZeroOrMore`. A value in
  `app/etc/env.php` or `app/etc/config.php` written by hand is not checked.
- **Failed Sign-ins per Network per Hour** is read by the sign-in engine's rule for number settings
  (`Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface`).
- Extension points: alert recipient sources, customer detail lines in the alerts, and account lock listeners.

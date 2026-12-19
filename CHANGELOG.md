# Changelog

## Unreleased

Initial integration for Laravel with typed PHP client injection, local VAT, GST and EORI checks, explicit registration checks, offline testing support and a runnable checkout application.

No version has been released to Packagist.

Registration rules now raise `UnconfirmedRegistration` for simulated or mismatched results. Check `$error->status` to distinguish test mode from a review. Only an unambiguous API format error for the submitted number becomes a customer-facing format message.

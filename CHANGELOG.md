# Changelog

All notable changes to the Tuseme PHP SDK will be documented in this file.

## [1.0.0] - 2026-04-25

### Added
- Initial release of the Tuseme PHP SDK.
- `TusemeClient` with automatic authentication and token refresh.
- `messages->send()` — send SMS to one or more recipients.
- `messages->get()` — check delivery status of a message.
- `messages->list()` — list sent messages with pagination and filtering.
- Built-in retry logic with exponential backoff.
- PHP 8.0+ with cURL transport.

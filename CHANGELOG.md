# Changelog

All notable changes to **balXim** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.2.0] - 2026-10-04

### Added
- Real-time MikroTik RouterOS subscriber online/offline status synchronization command (`mikrotik:sync-online-status`).
- Dynamic live badge indicators for active subscriber connectivity in Filament Subscriber list.
- Legacy maXim billing parity matrix navigation filters for POP index and subscriber list.
- Comprehensive customer self-care portal (`/portal`) for invoice status lookup, payment history, and ticket submission.
- Complete financial accounting subsystem: Daybook, Cash & Bank accounts, Ledger entries, Vouchers, and Cheque tracking.
- FTTH infrastructure tracking: OLT / ONU optical power rules, OLT traps, Switch tree visualizer, and FTTH topological diagram.
- Zone Reseller overdraft limit protection and custom per-zone package rates.

### Changed
- Refactored Subscriber resource tables with high-performance query caching and matrix status filters.
- Optimized MikroTik RouterOS API connection handler with auto-retry and failover support.

---

## [1.1.0] - 2026-09-22

### Added
- Ticketing & Support Helpdesk with internal staff comments and SLA tracking.
- SMS Gateway management with automated triggers for invoice generation, payment receipts, and expiration alerts.
- Corporate subscriber management with dedicated corporate packages and billing cycles.
- POP Manager collection reports and daily transaction audit trail.

---

## [1.0.0] - 2026-09-20

### Added
- Initial release of **balXim** Enterprise ISP Billing Platform.
- Filament 3 Admin Panel integration.
- RouterOS PHP API client integration.
- Subscriber lifecycle management (PPPoE & Static IP clients).
- Automated monthly invoice generator and payment processing.

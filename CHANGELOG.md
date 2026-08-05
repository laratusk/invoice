# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-08-05

Initial release of the Laravel invoice generator.

### Added

- Fluent `Invoice` API (and matching facade) for building invoices, receipts and refund documents,
  with number, dates, status, notes and custom fields.
- SVG rendering through Blade components and PDF output via `laratusk/larasvg` — no HTML and no
  headless browser. Documents can be returned as strings, streamed or downloaded as HTTP responses,
  or saved to any filesystem disk.
- Data objects for sellers, buyers, addresses, line items, taxes, discounts and payment methods,
  each with named constructors and fluent builders.
- Invoice-level and per-item taxes and discounts, percentage or fixed, with optional grouping into
  a single summary line and an explicit calculation order for subtotal, tax base and total.
- `InvoiceStatus`, `DiscountType` and `PaperSize` enums, automatic document-title resolution from
  the status, support for custom string statuses, and `isPaid()` / `isRefunded()` / `isVoid()` helpers.
- Currency formatting with symbol, currency code and decimal precision, plus overridable paid and
  due amounts.
- `DefaultTemplate` with overridable column labels, and `TemplateInterface` / `AbstractTemplate`
  for custom templates with their own view, page geometry and layout variables.
- SVG Blade component set registered under the `x-invoice::` prefix (page, row, col, cell, text,
  key-value, table, table-row, rect, divider, image, spacer) with automatic coordinate handling
  through `LayoutContext`, `RowFrame`, `TableFrame` and `FontMetrics`.
- Publishable `config/invoice.php` for the default template, brand colour, logo and date format.
- Pest test suite with a rendered preview group, and a CI workflow running Pint, PHPStan, Rector
  and the tests.
- Support for PHP 8.2+ and Laravel 11, 12 and 13.

[Unreleased]: https://github.com/laratusk/invoice/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/laratusk/invoice/releases/tag/v0.1.0

# Product Variant Price Update Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.4.0] - 2026-12-03

- Added setup tool to sync variant VAT rate, VAT code, NPR and local taxes from the parent product (Dolibarr 20/21)
  (works around Dolibarr core not copying the parent VAT code to variants, which prevents the VAT
  rate from being preselected on quote/order/invoice lines)
- Added trigger restoring the parent VAT code on variants each time core updates them from their parent
  (variant creation, combination edit, parent product save, variant price updates). Dolibarr 20 and 21 only,
  fixed in core from Dolibarr 22.0. Disable and re-enable the module after upgrading to activate it.
- Added setup option to enable/disable the automatic VAT code restore (enabled by default)

## [1.3.1] - 2026-07-02

- Added product label to export

## [1.3.0] - 2026-05-27

- Updated product variant export
- Added product variant batch update type checks

## [1.2.0] - 2026-05-20

- Added product variant import/export

## [1.1.1] - 2026-05-04

- Fixed CHANGELOG
- Refactored and cleaned code

## [1.1.0] - 2026-05-04

Added variation import

## [1.0.2] - 2026-05-04

Updated error logging

## [1.0.1] - 2026-05-04

Added error logging

## [1.0.0] - 2026-05-04

Initial version

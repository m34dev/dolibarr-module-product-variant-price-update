# Product Variant Price Update Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.4.0] - 2026-12-03

- Added setup tool to sync variant VAT rate, VAT code, NPR and local taxes from the parent product
  (works around Dolibarr core not copying the parent VAT code to variants, which prevents the VAT
  rate from being preselected on quote/order/invoice lines)
- Variant price updates (setup, product list mass action, variant price card) now re-apply the parent VAT code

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

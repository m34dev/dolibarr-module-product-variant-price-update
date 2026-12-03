# Product Variant Price Update Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.4.0] - 2026-12-03

- Added variant VAT sync tool to module setup: copies VAT rate, VAT code, NPR and local taxes from parent products to their variants, keeping variant prices
- Added trigger restoring the parent VAT code on variants when Dolibarr updates them from their parent (variant creation, combination edit, parent product save, variant price updates)
- Added setup option to enable/disable the automatic VAT code restore (enabled by default)
- Added check of parent VAT codes: parent products whose VAT code does not exist in the active sales VAT rates are listed in setup, and their VAT code is never copied to variants
- Added "Set VAT on parent products" tool to module setup: sets a VAT rate from the VAT dictionary (with its code, NPR and local taxes) on all parent products, or only those with an unknown VAT code, and on their variants, keeping product prices
- Updated README: module name and description, requirements, import/export and product list features

Works around a Dolibarr 20/21 core bug that clears the VAT code of variants, so the VAT rate is not preselected on quote, order and invoice lines. Fixed in Dolibarr 22.0.

**Upgrade:** disable and re-enable the module to activate the trigger.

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

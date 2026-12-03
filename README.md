# Product Variant Import and Update for [Dolibarr ERP & CRM](https://www.dolibarr.org)

Create, import, export and update product variants in bulk, and keep variant prices and weights in line with their parent product.

## Requirements

- Dolibarr 20.0 or later
- PHP 7.4 or later
- Products and Variants modules (enabled automatically with this module)

## Features

### Variant price and weight updates

Re-apply each variant's price and weight variations to its parent product's current price and weight:

- from the product list, with the "Update variant prices and weights" mass action on selected parent products
- from a variant's price card, with the "Update price from parent" button
- from module setup, for all parent products at once or in batches, with a list of the products in error and a button to reprocess them

### Product list columns

Optional columns in the product list:

- Variants: number of variants of a parent product, or "Variant" for a variant
- Price variation and Weight variation of each variant

### Import and export

Available from Dolibarr's Tools > Import and Tools > Export:

- **Export variant combinations** (export): parent product (ref, label, price), attribute and attribute value refs, variant product (ref, label, price), price variation (amount or percentage) and weight variation
- **Variant price variations** (import): update the price variation (amount or percentage) and weight variation of existing variants, by variant product ref
- **Create variant combinations** (import): create variants from the parent product ref, attribute ref, attribute value ref and variant product ref, with their price and weight variations

### Variant VAT code fix (Dolibarr 20 and 21)

- Automatically restore the parent VAT code on product variants
- Sync variant VAT from parent products in bulk from module setup
- Set a VAT rate from the VAT dictionary on parent products and their variants in bulk from module setup

See [below](#variant-vat-code-dolibarr-20-and-21) for details.

## Variant VAT code (Dolibarr 20 and 21)

On Dolibarr 20 and 21, core clears the VAT code of product variants each time they are created or updated from their parent product, including when the parent product is saved. Variants keep the parent VAT rate, but when your VAT rates use codes (VAT dictionary), the VAT rate is not preselected when a variant is added to a quote, order or invoice. This is fixed in Dolibarr 22.0.

This module:

- restores the parent VAT code automatically when a variant is updated from its parent (option in module setup, enabled by default)
- provides a tool in module setup to sync VAT rate, VAT code, NPR and local taxes from parent products to existing variants in bulk, keeping variant prices
- provides a tool in module setup to set a VAT rate from the VAT dictionary on all parent products, or only on those with an unknown VAT code, and on their variants (product prices are kept, variant prices are recalculated from their parent)
- lists, in module setup, the parent products whose VAT code does not exist in the active sales VAT rates (deleted, disabled, purchase only or for another rate). Their VAT code is never copied to their variants: fix the VAT of these parent products first

After upgrading the module, disable and re-enable it to activate the automatic restore.

## Module installation

Prerequisites: You must have Dolibarr ERP & CRM software installed. You can download it from [Dolibarr.org](https://www.dolibarr.org).
You can also get a ready-to-use instance in the cloud from https://saas.dolibarr.org

### Download the module

You can download the module package from the official Dolibarr marketplace [Dolistore](https://www.dolistore.com),
or from this repository's [GitHub releases](https://github.com/m34dev/dolibarr-module-product-variant-price-update/releases)

### From the ZIP file and GUI interface

If the module is a ready-to-deploy zip file, so with a name `module_productvariantpriceupdate-1.0.0.zip` (e.g., when downloading it from a marketplace like [Dolistore](https://www.dolistore.com)),
go to menu `Home> Setup> Modules> Deploy external module` and upload the zip file.

<!--

Note: If this screen tells you that there is no "custom" directory, check that your setup is correct:

- In your Dolibarr installation directory, edit the `htdocs/conf/conf.php` file and check that the following lines are not commented:

    ```php
    //$dolibarr_main_url_root_alt ...
    //$dolibarr_main_document_root_alt ...
    ```

- Uncomment them if necessary (delete the leading `//`) and assign the proper value according to your Dolibarr installation

    For example :

    - UNIX:
        ```php
        $dolibarr_main_url_root_alt = '/custom';
        $dolibarr_main_document_root_alt = '/var/www/Dolibarr/htdocs/custom';
        ```

    - Windows:
        ```php
        $dolibarr_main_url_root_alt = '/custom';
        $dolibarr_main_document_root_alt = 'C:/My Web Sites/Dolibarr/htdocs/custom';
        ```
-->

<!--

### From a GIT repository

Clone the repository in `$dolibarr_main_document_root_alt/productvariantpriceupdate`

```shell
cd ....../custom
git clone git@github.com:gitlogin/productvariantpriceupdate.git productvariantpriceupdate
```

-->

### Final steps

Using your browser:

  - Log into Dolibarr as a super-administrator
  - Go to "Setup"> "Modules"
  - You should now be able to find and enable the module

## Translations

Translations can be completed manually by editing files in the module directories under `langs`.

## License

GNU GPLv3

# Product Variant Price Update for [Dolibarr ERP & CRM](https://www.dolibarr.org)

## Features

Product Variant Price Update. Description of the module.

- View product variant variations from the product list
- Run product variant price and weight updates from the product list
- Run product variant price and weight updates from the product variant price card
- Run product full or batch variant price and weight updates from module administration
- Dolibarr 20/21: automatically restore the parent VAT code on product variants (see [Variant VAT code](#variant-vat-code-dolibarr-20-and-21))
- Sync variant VAT from parent products in bulk from module administration

## Variant VAT code (Dolibarr 20 and 21)

On Dolibarr 20 and 21, core clears the VAT code of product variants each time they are created or updated from their parent product, including when the parent product is saved. Variants keep the parent VAT rate, but when your VAT rates use codes (VAT dictionary), the VAT rate is not preselected when a variant is added to a quote, order or invoice. This is fixed in Dolibarr 22.0.

This module:

- restores the parent VAT code automatically when a variant is updated from its parent (option in module setup, enabled by default)
- provides a tool in module setup to sync VAT rate, VAT code, NPR and local taxes from parent products to existing variants in bulk, keeping variant prices

After upgrading the module, disable and re-enable it to activate the automatic restore.

## Module installation

Prerequisites: You must have Dolibarr ERP & CRM software installed. You can download it from [Dolibarr.org](https://www.dolibarr.org).
You can also get a ready-to-use instance in the cloud from https://saas.dolibarr.org

### Download the module

You can download the module package from the official Dolibarr marketplace [Dolistore](https://www.dolistore.com)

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

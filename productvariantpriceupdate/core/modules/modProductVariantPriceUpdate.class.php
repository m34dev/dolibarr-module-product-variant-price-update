<?php
/* Copyright (C) 2026       William Mead    <william@m34d.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * 	\defgroup   productvariantpriceupdate     Module productvariantpriceupdate
 *  \brief      productvariantpriceupdate module descriptor.
 *
 *  \file       htdocs/productvariantpriceupdate/core/modules/modProductVariantPriceUpdate.class.php
 *  \ingroup    productvariantpriceupdate
 *  \brief      Description and activation file for module ProductVariantPriceUpdate
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';


/**
 *  Description and activation class for module productvariantpriceupdate
 */
class modProductVariantPriceUpdate extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		parent::__construct($db);

		global $conf, $langs;

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		$this->numero = 340004;

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'productvariantpriceupdate';

		// Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
		// It is used to group modules by family in module setup page
		$this->family = "interface";

		// Module position in the family on 2 digits ('01', '10', '20', ...)
		$this->module_position = '91';

		// Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		$this->familyinfo = array('M34D' => array('position' => '01', 'label' => $langs->trans("M34D")));
		// Module label (no space allowed), used if translation string 'ModuleproductvariantpriceupdateName' not found (productvariantpriceupdate is name of module).
		$this->name = preg_replace('/^mod/i', '', get_class($this));

		// DESCRIPTION_FLAG
		// Module description, used if translation string 'ModuleProductVariantPriceUpdateDesc' not found (productvariantpriceupdate is name of module).
		$this->description = "Product Variant Import and Update";
		// Used only if file README.md and README-LL.md not found.
		$this->descriptionlong = "Product Variant Import and Update";

		// Author
		$this->editor_name = 'M34D - William Mead';
		$this->editor_url = 'https://m34d.com';		// Must be an external online web site
		$this->editor_squarred_logo = 'logoSquareM34D.png@productvariantpriceupdate';					// Must be image filename into the module/img directory followed with @modulename. Example: 'myimage.png@productvariantpriceupdate'

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' or a version string like 'x.y.z'
		$this->version = '1.4.0';
		// Url to the file with your last numberversion of this module
		$this->url_last_version = 'https://github.com/m34dev/dolibarr-module-product-variant-price-update/raw/refs/heads/main/versionmodule.txt';

		// Key used in llx_const table to save module status enabled/disabled (where productvariantpriceupdate is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		// If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		// To use a supported fa-xxx css style of font awesome, use this->picto='xxx'
		$this->picto = 'productvariantpriceupdate@productvariantpriceupdate';
		$this->picto16 = 'productvariantpriceupdate16px@productvariantpriceupdate';

		// Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = array(
			// Set this to 1 if module has its own trigger directory (core/triggers)
			'triggers' => 1,
			// Set this to 1 if module has its own login method file (core/login)
			'login' => 0,
			// Set this to 1 if module has its own substitution function file (core/substitutions)
			'substitutions' => 0,
			// Set this to 1 if module has its own menus handler directory (core/menus)
			'menus' => 0,
			// Set this to 1 if module overwrite template dir (core/tpl)
			'tpl' => 0,
			// Set this to 1 if module has its own barcode directory (core/modules/barcode)
			'barcode' => 0,
			// Set this to 1 if module has its own models directory (core/modules/xxx)
			'models' => 0,
			// Set this to 1 if module has its own printing directory (core/modules/printing)
			'printing' => 0,
			// Set this to 1 if module has its own theme directory (theme)
			'theme' => 0,
			// Set this to relative path of css file if module has its own css file
			'css' => array(),
			// Set this to relative path of js file if module must load a js on all pages
			'js' => array(
				//   '/productvariantpriceupdate/js/productvariantpriceupdate.js.php',
			),
			// Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context to 'all'
			/* BEGIN MODULEBUILDER HOOKSCONTEXTS */
			'hooks' => array(
				   'data' => array(
					   'productservicelist',
					   'productpricecard',
					   'imports',
				   ),
				   'entity' => '0',
			),
			/* END MODULEBUILDER HOOKSCONTEXTS */
			// Set this to 1 if features of module are opened to external users
			'moduleforexternal' => 0,
			// Set this to 1 if the module provides a website template into doctemplates/websites/website_template-mytemplate
			'websitetemplates' => 0,
			// Set this to 1 if the module provides a captcha driver
			'captcha' => 0
		);

		// Data directories to create when module is enabled.
		// Example: this->dirs = array("/productvariantpriceupdate/temp","/productvariantpriceupdate/subdir");
		$this->dirs = array("/productvariantpriceupdate/temp");

		// Config pages. Put here list of php page, stored into productvariantpriceupdate/admin directory, to use to setup module.
		$this->config_page_url = array("setup.php@productvariantpriceupdate");

		// Dependencies
		// A condition to hide module
		$this->hidden = getDolGlobalInt('MODULE_productvariantpriceupdate_DISABLED'); // A condition to disable module;
		// List of module class names that must be enabled if this module is enabled. Example: array('always'=>array('modModuleToEnable1','modModuleToEnable2'), 'FR'=>array('modModuleToEnableFR')...)
		$this->depends = array(
			'always' => array('modProduct', 'modVariants'),
		);
		// List of module class names to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
		$this->requiredby = array();
		// List of module class names this module is in conflict with. Example: array('modModuleToDisable1', ...)
		$this->conflictwith = array();

		// The language file dedicated to your module
		$this->langfiles = array("productvariantpriceupdate@productvariantpriceupdate");

		// Prerequisites
		$this->phpmin = array(7, 4); // Minimum version of PHP required by module
		// $this->phpmax = array(8, 0); // Maximum version of PHP required by module
		$this->need_dolibarr_version = array(20, 0); // Minimum version of Dolibarr required by module
		// $this->max_dolibarr_version = array(19, -3); // Maximum version of Dolibarr required by module
		$this->need_javascript_ajax = 0;

		// Messages at activation
		$this->warnings_activation = array(); // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
		$this->warnings_activation_ext = array(); // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
		//$this->automatic_activation = array('FR'=>'productvariantpriceupdateWasAutomaticallyActivatedBecauseOfYourCountryChoice');
		//$this->always_enabled = true;								// If true, can't be disabled

		// Constants
		// List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		// Example: $this->const=array(1 => array('productvariantpriceupdate_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
		//                             2 => array('productvariantpriceupdate_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
		// );
		$this->const = array(
			// Restore the parent VAT code on variants from the trigger (Dolibarr < 22.0 core bug). Created only if missing, so the setup choice is kept.
			1 => array('PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE', 'chaine', '1', 'Restore the parent VAT code on product variants (Dolibarr < 22.0)', 0, 'current', 0),
		);

		// Some keys to add into the overwriting translation tables
		/*$this->overwrite_translation = array(
			'en_US:ParentCompany'=>'Parent company or reseller',
			'fr_FR:ParentCompany'=>'Maison mère ou revendeur'
		)*/

		if (!isModEnabled("productvariantpriceupdate")) {
			$conf->productvariantpriceupdate = new stdClass();
			$conf->productvariantpriceupdate->enabled = 0;
		}

		// Array to add new pages in new tabs
		/* BEGIN MODULEBUILDER TABS */
		$this->tabs = array();
		/* END MODULEBUILDER TABS */
		// Example:
		// To add a new tab identified by code tabname1
		// $this->tabs[] = array('data' => 'objecttype:+tabname1:Title1:mylangfile@productvariantpriceupdate:$user->hasRight(\'productvariantpriceupdate\', \'read\'):/productvariantpriceupdate/mynewtab1.php?id=__ID__');
		// To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
		// $this->tabs[] = array('data' => 'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@productvariantpriceupdate:$user->hasRight(\'othermodule\', \'read\'):/productvariantpriceupdate/mynewtab2.php?id=__ID__',
		// To remove an existing tab identified by code tabname
		// $this->tabs[] = array('data' => 'objecttype:-tabname:NU:conditiontoremove');
		//
		// Where objecttype can be
		// 'categories_x'	  to add a tab in category view (replace 'x' by type of category (0=product, 1=supplier, 2=customer, 3=member)
		// 'contact'          to add a tab in contact view
		// 'contract'         to add a tab in contract view
		// 'delivery'         to add a tab in delivery view
		// 'group'            to add a tab in group view
		// 'intervention'     to add a tab in intervention view
		// 'invoice'          to add a tab in customer invoice view
		// 'invoice_supplier' to add a tab in supplier invoice view
		// 'member'           to add a tab in foundation member view
		// 'opensurveypoll'	  to add a tab in opensurvey poll view
		// 'order'            to add a tab in sale order view
		// 'order_supplier'   to add a tab in supplier order view
		// 'payment'		  to add a tab in payment view
		// 'payment_supplier' to add a tab in supplier payment view
		// 'product'          to add a tab in product view
		// 'propal'           to add a tab in propal view
		// 'project'          to add a tab in project view
		// 'stock'            to add a tab in stock view
		// 'thirdparty'       to add a tab in third party view
		// 'user'             to add a tab in user view


		// Dictionaries
		/* Example:
		 $this->dictionaries=array(
		 'langs' => 'productvariantpriceupdate@productvariantpriceupdate',
		 // List of tables we want to see into dictionary editor
		 'tabname' => array("table1", "table2", "table3"),
		 // Label of tables
		 'tablib' => array("Table1", "Table2", "Table3"),
		 // Request to select fields
		 'tabsql' => array('SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table1 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table2 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.$this->db->prefix().'table3 as f'),
		 // Sort order
		 'tabsqlsort' => array("label ASC", "label ASC", "label ASC"),
		 // List of fields (result of select to show dictionary)
		 'tabfield' => array("code,label", "code,label", "code,label"),
		 // List of fields (list of fields to edit a record)
		 'tabfieldvalue' => array("code,label", "code,label", "code,label"),
		 // List of fields (list of fields for insert)
		 'tabfieldinsert' => array("code,label", "code,label", "code,label"),
		 // Name of columns with primary key (try to always name it 'rowid')
		 'tabrowid' => array("rowid", "rowid", "rowid"),
		 // Condition to show each dictionary
		 'tabcond' => array(isModEnabled('productvariantpriceupdate'), isModEnabled('productvariantpriceupdate'), isModEnabled('productvariantpriceupdate')),
		 // Tooltip for every fields of dictionaries: DO NOT PUT AN EMPTY ARRAY
		 'tabhelp' => array(array('code' => $langs->trans('CodeTooltipHelp'), 'field2' => 'field2tooltip'), array('code' => $langs->trans('CodeTooltipHelp'), 'field2' => 'field2tooltip'), ...),
		 );
		 */
		/* BEGIN MODULEBUILDER DICTIONARIES */
		$this->dictionaries = array();
		/* END MODULEBUILDER DICTIONARIES */

		// Boxes/Widgets
		// Add here list of php file(s) stored in productvariantpriceupdate/core/boxes that contains a class to show a widget.
		/* BEGIN MODULEBUILDER WIDGETS */
		$this->boxes = array(
			//  0 => array(
			//      'file' => 'productvariantpriceupdatewidget1.php@productvariantpriceupdate',
			//      'note' => 'Widget provided by productvariantpriceupdate',
			//      'enabledbydefaulton' => 'Home',
			//  ),
			//  ...
		);
		/* END MODULEBUILDER WIDGETS */

		// Cronjobs (List of cron jobs entries to add when module is enabled)
		// unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
		/* BEGIN MODULEBUILDER CRON */
		$this->cronjobs = array(
			//  0 => array(
			//      'label' => 'MyJob label',
			//      'jobtype' => 'method',
			//      'class' => '/productvariantpriceupdate/class/myobject.class.php',
			//      'objectname' => 'MyObject',
			//      'method' => 'doScheduledJob',
			//      'parameters' => '',
			//      'comment' => 'Comment',
			//      'frequency' => 2,
			//      'unitfrequency' => 3600,
			//      'status' => 0,
			//      'test' => 'isModEnabled("productvariantpriceupdate")',
			//      'priority' => 50,
			//  ),
		);
		/* END MODULEBUILDER CRON */
		// Example: $this->cronjobs=array(
		//    0=>array('label'=>'My label', 'jobtype'=>'method', 'class'=>'/dir/class/file.class.php', 'objectname'=>'MyClass', 'method'=>'myMethod', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>2, 'unitfrequency'=>3600, 'status'=>0, 'test'=>'isModEnabled("productvariantpriceupdate")', 'priority'=>50),
		//    1=>array('label'=>'My label', 'jobtype'=>'command', 'command'=>'', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>1, 'unitfrequency'=>3600*24, 'status'=>0, 'test'=>'isModEnabled("productvariantpriceupdate")', 'priority'=>50)
		// );

		// Permissions provided by this module
		$this->rights = array();
		$r = 0;
		// Add here entries to declare new permissions
		/* BEGIN MODULEBUILDER PERMISSIONS */
		/*
		$o = 1;
		$this->rights[$r][0] = $this->numero . sprintf("%02d", ($o * 10) + 1); // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read objects of productvariantpriceupdate'; // Permission label
		$this->rights[$r][4] = 'myobject';
		$this->rights[$r][5] = 'read'; // In php code, permission will be checked by test if ($user->hasRight('productvariantpriceupdate', 'myobject', 'read'))
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf("%02d", ($o * 10) + 2); // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update objects of productvariantpriceupdate'; // Permission label
		$this->rights[$r][4] = 'myobject';
		$this->rights[$r][5] = 'write'; // In php code, permission will be checked by test if ($user->hasRight('productvariantpriceupdate', 'myobject', 'write'))
		$r++;
		$this->rights[$r][0] = $this->numero . sprintf("%02d", ($o * 10) + 3); // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete objects of productvariantpriceupdate'; // Permission label
		$this->rights[$r][4] = 'myobject';
		$this->rights[$r][5] = 'delete'; // In php code, permission will be checked by test if ($user->hasRight('productvariantpriceupdate', 'myobject', 'delete'))
		$r++;
		*/
		/* END MODULEBUILDER PERMISSIONS */


		// Main menu entries to add
		$this->menu = array();
		$r = 0;
		// Add here entries to declare new menus
		/* BEGIN MODULEBUILDER TOPMENU */
		/*
		$this->menu[$r++] = array(
			'fk_menu' => '', // Will be stored into mainmenu + leftmenu. Use '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'top', // This is a Top menu entry
			'titre' => 'ModuleProductVariantPriceUpdateName',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle"'),
			'mainmenu' => 'productvariantpriceupdate',
			'leftmenu' => '',
			'url' => '/productvariantpriceupdate/productvariantpriceupdateindex.php',
			'langs' => 'productvariantpriceupdate@productvariantpriceupdate', // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1000 + $r,
			'enabled' => 'isModEnabled("productvariantpriceupdate")', // Define condition to show or hide menu entry. Use 'isModEnabled("productvariantpriceupdate")' if entry must be visible if module is enabled.
			'perms' => '1', // Use 'perms'=>'$user->hasRight("productvariantpriceupdate", "myobject", "read")' if you want your menu with a permission rules
			'target' => '',
			'user' => 2, // 0=Menu for internal users, 1=external users, 2=both
		);
		*/
		/* END MODULEBUILDER TOPMENU */

		/* BEGIN MODULEBUILDER LEFTMENU MYOBJECT */
		/*
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=productvariantpriceupdate',      // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                          // This is a Left menu entry
			'titre' => 'MyObject',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle paddingright"'),
			'mainmenu' => 'productvariantpriceupdate',
			'leftmenu' => 'myobject',
			'url' => '/productvariantpriceupdate/productvariantpriceupdateindex.php',
			'langs' => 'productvariantpriceupdate@productvariantpriceupdate',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1000 + $r,
			'enabled' => 'isModEnabled("productvariantpriceupdate")', // Define condition to show or hide menu entry. Use 'isModEnabled("productvariantpriceupdate")' if entry must be visible if module is enabled.
			'perms' => '$user->hasRight("productvariantpriceupdate", "myobject", "read")',
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'MyObject'
		);
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=productvariantpriceupdate,fk_leftmenu=myobject',	    // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',			                // This is a Left menu entry
			'titre' => 'New_MyObject',
			'mainmenu' => 'productvariantpriceupdate',
			'leftmenu' => 'productvariantpriceupdate_myobject_new',
			'url' => '/productvariantpriceupdate/myobject_card.php?action=create',
			'langs' => 'productvariantpriceupdate@productvariantpriceupdate',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1000 + $r,
			'enabled' => 'isModEnabled("productvariantpriceupdate")', // Define condition to show or hide menu entry. Use 'isModEnabled("productvariantpriceupdate")' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->hasRight("productvariantpriceupdate", "myobject", "write")'
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'MyObject'
		);
		$this->menu[$r++]=array(
			'fk_menu' => 'fk_mainmenu=productvariantpriceupdate,fk_leftmenu=myobject',	    // '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',			                // This is a Left menu entry
			'titre' => 'List_MyObject',
			'mainmenu' => 'productvariantpriceupdate',
			'leftmenu' => 'productvariantpriceupdate_myobject_list',
			'url' => '/productvariantpriceupdate/myobject_list.php',
			'langs' => 'productvariantpriceupdate@productvariantpriceupdate',	        // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1000 + $r,
			'enabled' => 'isModEnabled("productvariantpriceupdate")', // Define condition to show or hide menu entry. Use 'isModEnabled("productvariantpriceupdate")' if entry must be visible if module is enabled.
			'perms' => '$user->hasRight("productvariantpriceupdate", "myobject", "read")'
			'target' => '',
			'user' => 2,				                // 0=Menu for internal users, 1=external users, 2=both
			'object' => 'MyObject'
		);
		*/
		/* END MODULEBUILDER LEFTMENU MYOBJECT */


		// Exports profiles provided by this module
		$r = 0;
		/* BEGIN MODULEBUILDER EXPORT MYOBJECT */
		/*
		$langs->load("productvariantpriceupdate@productvariantpriceupdate");
		$this->export_code[$r] = $this->rights_class.'_'.$r;
		$this->export_label[$r] = 'MyObjectLines';	// Translation key (used only if key ExportDataset_xxx_z not found)
		$this->export_icon[$r] = $this->picto;
		// Define $this->export_fields_array, $this->export_TypeFields_array and $this->export_entities_array
		$keyforclass = 'MyObject'; $keyforclassfile='/productvariantpriceupdate/class/myobject.class.php'; $keyforelement='myobject@productvariantpriceupdate';
		include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		//$this->export_fields_array[$r]['t.fieldtoadd']='FieldToAdd'; $this->export_TypeFields_array[$r]['t.fieldtoadd']='Text';
		//unset($this->export_fields_array[$r]['t.fieldtoremove']);
		//$keyforclass = 'MyObjectLine'; $keyforclassfile='/productvariantpriceupdate/class/myobject.class.php'; $keyforelement='myobjectline@productvariantpriceupdate'; $keyforalias='tl';
		//include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		$keyforselect='myobject'; $keyforaliasextra='extra'; $keyforelement='myobject@productvariantpriceupdate';
		include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		//$keyforselect='myobjectline'; $keyforaliasextra='extraline'; $keyforelement='myobjectline@productvariantpriceupdate';
		//include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		//$this->export_dependencies_array[$r] = array('myobjectline' => array('tl.rowid','tl.ref')); // To force to activate one or several fields if we select some fields that need same (like to select a unique key if we ask a field of a child to avoid the DISTINCT to discard them, or for computed field than need several other fields)
		//$this->export_special_array[$r] = array('t.field' => '...');
		//$this->export_examplevalues_array[$r] = array('t.field' => 'Example');
		//$this->export_help_array[$r] = array('t.field' => 'FieldDescHelp');
		$this->export_sql_start[$r]='SELECT DISTINCT ';
		$this->export_sql_end[$r]  =' FROM '.$this->db->prefix().'productvariantpriceupdate_myobject as t';
		//$this->export_sql_end[$r]  .=' LEFT JOIN '.$this->db->prefix().'productvariantpriceupdate_myobject_line as tl ON tl.fk_myobject = t.rowid';
		$this->export_sql_end[$r] .=' WHERE 1 = 1';
		$this->export_sql_end[$r] .=' AND t.entity IN ('.getEntity('myobject').')';
		$r++; */
		/* END MODULEBUILDER EXPORT MYOBJECT */

		// Export profiles provided by this module
		$r = 0;
		$langs->load("productvariantpriceupdate@productvariantpriceupdate");
		$this->export_code[$r]             = $this->rights_class.'_variantcombinations';
		$this->export_label[$r]            = 'ExportVariantCombinations';
		$this->export_icon[$r]             = $this->picto16;
		$this->export_enabled[$r]          = '1';
		$this->export_permission[$r]       = array(array("produit", "lire"));
		$this->export_fields_array[$r]     = array(
			'p.ref'                          => 'ParentProductRef',
			'p.label'						=> 'ParentProductLabel',
			'p.price'						=> 'ParentProductPrice',
			'pa.ref'                         => 'VariantAttributeRef',
			'pav.ref'                        => 'VariantAttributeValueRef',
			'child.ref'                      => 'VariantProductRef',
			'child.label'					=> 'VariantProductLabel',
			'child.price'					=> 'VariantProductPrice',
			'pac.variation_price'            => 'VariationPrice',
			'pac.variation_price_percentage' => 'VariationPriceIsPercent',
			'pac.variation_weight'           => 'VariationWeight',
		);
		$this->export_TypeFields_array[$r] = array(
			'p.ref'                          => 'Text',
			'p.label'						=> 'Text',
			'p.price'						=> 'Numeric',
			'pa.ref'                         => 'Text',
			'pav.ref'                        => 'Text',
			'child.ref'                      => 'Text',
			'child.label'					=> 'Text',
			'child.price'					=> 'Numeric',
			'pac.variation_price'            => 'Numeric',
			'pac.variation_price_percentage' => 'Numeric',
			'pac.variation_weight'           => 'Numeric',
		);
		$this->export_entities_array[$r]   = array(
			'p.ref'                          => 'product',
			'p.label'						=> 'product',
			'p.price'						=> 'product',
			'pa.ref'                         => 'product',
			'pav.ref'                        => 'product',
			'child.ref'                      => 'product',
			'child.label'					=> 'product',
			'child.price'					=> 'product',
			'pac.variation_price'            => 'product',
			'pac.variation_price_percentage' => 'product',
			'pac.variation_weight'           => 'product',
		);
		$this->export_examplevalues_array[$r] = array(
			'p.ref'                          => 'PROD-001',
			'p.label'						=> 'Product 001',
			'p.price'						=> '100.00',
			'pa.ref'                         => 'COLOR',
			'pav.ref'                        => 'RED',
			'child.ref'                      => 'PROD-001-RED',
			'child.label'					=> 'Product 001 RED',
			'child.price'					=> '80.00',
			'pac.variation_price'            => '20.00',
			'pac.variation_price_percentage' => '0',
			'pac.variation_weight'           => '0.500',
		);
		$this->export_sql_start[$r]  = 'SELECT DISTINCT ';
		$this->export_sql_end[$r]    = ' FROM '.$this->db->prefix().'product_attribute_combination pac';
		$this->export_sql_end[$r]   .= ' INNER JOIN '.$this->db->prefix().'product p ON p.rowid = pac.fk_product_parent';
		$this->export_sql_end[$r]   .= ' INNER JOIN '.$this->db->prefix().'product child ON child.rowid = pac.fk_product_child';
		$this->export_sql_end[$r]   .= ' INNER JOIN '.$this->db->prefix().'product_attribute_combination2val pac2v ON pac2v.fk_prod_combination = pac.rowid';
		$this->export_sql_end[$r]   .= ' INNER JOIN '.$this->db->prefix().'product_attribute_value pav ON pav.rowid = pac2v.fk_prod_attr_val';
		$this->export_sql_end[$r]   .= ' INNER JOIN '.$this->db->prefix().'product_attribute pa ON pa.rowid = pav.fk_product_attribute';
		$this->export_sql_end[$r]   .= ' WHERE pac.entity IN ('.getEntity('product').')';
		$this->export_sql_order[$r]  = ' ORDER BY p.ref, pa.ref, pav.ref';
		$r++;

		// Imports profiles provided by this module
		$r = 0;
		/* BEGIN MODULEBUILDER IMPORT MYOBJECT */
		/* END MODULEBUILDER IMPORT MYOBJECT */

		$langs->load("productvariantpriceupdate@productvariantpriceupdate");
		$this->import_code[$r] = $this->rights_class.'_variantprices';
		$this->import_label[$r] = 'VariantPriceVariations';
		$this->import_icon[$r] = $this->picto16;
		$this->import_entities_array[$r] = array();
		$this->import_tables_array[$r] = array('pac' => $this->db->prefix().'product_attribute_combination');
		$this->import_fields_array[$r] = array(
			'pac.fk_product_child'           => 'ChildProductRef*',
			'pac.variation_price'            => 'VariationPrice*',
			'pac.variation_price_percentage' => 'VariationPriceIsPercent*',
			'pac.variation_weight'           => 'VariationWeight',
		);
		$this->import_convertvalue_array[$r] = array(
			'pac.fk_product_child' => array(
				'rule'      => 'fetchidfromref',
				'classfile' => '/product/class/product.class.php',
				'class'     => 'Product',
				'method'    => 'fetch',
				'element'   => 'Product',
			),
		);
		$this->import_regex_array[$r] = array(
			'pac.variation_price_percentage' => '^[01]$',
		);
		$this->import_examplevalues_array[$r] = array(
			'pac.fk_product_child'           => 'PROD-001-RED-L',
			'pac.variation_price'            => '5.00',
			'pac.variation_price_percentage' => '0',
			'pac.variation_weight'           => '0.100',
		);
		$this->import_updatekeys_array[$r] = array('pac.fk_product_child' => 'ChildProductRef');
		$this->import_run_sql_after_array[$r] = array();
		$r++;

		$this->import_code[$r] = $this->rights_class.'_newvariants';
		$this->import_label[$r] = 'CreateVariantCombinations';
		$this->import_icon[$r] = $this->picto16;
		$this->import_entities_array[$r] = array();
		$this->import_tables_array[$r] = array(
			'pac' => $this->db->prefix().'product_attribute_combination',
			'pa'  => $this->db->prefix().'product_attribute',
			'pav' => $this->db->prefix().'product_attribute_value'
		);
		$this->import_fields_array[$r] = array(
			'pac.fk_product_parent'          => 'ParentProductRef*',
			'pa.ref'                         => 'VariantAttributeRef*',
			'pav.ref'                        => 'VariantAttributeValueRef*',
			'pac.fk_product_child'           => 'VariantProductRef*',
			'pac.variation_price'            => 'VariationPrice*',
			'pac.variation_price_percentage' => 'VariationPriceIsPercent*',
			'pac.variation_weight'           => 'VariationWeight',
		);
		$this->import_convertvalue_array[$r] = array();
		$this->import_regex_array[$r] = array(
			'pac.variation_price_percentage' => '^[01]$',
		);
		$this->import_examplevalues_array[$r] = array(
			'pac.fk_product_parent'          => 'PROD-001',
			'pa.ref'                         => 'COLOR',
			'pav.ref'                        => 'RED',
			'pac.fk_product_child'           => 'PROD-001-RED',
			'pac.variation_price'            => '5.00',
			'pac.variation_price_percentage' => '0',
			'pac.variation_weight'           => '0.100',
		);
		$this->import_updatekeys_array[$r] = array('pac.fk_product_child' => 'VariantProductRef');
		$this->import_run_sql_after_array[$r] = array();
		$r++;
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int<-1,1>          	1 if OK, <=0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs, $db;

		$result = dolibarr_set_const($db, 'productvariantpriceupdate_OPTION', 1);
		if($result < 0) return $result;

		// Create tables of module at module activation
		//$result = $this->_load_tables('/install/mysql/', 'productvariantpriceupdate');
		/*$result = $this->_load_tables('/productvariantpriceupdate/sql/');
		if ($result < 0) {
			return -1; // Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default')
		}*/

		// Create extrafields during init
		// include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		// $extrafields = new ExtraFields($this->db);
		// $result0=$extrafields->addExtraField('productvariantpriceupdate_option', "Product Variant Price Update", 'int', 1,  10, 'product',   0, 0, '0', '', 0, '', 5, 'Maximum Product Variant Price Update', '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');
		//$result1=$extrafields->addExtraField('productvariantpriceupdate_myattr1', "New Attr 1 label", 'boolean', 1,  3, 'thirdparty',   0, 0, '', '', 1, '', -1, 0, '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');
		//$result2=$extrafields->addExtraField('productvariantpriceupdate_myattr2', "New Attr 2 label", 'varchar', 1, 10, 'project',      0, 0, '', '', 1, '', -1, 0, '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');
		//$result3=$extrafields->addExtraField('productvariantpriceupdate_myattr3', "New Attr 3 label", 'varchar', 1, 10, 'bank_account', 0, 0, '', '', 1, '', -1, 0, '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');
		//$result4=$extrafields->addExtraField('productvariantpriceupdate_myattr4', "New Attr 4 label", 'select',  1,  3, 'thirdparty',   0, 1, '', array('options'=>array('code1'=>'Val1','code2'=>'Val2','code3'=>'Val3')), 1,'', -1, 0, '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');
		//$result5=$extrafields->addExtraField('productvariantpriceupdate_myattr5', "New Attr 5 label", 'text',    1, 10, 'user',         0, 0, '', '', 1, '', -1, 0, '', '', 'productvariantpriceupdate@productvariantpriceupdate', 'isModEnabled("productvariantpriceupdate")');

		// Permissions
		$this->remove($options);

		$sql = array();

		// Document templates
		/*$moduledir = dol_sanitizeFileName('productvariantpriceupdate');
		$myTmpObjects = array();
		$myTmpObjects['MyObject'] = array('includerefgeneration' => 0, 'includedocgeneration' => 0);

		foreach ($myTmpObjects as $myTmpObjectKey => $myTmpObjectArray) {
			if ($myTmpObjectArray['includerefgeneration']) {
				$src = DOL_DOCUMENT_ROOT.'/install/doctemplates/'.$moduledir.'/template_myobjects.odt';
				$dirodt = DOL_DATA_ROOT.($conf->entity > 1 ? '/'.$conf->entity : '').'/doctemplates/'.$moduledir;
				$dest = $dirodt.'/template_myobjects.odt';

				if (file_exists($src) && !file_exists($dest)) {
					require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
					dol_mkdir($dirodt);
					$result = dol_copy($src, $dest, '0', 0);
					if ($result < 0) {
						$langs->load("errors");
						$this->error = $langs->trans('ErrorFailToCopyFile', $src, $dest);
						return 0;
					}
				}

				$sql = array_merge($sql, array(
					"DELETE FROM ".$this->db->prefix()."document_model WHERE nom = 'standard_".strtolower($myTmpObjectKey)."' AND type = '".$this->db->escape(strtolower($myTmpObjectKey))."' AND entity = ".((int) $conf->entity),
					"INSERT INTO ".$this->db->prefix()."document_model (nom, type, entity) VALUES('standard_".strtolower($myTmpObjectKey)."', '".$this->db->escape(strtolower($myTmpObjectKey))."', ".((int) $conf->entity).")",
					"DELETE FROM ".$this->db->prefix()."document_model WHERE nom = 'generic_".strtolower($myTmpObjectKey)."_odt' AND type = '".$this->db->escape(strtolower($myTmpObjectKey))."' AND entity = ".((int) $conf->entity),
					"INSERT INTO ".$this->db->prefix()."document_model (nom, type, entity) VALUES('generic_".strtolower($myTmpObjectKey)."_odt', '".$this->db->escape(strtolower($myTmpObjectKey))."', ".((int) $conf->entity).")"
				));
			}
		}*/

		return $this->_init($sql, $options);
	}

	/**
	 *	Function called when module is disabled.
	 *	Remove from database constants, boxes and permissions from Dolibarr database.
	 *	Data directories are not deleted
	 *
	 *	@param	string		$options	Options when enabling module ('', 'noboxes')
	 *	@return	int<-1,1>				1 if OK, <=0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}

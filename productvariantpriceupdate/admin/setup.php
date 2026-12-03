<?php
/* Copyright (C) 2026       William Mead    <william@m34d.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    productvariantpriceupdate/admin/setup.php
 * \ingroup productvariantpriceupdate
 * \brief   ProductVariantPriceUpdate setup page.
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

// Libraries
require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
require_once '../lib/productvariantpriceupdate.lib.php';
require_once '../class/productvariantpriceupdate.class.php';

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Societe $mysoc
 * @var Translate $langs
 * @var User $user
 */

// Translations
$langs->loadLangs(array("admin", "productvariantpriceupdate@productvariantpriceupdate"));

$hookmanager->initHooks(array('productvariantpriceupdatesetup', 'globalsetup'));

$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');

// Access control
if (!$user->admin) {
	accessforbidden();
}

// Batch state
$batchSize = max(1, (int) GETPOST('batch_size', 'int'));
$batchOffset = max(0, (int) GETPOST('batch_offset', 'int'));
$batchRan = false;
$batchNbUpdated = 0;
$batchNbErrors = 0;
$batchNbParentsProcessed = 0;
$batchNbParentsTotal = 0;
$batchDone = false;
$batchErrorProducts = [];
$errorProducts = [];
$continueOffset = null;
$continueBatchSize = null;
$progressStart = 0;
$progressEnd = 0;
$progressTotal = 0;

// VAT sync state
$vatSyncBatchSize = max(1, (int) (GETPOSTISSET('vat_sync_batch_size') ? GETPOST('vat_sync_batch_size', 'int') : 100));
$vatSyncLastId = max(0, (int) GETPOST('vat_sync_last_id', 'int'));
$vatSyncRan = false;
$vatSyncDone = false;
$vatSyncNbUpdated = 0;
$vatSyncNbErrors = 0;
$vatSyncErrorProducts = [];
$nbVatMismatch = 0;
$invalidVatParents = [];
$nbInvalidVatParents = 0;

// Set VAT on parent products state
$setVatSelection = GETPOST('pvpu_set_vat', 'alpha');	// '20', '20*', '20 (CODE)' or '20* (CODE)'
$setVatScope = (GETPOST('pvpu_set_vat_scope', 'aZ09') == 'invalid') ? 'invalid' : 'all';
$setVatBatchSize = max(1, (int) (GETPOSTISSET('pvpu_set_vat_batch_size') ? GETPOST('pvpu_set_vat_batch_size', 'int') : 50));
$setVatLastId = max(0, (int) GETPOST('pvpu_set_vat_last_id', 'int'));
$setVat = null;	// Parsed VAT selection
$setVatConfirmCounts = null;
$setVatRan = false;
$setVatDone = false;
$setVatNbParents = 0;
$setVatNbUnchanged = 0;
$setVatNbVariants = 0;
$setVatNbErrors = 0;
$setVatErrorProducts = [];

// Stats
$nbParentProducts = 0;
$nbChildProducts = 0;

if (isModEnabled('variants')) {
	$resql = $db->query('SELECT COUNT(DISTINCT fk_product_parent) as nb FROM '.MAIN_DB_PREFIX.'product_attribute_combination WHERE entity IN ('.getEntity('product').')');
	if ($resql) {
		$obj = $db->fetch_object($resql);
		if ($obj) {
			$nbParentProducts = (int) $obj->nb;
		}
	}

	$resql = $db->query('SELECT COUNT(DISTINCT fk_product_child) as nb FROM '.MAIN_DB_PREFIX.'product_attribute_combination WHERE entity IN ('.getEntity('product').')');
	if ($resql) {
		$obj = $db->fetch_object($resql);
		if ($obj) {
			$nbChildProducts = (int) $obj->nb;
		}
	}
}

/*
 * Actions
 */

$pvpu = new ProductVariantPriceUpdate($db);

// Toggle for the automatic VAT code restore (used when ajax is disabled, ajax_constantonoff() handles it otherwise)
if ($action == 'set_PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE' || $action == 'del_PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE') {
	$value = ($action == 'set_PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE') ? 1 : 0; // Store 0 rather than delete, so re-enabling the module does not reset it to 1
	if (dolibarr_set_const($db, 'PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE', $value, 'chaine', 0, '', $conf->entity) > 0) {
		setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
	} else {
		setEventMessages($langs->trans("Error"), null, 'errors');
	}
}

if ($action == 'batch_update_variant_prices' && isModEnabled('variants')) {
	require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductCombination.class.php';
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

	$batchNbParentsTotal = $nbParentProducts;

	$resql = $db->query('SELECT DISTINCT fk_product_parent FROM '.MAIN_DB_PREFIX.'product_attribute_combination WHERE entity IN ('.getEntity('product').') ORDER BY fk_product_parent LIMIT '.(int) $batchSize.' OFFSET '.(int) $batchOffset);

	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$batchNbParentsProcessed++;
			$parent = new Product($db);
			if ($parent->fetch((int) $obj->fk_product_parent) <= 0) {
				dol_syslog('productvariantpriceupdate setup batch_update: Failed to fetch product id='.$obj->fk_product_parent, LOG_ERR);
				continue;
			}

			$comb = new ProductCombination($db);
			$combinations = $comb->fetchAllByFkProductParent($parent->id);

			foreach ($combinations as $currcomb) {
				$typeCheck = pvpu_check_combination_types($currcomb);
				if ($typeCheck !== true) {
					dol_syslog('productvariantpriceupdate setup batch_update: type check failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$typeCheck, LOG_ERR);
					$batchNbErrors++;
					$batchErrorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
					continue;
				}
				try {
					$updateResult = $currcomb->updateProperties($parent, $user);
				} catch (TypeError $e) {
					dol_syslog('productvariantpriceupdate setup batch_update: TypeError in updateProperties for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$e->getMessage(), LOG_ERR);
					$batchNbErrors++;
					$batchErrorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
					continue;
				}
				if ($updateResult < 0) {
					dol_syslog('productvariantpriceupdate setup batch_update: updateProperties failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$currcomb->error, LOG_ERR);
					$batchNbErrors++;
					$batchErrorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
				} else {
					$batchNbUpdated++;
				}
			}
		}
	} else {
		dol_syslog('productvariantpriceupdate setup batch_update: SQL query failed: '.$db->lasterror(), LOG_ERR);
		$batchNbErrors++;
	}

	$batchRan = true;
	$batchDone = ($batchNbParentsProcessed < $batchSize);

	if ($batchNbErrors) {
		setEventMessages($langs->trans("AllVariantPricesUpdateErrors", $batchNbErrors), null, 'errors');
	}
	if ($batchNbUpdated) {
		setEventMessages($langs->trans("AllVariantPricesUpdated", $batchNbUpdated), null, 'mesgs');
	}
}

if ($action == 'update_all_variant_prices' && isModEnabled('variants')) {
	require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductCombination.class.php';
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

	$nbUpdated = 0;
	$nbErrors = 0;

	$resql = $db->query('SELECT DISTINCT fk_product_parent FROM '.MAIN_DB_PREFIX.'product_attribute_combination WHERE entity IN ('.getEntity('product').')');

	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$parent = new Product($db);
			if ($parent->fetch((int) $obj->fk_product_parent) <= 0) {
				dol_syslog('productvariantpriceupdate setup update_all: Failed to fetch product id='.$obj->fk_product_parent, LOG_ERR);
				continue;
			}

			$comb = new ProductCombination($db);
			$combinations = $comb->fetchAllByFkProductParent($parent->id);

			foreach ($combinations as $currcomb) {
				$typeCheck = pvpu_check_combination_types($currcomb);
				if ($typeCheck !== true) {
					dol_syslog('productvariantpriceupdate setup update_all: type check failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$typeCheck, LOG_ERR);
					$nbErrors++;
					$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
					continue;
				}
				try {
					$updateResult = $currcomb->updateProperties($parent, $user);
				} catch (TypeError $e) {
					dol_syslog('productvariantpriceupdate setup update_all: TypeError in updateProperties for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$e->getMessage(), LOG_ERR);
					$nbErrors++;
					$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
					continue;
				}
				if ($updateResult < 0) {
					dol_syslog('productvariantpriceupdate setup update_all: updateProperties failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$currcomb->error, LOG_ERR);
					$nbErrors++;
					$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
				} else {
					$nbUpdated++;
				}
			}
		}
	} else {
		dol_syslog('productvariantpriceupdate setup update_all: SQL query failed: '.$db->lasterror(), LOG_ERR);
		$nbErrors++;
	}

	if ($nbErrors) {
		setEventMessages($langs->trans("AllVariantPricesUpdateErrors", $nbErrors), null, 'errors');
	}
	if ($nbUpdated) {
		setEventMessages($langs->trans("AllVariantPricesUpdated", $nbUpdated), null, 'mesgs');
	}
}

if ($action == 'reprocess_error_products' && isModEnabled('variants')) {
	require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductCombination.class.php';
	require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

	$reprocessIds = array_filter(array_map('intval', (array) GETPOST('reprocess_ids', 'array')));
	$nbReprocessUpdated = 0;
	$nbReprocessErrors = 0;

	if (GETPOSTISSET('next_batch_offset')) {
		$continueOffset = max(0, (int) GETPOST('next_batch_offset', 'int'));
		$continueBatchSize = max(1, (int) GETPOST('batch_size', 'int'));
		$progressStart = max(1, (int) GETPOST('batch_progress_start', 'int'));
		$progressEnd = max(0, (int) GETPOST('batch_progress_end', 'int'));
		$progressTotal = max(0, (int) GETPOST('batch_progress_total', 'int'));
	}

	foreach ($reprocessIds as $productId) {
		$parent = new Product($db);
		if ($parent->fetch($productId) <= 0) {
			dol_syslog('productvariantpriceupdate setup reprocess: Failed to fetch product id='.$productId, LOG_ERR);
			continue;
		}

		$comb = new ProductCombination($db);
		$combinations = $comb->fetchAllByFkProductParent($parent->id);

		foreach ($combinations as $currcomb) {
			$typeCheck = pvpu_check_combination_types($currcomb);
			if ($typeCheck !== true) {
				dol_syslog('productvariantpriceupdate setup reprocess: type check failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$typeCheck, LOG_ERR);
				$nbReprocessErrors++;
				$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
				continue;
			}
			try {
				$updateResult = $currcomb->updateProperties($parent, $user);
			} catch (TypeError $e) {
				dol_syslog('productvariantpriceupdate setup reprocess: TypeError in updateProperties for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$e->getMessage(), LOG_ERR);
				$nbReprocessErrors++;
				$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
				continue;
			}
			if ($updateResult < 0) {
				dol_syslog('productvariantpriceupdate setup reprocess: updateProperties failed for combination id='.$currcomb->id.' (parent id='.$parent->id.'): '.$currcomb->error, LOG_ERR);
				$nbReprocessErrors++;
				$errorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
			} else {
				$nbReprocessUpdated++;
			}
		}
	}

	if ($nbReprocessErrors) {
		setEventMessages($langs->trans("AllVariantPricesUpdateErrors", $nbReprocessErrors), null, 'errors');
	}
	if ($nbReprocessUpdated) {
		setEventMessages($langs->trans("AllVariantPricesUpdated", $nbReprocessUpdated), null, 'mesgs');
	}
}

if (($action == 'pvpu_presetvat' || $action == 'pvpu_setvat') && isModEnabled('variants')) {
	$setVat = $pvpu->parseVatSelection($setVatSelection);
	if ($setVat === null) {
		setEventMessages($langs->trans("ErrorSetVatRateNotFound", $setVatSelection), null, 'errors');
		$action = '';
	}
}

if ($action == 'pvpu_presetvat' && $setVat !== null) {
	// Figures for the confirmation question
	$resql = $db->query('SELECT COUNT(DISTINCT pac.fk_product_parent) as nbparents, COUNT(pac.rowid) as nbvariants'.pvpu_sql_set_vat_parents($setVatScope));
	$obj = $resql ? $db->fetch_object($resql) : null;
	$setVatConfirmCounts = array('parents' => $obj ? (int) $obj->nbparents : 0, 'variants' => $obj ? (int) $obj->nbvariants : 0);
}

if ($action == 'pvpu_setvat' && $confirm == 'yes' && $setVat !== null) {
	$hasMoreRows = false;
	$sql = 'SELECT DISTINCT pac.fk_product_parent'.pvpu_sql_set_vat_parents($setVatScope);
	$sql .= ' AND pac.fk_product_parent > '.((int) $setVatLastId);
	$sql .= ' ORDER BY pac.fk_product_parent';
	$sql .= ' LIMIT '.((int) $setVatBatchSize + 1);	// One extra row tells us whether another batch is needed

	$resql = $db->query($sql);
	$parentIds = [];
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$parentIds[] = (int) $obj->fk_product_parent;
		}
		$db->free($resql);
		$hasMoreRows = (count($parentIds) > $setVatBatchSize);
		$parentIds = array_slice($parentIds, 0, $setVatBatchSize);
	} else {
		dol_syslog('productvariantpriceupdate setup set_vat: SQL query failed: '.$db->lasterror(), LOG_ERR);
		$setVatNbErrors++;
	}

	foreach ($parentIds as $parentId) {
		$setVatLastId = $parentId;
		$parent = new Product($db);
		if ($parent->fetch($parentId) <= 0) {
			dol_syslog('productvariantpriceupdate setup set_vat: Failed to fetch parent product id='.$parentId, LOG_ERR);
			$setVatNbErrors++;
			continue;
		}

		$alreadySet = ((string) $parent->default_vat_code === $setVat['code'])
			&& abs((float) $parent->tva_tx - $setVat['rate']) < 0.0001
			&& (int) $parent->tva_npr === $setVat['npr'];
		if ($alreadySet) {
			$setVatNbUnchanged++;
		} elseif ($pvpu->applyVatToProduct($parent, $user, $setVat['rate'], $setVat['code'], $setVat['npr'], $setVat['localtaxes']) < 0) {
			// Product::update() of the parent also updated its variants (core), the trigger restoring their VAT code
			dol_syslog('productvariantpriceupdate setup set_vat: failed for parent id='.$parent->id.': '.$pvpu->error.' '.implode(', ', $pvpu->errors), LOG_ERR);
			$setVatNbErrors++;
			$setVatErrorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
			continue;
		} else {
			$setVatNbParents++;
		}

		// Make sure all variants have the parent VAT (e.g. if the automatic restore is disabled)
		$nbErr = $pvpu->syncVariantsOfParent($parent, $user, $setVatNbVariants);
		if ($nbErr) {
			$setVatNbErrors += $nbErr;
			$setVatErrorProducts[$parent->id] = array('id' => $parent->id, 'ref' => $parent->ref, 'label' => $parent->label);
		}
	}

	$setVatRan = true;
	$setVatDone = !$hasMoreRows;

	if ($setVatNbErrors) {
		setEventMessages($langs->trans("SetVatErrors", $setVatNbErrors), null, 'errors');
	}
	if ($setVatNbParents || $setVatNbUnchanged) {
		setEventMessages($langs->trans("SetVatDone", $setVat['label'], $setVatNbParents, $setVatNbUnchanged), null, 'mesgs');
	}
}

if ($action == 'sync_variant_vat_codes' && isModEnabled('variants')) {
	$parentCache = [];
	$hasMoreRows = false;

	$sql = 'SELECT pac.fk_product_parent, pac.fk_product_child';
	$sql .= ' FROM '.MAIN_DB_PREFIX.'product_attribute_combination as pac';
	$sql .= ' INNER JOIN '.MAIN_DB_PREFIX.'product as p ON p.rowid = pac.fk_product_parent';
	$sql .= ' INNER JOIN '.MAIN_DB_PREFIX.'product as c ON c.rowid = pac.fk_product_child';
	$sql .= ProductVariantPriceUpdate::sqlVatMismatchWhere();
	$sql .= ' AND pac.fk_product_child > '.((int) $vatSyncLastId);
	$sql .= ' ORDER BY pac.fk_product_child';
	$sql .= ' LIMIT '.((int) $vatSyncBatchSize + 1); // One extra row tells us whether another batch is needed

	$resql = $db->query($sql);
	$rows = [];
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$rows[] = $obj;
		}
		$db->free($resql);
		$hasMoreRows = (count($rows) > $vatSyncBatchSize);
		$rows = array_slice($rows, 0, $vatSyncBatchSize);

		foreach ($rows as $obj) {
			$vatSyncLastId = (int) $obj->fk_product_child;

			$parentId = (int) $obj->fk_product_parent;
			if (!isset($parentCache[$parentId])) {
				$parentCache[$parentId] = new Product($db);
				if ($parentCache[$parentId]->fetch($parentId) <= 0) {
					$parentCache[$parentId] = null;
				}
			}
			$parent = $parentCache[$parentId];
			if ($parent === null) {
				dol_syslog('productvariantpriceupdate setup sync_vat: Failed to fetch parent product id='.$parentId, LOG_ERR);
				$vatSyncNbErrors++;
				continue;
			}

			$child = new Product($db);
			if ($child->fetch((int) $obj->fk_product_child) <= 0) {
				dol_syslog('productvariantpriceupdate setup sync_vat: Failed to fetch child product id='.$obj->fk_product_child, LOG_ERR);
				$vatSyncNbErrors++;
				continue;
			}

			if ($pvpu->syncVariantVatFromParent($parent, $child, $user) < 0) {
				dol_syslog('productvariantpriceupdate setup sync_vat: failed for child id='.$child->id.' (parent id='.$parent->id.'): '.$pvpu->error.' '.implode(', ', $pvpu->errors), LOG_ERR);
				$vatSyncNbErrors++;
				$vatSyncErrorProducts[$child->id] = array('id' => $child->id, 'ref' => $child->ref, 'label' => $child->label);
			} else {
				$vatSyncNbUpdated++;
			}
		}
	} else {
		dol_syslog('productvariantpriceupdate setup sync_vat: SQL query failed: '.$db->lasterror(), LOG_ERR);
		$vatSyncNbErrors++;
	}

	$vatSyncRan = true;
	$vatSyncDone = !$hasMoreRows;

	if ($vatSyncNbErrors) {
		setEventMessages($langs->trans("VariantVatSyncErrors", $vatSyncNbErrors), null, 'errors');
	}
	if ($vatSyncNbUpdated) {
		setEventMessages($langs->trans("VariantVatSynced", $vatSyncNbUpdated), null, 'mesgs');
	}
}

// Count variants whose VAT differs from their parent (after actions, so the figure is up to date)
if (isModEnabled('variants')) {
	$sql = 'SELECT COUNT(pac.rowid) as nb';
	$sql .= ' FROM '.MAIN_DB_PREFIX.'product_attribute_combination as pac';
	$sql .= ' INNER JOIN '.MAIN_DB_PREFIX.'product as p ON p.rowid = pac.fk_product_parent';
	$sql .= ' INNER JOIN '.MAIN_DB_PREFIX.'product as c ON c.rowid = pac.fk_product_child';
	$sql .= ProductVariantPriceUpdate::sqlVatMismatchWhere();
	$resql = $db->query($sql);
	if ($resql) {
		$obj = $db->fetch_object($resql);
		if ($obj) {
			$nbVatMismatch = (int) $obj->nb;
		}
	} else {
		dol_syslog('productvariantpriceupdate setup sync_vat count: SQL query failed: '.$db->lasterror(), LOG_ERR);
	}

	// Pre-check: parent products whose VAT code cannot be selected on document lines (their variants are not synced)
	$resql = $db->query(ProductVariantPriceUpdate::sqlParentsWithInvalidVatCode());
	if ($resql) {
		while ($obj = $db->fetch_object($resql)) {
			$nbInvalidVatParents++;
			if (count($invalidVatParents) < 100) {
				$invalidVatParents[] = $obj;
			}
		}
		$db->free($resql);
	} else {
		dol_syslog('productvariantpriceupdate setup invalid VAT code check: SQL query failed: '.$db->lasterror(), LOG_ERR);
	}
}

/*
 * Helpers
 */

/**
 * Returns the FROM/WHERE SQL part selecting the variant combinations of the parent products
 * targeted by the "Set VAT on parent products" tool.
 *
 * @param string $scope 'all' for all parent products, 'invalid' for parent products with an unknown VAT code
 * @return string
 */
function pvpu_sql_set_vat_parents(string $scope): string
{
	global $db;

	$sql = ' FROM '.$db->prefix().'product_attribute_combination as pac';
	$sql .= ' INNER JOIN '.$db->prefix().'product as p ON p.rowid = pac.fk_product_parent';
	$sql .= ' WHERE pac.entity IN ('.getEntity('product').')';
	if ($scope == 'invalid') {
		$sql .= " AND COALESCE(p.default_vat_code, '') <> ''";
		$sql .= ' AND NOT '.ProductVariantPriceUpdate::sqlVatCodeExists('p.default_vat_code', 'p.tva_tx');
	}
	return $sql;
}

/**
 * Checks that numeric fields on a combination object contain valid numeric values.
 * Returns true on success, or a human-readable error string describing the first
 * bad field found (so the caller can surface it to the user and skip the update).
 *
 * @param ProductCombination $comb
 * @return true|string
 */
function pvpu_check_combination_types(ProductCombination $comb)
{
	if (!is_numeric($comb->variation_price)) {
		return 'variation_price is not numeric: '.var_export($comb->variation_price, true);
	}
	if (!is_numeric($comb->variation_weight)) {
		return 'variation_weight is not numeric: '.var_export($comb->variation_weight, true);
	}
	if (!is_numeric($comb->variation_price_percentage)) {
		return 'variation_price_percentage is not numeric: '.var_export($comb->variation_price_percentage, true);
	}
	if (!empty($comb->variation_price_levels) && is_array($comb->variation_price_levels)) {
		foreach ($comb->variation_price_levels as $i => $level) {
			if (is_object($level)) {
				if (!is_numeric($level->variation_price)) {
					return 'variation_price_levels['.$i.'].variation_price is not numeric: '.var_export($level->variation_price, true);
				}
				if (!is_numeric($level->variation_price_percentage)) {
					return 'variation_price_levels['.$i.'].variation_price_percentage is not numeric: '.var_export($level->variation_price_percentage, true);
				}
			}
		}
	}
	return true;
}

/**
 * Casts numeric fields on a combination object to their expected types so that
 * ProductCombination::updateProperties() does not receive strings in arithmetic.
 * Call this only after pvpu_check_combination_types() has passed, or to fix known-safe data.
 *
 * @param ProductCombination $comb
 */
function pvpu_sanitize_combination_types(ProductCombination $comb): void
{
	$comb->variation_price            = (float) $comb->variation_price;
	$comb->variation_weight           = (float) $comb->variation_weight;
	$comb->variation_price_percentage = (int) $comb->variation_price_percentage;
	if (!empty($comb->variation_price_levels) && is_array($comb->variation_price_levels)) {
		foreach ($comb->variation_price_levels as $level) {
			if (is_object($level)) {
				$level->variation_price            = (float) $level->variation_price;
				$level->variation_price_percentage = (int) $level->variation_price_percentage;
			}
		}
	}
}

/**
 * Renders a reprocess form: product list with links and a submit button.
 * $extraHiddenFields carries batch-continuation state across the POST round-trip.
 *
 * @param array<int,array{id:int,ref:string,label:string}> $products
 * @param array<string,scalar> $extraHiddenFields
 */
function pvpu_print_error_product_form(array $products, array $extraHiddenFields = []): void
{
	global $langs;

	print '<p><strong>'.$langs->trans("ErrorProductsList").'</strong></p>';
	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="reprocess_error_products">';
	foreach ($extraHiddenFields as $name => $value) {
		print '<input type="hidden" name="'.dol_escape_htmltag($name).'" value="'.dol_escape_htmltag((string) $value).'">';
	}
	print '<ul>';
	foreach ($products as $prod) {
		$url = DOL_URL_ROOT.'/product/card.php?id='.(int) $prod['id'];
		print '<li><a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($prod['ref']);
		if ($prod['label']) {
			print ' — '.dol_escape_htmltag($prod['label']);
		}
		print '</a></li>';
		print '<input type="hidden" name="reprocess_ids[]" value="'.(int) $prod['id'].'">';
	}
	print '</ul>';
	print '<input type="submit" class="button" value="'.$langs->trans("ReprocessErrorProducts").'">';
	print '</form>';
}

/*
 * View
 */

$title = "ProductVariantPriceUpdateSetup";

llxHeader('', $langs->trans($title), '', '', 0, 0, '', '', '', 'mod-productvariantpriceupdate page-admin');

$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans($title), $linkback, 'object_productvariantpriceupdate@productvariantpriceupdate');

$head = productVariantPriceUpdateAdminPrepareHead();
print dol_get_fiche_head($head, 'Setup', $langs->trans($title), -1, "setup");

// Stats and bulk update
if (isModEnabled('variants')) {
	print load_fiche_titre($langs->trans("VariantPriceUpdateTool"), '', '');

	print '<div class="div-table-responsive-no-min">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<td>'.$langs->trans("Statistic").'</td>';
	print '<td class="right">'.$langs->trans("Value").'</td>';
	print '</tr>';

	print '<tr class="oddeven">';
	print '<td>'.$langs->trans("NbParentProducts").'</td>';
	print '<td class="right"><strong>'.$nbParentProducts.'</strong></td>';
	print '</tr>';

	print '<tr class="oddeven">';
	print '<td>'.$langs->trans("NbChildProducts").'</td>';
	print '<td class="right"><strong>'.$nbChildProducts.'</strong></td>';
	print '</tr>';

	print '</table>';
	print '</div>';

	print '<br>';

	print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="update_all_variant_prices">';
	print '<input type="submit" class="button" value="'.$langs->trans("UpdateAllVariantPrices").'">';
	print '</form>';

	if (!empty($errorProducts) && $continueOffset === null) {
		pvpu_print_error_product_form($errorProducts);
	}

	print '<br>';

	// Batch update section
	print load_fiche_titre($langs->trans("BatchVariantPriceUpdate"), '', '');

	if ($batchRan) {
		$nextOffset = $batchOffset + $batchNbParentsProcessed;
		$nbRemaining = max(0, $batchNbParentsTotal - $nextOffset);

		print '<p>';
		print $langs->trans("BatchProgress", $batchOffset + 1, min($nextOffset, $batchNbParentsTotal), $batchNbParentsTotal);
		if ($nbRemaining > 0) {
			print ' — '.$langs->trans("BatchRemaining", $nbRemaining);
		}
		print '</p>';

		if (!empty($batchErrorProducts)) {
			pvpu_print_error_product_form($batchErrorProducts, array(
				'next_batch_offset'    => $nextOffset,
				'batch_size'          => $batchSize,
				'batch_progress_start' => $batchOffset + 1,
				'batch_progress_end'   => min($nextOffset, $batchNbParentsTotal),
				'batch_progress_total' => $batchNbParentsTotal,
			));
		}

		if ($batchDone) {
			print '<p><strong>'.$langs->trans("BatchComplete").'</strong></p>';
		} else {
			print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
			print '<input type="hidden" name="token" value="'.newToken().'">';
			print '<input type="hidden" name="action" value="batch_update_variant_prices">';
			print '<input type="hidden" name="batch_offset" value="'.$nextOffset.'">';
			print '<input type="hidden" name="batch_size" value="'.$batchSize.'">';
			print '<input type="submit" class="button" value="'.$langs->trans("BatchContinue").'">';
			print '</form>';
		}
	} elseif ($continueOffset !== null) {
		if ($progressTotal > 0) {
			$nbRemaining = max(0, $progressTotal - $progressEnd);
			print '<p>';
			print $langs->trans("BatchProgress", $progressStart, $progressEnd, $progressTotal);
			if ($nbRemaining > 0) {
				print ' — '.$langs->trans("BatchRemaining", $nbRemaining);
			}
			print '</p>';
		}

		if (!empty($errorProducts)) {
			pvpu_print_error_product_form($errorProducts, array(
				'next_batch_offset'    => $continueOffset,
				'batch_size'          => $continueBatchSize,
				'batch_progress_start' => $progressStart,
				'batch_progress_end'   => $progressEnd,
				'batch_progress_total' => $progressTotal,
			));
		}

		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="batch_update_variant_prices">';
		print '<input type="hidden" name="batch_offset" value="'.$continueOffset.'">';
		print '<input type="hidden" name="batch_size" value="'.$continueBatchSize.'">';
		print '<input type="submit" class="button" value="'.$langs->trans("BatchContinue").'">';
		print '</form>';
	} else {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="batch_update_variant_prices">';
		print '<input type="hidden" name="batch_offset" value="0">';
		print '<label for="batch_size">'.$langs->trans("BatchSize").'</label> ';
		print '<input type="number" id="batch_size" name="batch_size" value="50" min="1" style="width:80px;"> ';
		print '<input type="submit" class="button" value="'.$langs->trans("BatchRun").'">';
		print '</form>';
	}

	print '<br>';

	// VAT code sync section
	print load_fiche_titre($langs->trans("VariantVatSyncTool"), '', '');
	print '<p class="opacitymedium">'.$langs->trans("VariantVatSyncHelp").'</p>';
	if (version_compare(DOL_VERSION, '22.0.0', '>=')) {
		print info_admin($langs->trans("VariantVatFixedInCore", DOL_VERSION));
	} elseif (getDolGlobalInt('MAIN_MODULE_PRODUCTVARIANTPRICEUPDATE_TRIGGERS')) {
		print '<div class="div-table-responsive-no-min">';
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<td>'.$langs->trans("Parameter").'</td>';
		print '<td class="right">'.$langs->trans("Value").'</td>';
		print '</tr>';
		print '<tr class="oddeven">';
		print '<td>'.$langs->trans("VariantVatAutoFix").'</td>';
		print '<td class="right">'.ajax_constantonoff('PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE', array(), $conf->entity, 0, 0, 0, 2, 0, 1).'</td>';
		print '</tr>';
		print '</table>';
		print '</div>';
		print '<br>';
	} else {
		print info_admin($langs->trans("VariantVatAutoFixNeedsReactivation"), 0, 0, 'warning');
	}

	print '<div class="div-table-responsive-no-min">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<td>'.$langs->trans("Statistic").'</td>';
	print '<td class="right">'.$langs->trans("Value").'</td>';
	print '</tr>';
	print '<tr class="oddeven">';
	print '<td>'.$langs->trans("NbVariantsVatMismatch").'</td>';
	print '<td class="right"><strong>'.$nbVatMismatch.'</strong></td>';
	print '</tr>';
	print '<tr class="oddeven">';
	print '<td>'.$langs->trans("NbParentsInvalidVatCode").'</td>';
	print '<td class="right"><strong'.($nbInvalidVatParents ? ' class="error"' : '').'>'.$nbInvalidVatParents.'</strong></td>';
	print '</tr>';
	print '</table>';
	print '</div>';

	if ($nbInvalidVatParents > 0) {
		print '<br>';
		print info_admin($langs->trans("VariantVatInvalidParentCodes", $nbInvalidVatParents, ($mysoc->country ? $mysoc->country : $mysoc->country_code)), 0, 0, 'warning');
		print '<div class="div-table-responsive-no-min">';
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<td>'.$langs->trans("ParentProductRef").'</td>';
		print '<td>'.$langs->trans("Label").'</td>';
		print '<td class="right">'.$langs->trans("VATRate").'</td>';
		print '<td>'.$langs->trans("VATCode").'</td>';
		print '<td class="right">'.$langs->trans("Variants").'</td>';
		print '</tr>';
		foreach ($invalidVatParents as $obj) {
			$url = DOL_URL_ROOT.'/product/price.php?id='.(int) $obj->rowid;
			print '<tr class="oddeven">';
			print '<td><a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer">'.img_picto('', 'product', 'class="pictofixedwidth"').dol_escape_htmltag($obj->ref).'</a></td>';
			print '<td>'.dol_escape_htmltag($obj->label).'</td>';
			print '<td class="right">'.vatrate($obj->tva_tx, true).'</td>';
			print '<td><span class="error">'.dol_escape_htmltag($obj->default_vat_code).'</span></td>';
			print '<td class="right">'.((int) $obj->nb_variants).'</td>';
			print '</tr>';
		}
		if ($nbInvalidVatParents > count($invalidVatParents)) {
			print '<tr class="oddeven"><td colspan="5" class="opacitymedium">'.$langs->trans("AndNMore", $nbInvalidVatParents - count($invalidVatParents)).'</td></tr>';
		}
		print '</table>';
		print '</div>';
		print '<br>';
	}

	if (!empty($vatSyncErrorProducts)) {
		print '<p><strong>'.$langs->trans("VariantVatSyncErrorProducts").'</strong></p>';
		print '<ul>';
		foreach ($vatSyncErrorProducts as $prod) {
			$url = DOL_URL_ROOT.'/product/price.php?id='.(int) $prod['id'];
			print '<li><a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($prod['ref']);
			if ($prod['label']) {
				print ' — '.dol_escape_htmltag($prod['label']);
			}
			print '</a></li>';
		}
		print '</ul>';
	}

	if ($vatSyncRan && !$vatSyncDone) {
		// Continue from the last processed variant: rows that failed are not retried in the same run
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="sync_variant_vat_codes">';
		print '<input type="hidden" name="vat_sync_last_id" value="'.((int) $vatSyncLastId).'">';
		print '<input type="hidden" name="vat_sync_batch_size" value="'.((int) $vatSyncBatchSize).'">';
		print '<input type="submit" class="button" value="'.$langs->trans("BatchContinue").'">';
		print '</form>';
	} elseif ($nbVatMismatch > 0) {
		if ($vatSyncRan) {
			print '<p><strong>'.$langs->trans("BatchComplete").'</strong></p>';
		}
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="sync_variant_vat_codes">';
		print '<input type="hidden" name="vat_sync_last_id" value="0">';
		print '<label for="vat_sync_batch_size">'.$langs->trans("BatchSize").'</label> ';
		print '<input type="number" id="vat_sync_batch_size" name="vat_sync_batch_size" value="'.((int) $vatSyncBatchSize).'" min="1" style="width:80px;"> ';
		print '<input type="submit" class="button" value="'.$langs->trans("SyncVariantVatCodes").'">';
		print '</form>';
	} elseif ($nbInvalidVatParents == 0) {
		print '<p>'.img_picto('', 'tick', 'class="pictofixedwidth"').$langs->trans("VariantVatAllInSync").'</p>';
	}

	// Set VAT on parent products
	print '<br>';
	print load_fiche_titre($langs->trans("SetVatOnParentProducts"), '', '');
	print '<p class="opacitymedium">'.$langs->trans("SetVatOnParentProductsHelp").'</p>';

	$form = new Form($db);
	$setVatHidden = array(
		array('type' => 'hidden', 'name' => 'pvpu_set_vat', 'value' => $setVatSelection),
		array('type' => 'hidden', 'name' => 'pvpu_set_vat_scope', 'value' => $setVatScope),
		array('type' => 'hidden', 'name' => 'pvpu_set_vat_batch_size', 'value' => $setVatBatchSize),
		array('type' => 'hidden', 'name' => 'pvpu_set_vat_last_id', 'value' => 0),
	);

	if ($action == 'pvpu_presetvat' && $setVatConfirmCounts !== null) {
		if ($setVatConfirmCounts['parents'] > 0) {
			print $form->formconfirm(
				$_SERVER['PHP_SELF'],
				$langs->trans("SetVatOnParentProducts"),
				$langs->trans("ConfirmSetVatOnParentProducts", $setVat['label'], $setVatConfirmCounts['parents'], $setVatConfirmCounts['variants']),
				'pvpu_setvat',
				$setVatHidden,
				'yes',
				0,
				0,
				500,
				0
			);
		} else {
			print '<p>'.$langs->trans("SetVatNoParentProducts").'</p>';
		}
	}

	if (!empty($setVatErrorProducts)) {
		print '<p><strong>'.$langs->trans("ErrorProductsList").'</strong></p>';
		print '<ul>';
		foreach ($setVatErrorProducts as $prod) {
			$url = DOL_URL_ROOT.'/product/price.php?id='.(int) $prod['id'];
			print '<li><a href="'.dol_escape_htmltag($url).'" target="_blank" rel="noopener noreferrer">'.dol_escape_htmltag($prod['ref']);
			if ($prod['label']) {
				print ' — '.dol_escape_htmltag($prod['label']);
			}
			print '</a></li>';
		}
		print '</ul>';
	}

	if ($setVatRan && !$setVatDone) {
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="pvpu_setvat">';
		print '<input type="hidden" name="confirm" value="yes">';
		print '<input type="hidden" name="pvpu_set_vat" value="'.dol_escape_htmltag($setVatSelection).'">';
		print '<input type="hidden" name="pvpu_set_vat_scope" value="'.dol_escape_htmltag($setVatScope).'">';
		print '<input type="hidden" name="pvpu_set_vat_batch_size" value="'.((int) $setVatBatchSize).'">';
		print '<input type="hidden" name="pvpu_set_vat_last_id" value="'.((int) $setVatLastId).'">';
		print '<input type="submit" class="button" value="'.$langs->trans("BatchContinue").'">';
		print '</form>';
	} else {
		if ($setVatRan) {
			print '<p><strong>'.$langs->trans("BatchComplete").'</strong></p>';
		}
		print '<form method="POST" action="'.$_SERVER['PHP_SELF'].'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="pvpu_presetvat">';
		print '<div class="div-table-responsive-no-min">';
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre"><td>'.$langs->trans("Parameter").'</td><td>'.$langs->trans("Value").'</td></tr>';
		print '<tr class="oddeven"><td>'.$langs->trans("VATRate").'</td><td>';
		// Same select as the "Update VAT" form of the product price card (sales VAT rates with codes), wider to show the codes
		print str_replace('maxwidth100', 'minwidth200', $form->load_tva('pvpu_set_vat', $setVatSelection, $mysoc, null, 0, 0, '', false, 1, 1));
		print '</td></tr>';
		print '<tr class="oddeven"><td>'.$langs->trans("SetVatScope").'</td><td>';
		print $form->selectarray('pvpu_set_vat_scope', array(
			'all' => $langs->trans("SetVatScopeAll", $nbParentProducts),
			'invalid' => $langs->trans("SetVatScopeInvalid", $nbInvalidVatParents),
		), $setVatScope);
		print '</td></tr>';
		print '<tr class="oddeven"><td><label for="pvpu_set_vat_batch_size">'.$langs->trans("BatchSize").'</label></td><td>';
		print '<input type="number" id="pvpu_set_vat_batch_size" name="pvpu_set_vat_batch_size" value="'.((int) $setVatBatchSize).'" min="1" style="width:80px;">';
		print '</td></tr>';
		print '</table>';
		print '</div>';
		print '<input type="submit" class="button" value="'.$langs->trans("SetVat").'">';
		print '</form>';
	}
} else {
	print '<div class="warning">'.$langs->trans("WarningModuleNotEnabled", 'Variants').'</div>';
}

print dol_get_fiche_end();

llxFooter();
$db->close();

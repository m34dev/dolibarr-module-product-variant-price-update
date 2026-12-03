<?php
/* Copyright (C) 2026		William Mead			<william@m34d.com>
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
 * \file        htdocs/productvariantpriceupdate/class/productvariantpriceupdate.class.php
 * \ingroup     productvariantpriceupdate
 * \brief       Business logic for ProductVariantPriceUpdate module
 */

require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

/**
 * Class for ProductVariantPriceUpdate
 */
class ProductVariantPriceUpdate
{
	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();

	/**
	 * Handles each row of a variant import profile, dispatching to the appropriate handler
	 * based on the import code. Returns 1 to replace standard import_insert() (which cannot
	 * handle llx_product_attribute_combination due to the missing import_key column).
	 *
	 * @param	array		$parameters		Hook metadatas: 'datatoimport', 'arrayrecord', 'array_match_file_to_database'
	 * @param	mixed		&$object		Not used
	 * @param	string		&$action		Not used
	 * @param	HookManager	$hookmanager	Hook manager
	 * @return	int							< 0 on error, 0 on success (standard code runs), 1 to replace standard code
	 */
	public function ImportInsert($parameters, &$object, &$action, $hookmanager): int
	{
		if ($parameters['datatoimport'] === 'productvariantpriceupdate_variantprices') {
			return $this->importUpdateVariantPrices($parameters);
		}
		if ($parameters['datatoimport'] === 'productvariantpriceupdate_newvariants') {
			return $this->importCreateVariant($parameters);
		}
		return 0;
	}

	/**
	 * Handles a row of the variant price update import: updates variation_price and
	 * variation_weight on an existing combination then re-applies prices to the child.
	 *
	 * @param	array	$parameters		Hook parameters including 'arrayrecord', 'array_match_file_to_database'
	 * @return	int						< 0 on error, 1 to replace standard code
	 */
	private function importUpdateVariantPrices(array $parameters): int
	{
		global $db, $langs, $user;

		$langs->load("productvariantpriceupdate@productvariantpriceupdate");

		if (!$user->hasRight('produit', 'creer') && !$user->hasRight('service', 'creer')) {
			$this->error = $langs->trans("NotEnoughPermissions");
			return -1;
		}

		$colValues = $this->buildColValues($parameters);

		$childRef           = $colValues['pac.fk_product_child'] ?? null;
		$variationPrice     = $colValues['pac.variation_price'] ?? null;
		$variationIsPercent = $colValues['pac.variation_price_percentage'] ?? null;
		$variationWeight    = $colValues['pac.variation_weight'] ?? null;

		if (empty($childRef)) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("ChildProductRef"));
			return -1;
		}
		if ($variationPrice === null) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariationPrice"));
			return -1;
		}
		if ($variationIsPercent === null) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariationPriceIsPercent"));
			return -1;
		}

		require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductCombination.class.php';
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

		$child = new Product($db);
		if ($child->fetch(0, $childRef) <= 0) {
			dol_syslog(__METHOD__.' Could not fetch child product ref='.$childRef, LOG_ERR);
			$this->error = $langs->trans("ErrorProductNotFound", $childRef);
			return -1;
		}

		$comb = new ProductCombination($db);
		if ($comb->fetchByFkProductChild($child->id) <= 0) {
			dol_syslog(__METHOD__.' No combination found for child product id='.$child->id.' ref='.$childRef, LOG_ERR);
			$this->error = $langs->trans("ErrorNotACombinationProduct", $childRef);
			return -1;
		}

		$comb->variation_price            = (float) $variationPrice;
		$comb->variation_price_percentage = (int) $variationIsPercent;
		if ($variationWeight !== null) {
			$comb->variation_weight = (float) $variationWeight;
		}

		$result = $comb->update($user);
		if ($result < 0) {
			dol_syslog(__METHOD__.' update() failed for child ref='.$childRef.': '.$comb->error, LOG_ERR);
			$this->error = $comb->error ?: $db->lasterror();
			return -1;
		}

		// Increment the driver's update counter directly on the object — this is what
		// the simulation summary displays. Using $parameters['obj'] (an object handle)
		// is reliable across by-value array copies, unlike scalar references.
		$parameters['obj']->nbupdate++;

		return 1;
	}

	/**
	 * Handles a row of the new variant creation import: looks up the parent product,
	 * attribute and attribute value by ref, then calls createProductCombination().
	 *
	 * @param	array	$parameters		Hook parameters including 'arrayrecord', 'array_match_file_to_database'
	 * @return	int						< 0 on error, 1 to replace standard code
	 */
	/**
	 * Builds the dbfield => value map from the hook parameters.
	 * array_match_file_to_database keys are always 1-based; arrayrecord base depends
	 * on the import driver (CSV: 0-based, XLSX: 1-based).
	 *
	 * @param	array	$parameters		Hook parameters
	 * @return	array
	 */
	private function buildColValues(array $parameters): array
	{
		$zeroBased = isset($parameters['arrayrecord'][0]);
		$colValues = array();
		foreach ($parameters['array_match_file_to_database'] as $colkey => $dbfield) {
			$idx = $zeroBased ? (int) $colkey - 1 : (int) $colkey;
			$colValues[$dbfield] = $parameters['arrayrecord'][$idx]['val'] ?? null;
		}
		return $colValues;
	}

	private function importCreateVariant(array $parameters): int
	{
		global $db, $langs, $user;

		$langs->load("productvariantpriceupdate@productvariantpriceupdate");

		if (!$user->hasRight('produit', 'creer') && !$user->hasRight('service', 'creer')) {
			$this->error = $langs->trans("NotEnoughPermissions");
			return -1;
		}

		$colValues = $this->buildColValues($parameters);

		$parentRef          = $colValues['pac.fk_product_parent'] ?? null;
		$attrRef            = $colValues['pa.ref'] ?? null;
		$attrValueRef       = $colValues['pav.ref'] ?? null;
		$variantRef         = $colValues['pac.fk_product_child'] ?? null;
		$variationPrice     = $colValues['pac.variation_price'] ?? null;
		$variationIsPercent = $colValues['pac.variation_price_percentage'] ?? null;
		$variationWeight    = $colValues['pac.variation_weight'] ?? null;

		if (empty($parentRef)) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("ParentProductRef"));
			return -1;
		}
		if (empty($attrRef)) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariantAttributeRef"));
			return -1;
		}
		if (empty($attrValueRef)) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariantAttributeValueRef"));
			return -1;
		}
		if ($variationPrice === null) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariationPrice"));
			return -1;
		}
		if ($variationIsPercent === null) {
			$this->error = $langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("VariationPriceIsPercent"));
			return -1;
		}

		require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductAttribute.class.php';
		require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductCombination.class.php';
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';

		$parent = new Product($db);
		if ($parent->fetch(0, $parentRef) <= 0) {
			dol_syslog(__METHOD__.' Could not fetch parent product ref='.$parentRef, LOG_ERR);
			$this->error = $langs->trans("ErrorProductNotFound", $parentRef);
			return -1;
		}

		$attrId = 0;
		$attrObj = new ProductAttribute($db);
		foreach ($attrObj->fetchAll() as $attr) {
			if ($attr->ref === $attrRef) {
				$attrId = (int) $attr->id;
				break;
			}
		}
		if (!$attrId) {
			dol_syslog(__METHOD__.' Attribute not found ref='.$attrRef, LOG_ERR);
			$this->error = $langs->trans("ErrorAttributeNotFound", $attrRef);
			return -1;
		}

		require_once DOL_DOCUMENT_ROOT.'/variants/class/ProductAttributeValue.class.php';

		$attrValueId = 0;
		$attrValueObj = new ProductAttributeValue($db);
		foreach ($attrValueObj->fetchAllByProductAttribute($attrId) as $attrValue) {
			if ($attrValue->ref === $attrValueRef) {
				$attrValueId = (int) $attrValue->id;
				break;
			}
		}
		if (!$attrValueId) {
			dol_syslog(__METHOD__.' Attribute value not found ref='.$attrValueRef.' for attribute id='.$attrId, LOG_ERR);
			$this->error = $langs->trans("ErrorAttributeValueNotFound", $attrValueRef, $attrRef);
			return -1;
		}

		$combinations = array($attrId => $attrValueId);
		$variations = array(
			$attrId => array(
				$attrValueId => array(
					'price'  => (float) $variationPrice,
					'weight' => $variationWeight !== null ? (float) $variationWeight : 0.0,
				),
			),
		);

		$comb = new ProductCombination($db);
		$result = $comb->createProductCombination(
			$user,
			$parent,
			$combinations,
			$variations,
			(bool) (int) $variationIsPercent,
			false,
			false,
			!empty($variantRef) ? $variantRef : false
		);

		if ($result < 0) {
			dol_syslog(__METHOD__.' createProductCombination failed for parent ref='.$parentRef.': '.$comb->error, LOG_ERR);
			$this->error = $comb->error;
			return -1;
		}

		$parameters['obj']->nbinsert++;

		return 1;
	}

	/**
	 * Aligns the VAT settings (rate, VAT code, NPR flag and local taxes) of a variant (child)
	 * product with those of its parent product, keeping the child's own prices.
	 *
	 * Works around Dolibarr core ProductCombination::updateProperties() which, when
	 * multiprices are disabled, calls Product::updatePrice() without the parent's
	 * default_vat_code: the variant ends up with the parent's VAT rate but an empty VAT code,
	 * so the VAT rate is not preselected when the variant is added to a quote/order/invoice.
	 *
	 * Mirrors the "update_vat" action of core product/price.php.
	 *
	 * @param	Product	$parent		Parent product (fetched)
	 * @param	Product	$child		Variant product (fetched)
	 * @param	User	$user		User doing the update
	 * @return	int					>0 if OK, <0 if KO (error in $this->error / $this->errors)
	 */
	public function syncVariantVatFromParent(Product $parent, Product $child, User $user): int
	{
		global $db;

		$vatRate = (float) price2num($parent->tva_tx);
		$vatCode = (string) $parent->default_vat_code;
		$npr = (int) $parent->tva_npr;
		if ($vatCode !== '' && !$this->isValidVatCode($vatCode, $vatRate)) {
			global $langs;
			$langs->load("productvariantpriceupdate@productvariantpriceupdate");
			$this->error = $langs->trans("ErrorParentVatCodeNotFound", $vatCode, $parent->ref);
			return -1;
		}
		$localtaxes = array(
			'0' => (string) $parent->localtax1_type,
			'1' => (float) $parent->localtax1_tx,
			'2' => (string) $parent->localtax2_type,
			'3' => (float) $parent->localtax2_tx,
		);

		return $this->applyVatToProduct($child, $user, $vatRate, $vatCode, $npr, $localtaxes);
	}

	/**
	 * Sets the VAT (rate, VAT code, NPR and local taxes) of a product, keeping its prices
	 * (HT or TTC according to each price base). Mirrors the "update_vat" action of core
	 * product/price.php: Product::update() then Product::updatePrice() for each price level.
	 * On a parent product, Product::update() also updates its variants (core behaviour).
	 *
	 * @param	Product	$product		Product (fetched)
	 * @param	User	$user			User doing the update
	 * @param	float	$vatRate		VAT rate
	 * @param	string	$vatCode		VAT code ('' if none)
	 * @param	int		$npr			NPR flag
	 * @param	array{0:string,1:float,2:string,3:float}	$localtaxes	Local taxes: type1, rate1, type2, rate2
	 * @return	int						>0 if OK, <0 if KO (error in $this->error / $this->errors)
	 */
	public function applyVatToProduct(Product $product, User $user, float $vatRate, string $vatCode, int $npr, array $localtaxes): int
	{
		global $db;

		$db->begin();

		$product->default_vat_code = $vatCode;
		$product->tva_tx = $vatRate;
		$product->tva_npr = $npr;
		$product->localtax1_tx = $localtaxes['1'];
		$product->localtax1_type = $localtaxes['0'];
		$product->localtax2_tx = $localtaxes['3'];
		$product->localtax2_type = $localtaxes['2'];

		if ($product->update($product->id, $user) <= 0) {
			$this->error = $product->error;
			$this->errors = $product->errors;
			$db->rollback();
			return -1;
		}

		// Re-save prices with the new VAT so price_ttc/price and the price history are consistent.
		// ignore_autogen = 1: keep each level's existing price instead of regenerating them.
		if (getDolGlobalString('PRODUIT_MULTIPRICES') || getDolGlobalString('PRODUIT_CUSTOMER_PRICES_BY_QTY_MULTIPRICES') || getDolGlobalString('PRODUIT_CUSTOMER_PRICES_AND_MULTIPRICES')) {
			$limit = getDolGlobalInt('PRODUIT_MULTIPRICES_LIMIT');
			for ($i = 1; $i <= $limit; $i++) {
				if (!isset($product->multiprices[$i]) || $product->multiprices[$i] === '' || $product->multiprices[$i] === null) {
					continue;
				}
				$baseType = (isset($product->multiprices_base_type[$i]) && $product->multiprices_base_type[$i] == 'TTC') ? 'TTC' : 'HT';
				$price = (float) ($baseType == 'TTC' ? $product->multiprices_ttc[$i] : $product->multiprices[$i]);
				$minPrice = (float) ($baseType == 'TTC' ? ($product->multiprices_min_ttc[$i] ?? 0) : ($product->multiprices_min[$i] ?? 0));
				$priceByQty = empty($product->prices_by_qty[$i]) ? 0 : 1;

				$ret = $product->updatePrice($price, $baseType, $user, $vatRate, $minPrice, $i, $npr, $priceByQty, 1, $localtaxes, $vatCode);
				if ($ret < 0) {
					$this->error = $product->error;
					$this->errors = $product->errors;
					$db->rollback();
					return -1;
				}
			}
		} else {
			$baseType = ($product->price_base_type == 'TTC') ? 'TTC' : 'HT';
			$price = (float) ($baseType == 'TTC' ? $product->price_ttc : $product->price);
			$minPrice = (float) ($baseType == 'TTC' ? $product->price_min_ttc : $product->price_min);
			$priceByQty = empty($product->price_by_qty) ? 0 : 1;

			$ret = $product->updatePrice($price, $baseType, $user, $vatRate, $minPrice, 0, $npr, $priceByQty, 1, $localtaxes, $vatCode);
			if ($ret < 0) {
				$this->error = $product->error;
				$this->errors = $product->errors;
				$db->rollback();
				return -1;
			}
		}

		$db->commit();

		return 1;
	}

	/**
	 * Restores the parent VAT code on a variant after its price was updated from the parent.
	 *
	 * Dolibarr core < 22.0 ProductCombination::updateProperties() copies the parent VAT rate,
	 * NPR and prices to the variant but, in single price mode, calls Product::updatePrice()
	 * without the parent default_vat_code, so the variant VAT code is cleared.
	 * Called from the PRODUCT_PRICE_MODIFY trigger.
	 *
	 * Only fills the code when it is empty and the variant has the same VAT rate as the parent,
	 * so a VAT deliberately set differently on the variant is never overwritten. Also fixes the
	 * price history row just logged by updatePrice(). Uses plain SQL updates (no trigger fired).
	 *
	 * @param	int		$childId			Variant product id
	 * @param	string	$parentVatCode		Parent product default_vat_code
	 * @param	float	$parentVatRate		Parent product tva_tx
	 * @return	int							1 if the code was restored, 0 if nothing to do, -1 on error
	 */
	public function reapplyVariantVatCode(int $childId, string $parentVatCode, float $parentVatRate): int
	{
		global $db;

		if ($parentVatCode === '' || $childId <= 0) {
			return 0;
		}
		$bugSignature = " AND (default_vat_code IS NULL OR default_vat_code = '') AND tva_tx = ".((float) $parentVatRate);

		$sql = "UPDATE ".$db->prefix()."product SET default_vat_code = '".$db->escape($parentVatCode)."'";
		$sql .= " WHERE rowid = ".((int) $childId).$bugSignature;
		$resql = $db->query($sql);
		if (!$resql) {
			$this->error = $db->lasterror();
			dol_syslog(__METHOD__.' '.$this->error, LOG_ERR);
			return -1;
		}
		if ($db->affected_rows($resql) <= 0) {
			return 0;
		}

		// Latest price history row, logged by updatePrice() with an empty VAT code
		$resql = $db->query("SELECT MAX(rowid) as maxid FROM ".$db->prefix()."product_price WHERE fk_product = ".((int) $childId));
		$obj = $resql ? $db->fetch_object($resql) : null;
		if ($obj && $obj->maxid) {
			$sql = "UPDATE ".$db->prefix()."product_price SET default_vat_code = '".$db->escape($parentVatCode)."'";
			$sql .= " WHERE rowid = ".((int) $obj->maxid).$bugSignature;
			if (!$db->query($sql)) {
				dol_syslog(__METHOD__.' price history update failed: '.$db->lasterror(), LOG_WARNING);
			}
		}

		return 1;
	}

	/**
	 * Parses a VAT rate selected with Form::load_tva() (mode 1): '20', '20*', '20 (CODE)' or
	 * '20* (CODE)', and reads NPR and local taxes from the matching VAT dictionary entry
	 * (active sales rate of the company country), like the "update_vat" action of core
	 * product/price.php.
	 *
	 * @param	string	$selection	Selected value
	 * @return	array{rate:float,code:string,npr:int,localtaxes:array{0:string,1:float,2:string,3:float},label:string}|null	Null if no matching active sales VAT rate
	 */
	public function parseVatSelection(string $selection): ?array
	{
		global $db, $mysoc;

		$selection = trim($selection);
		$reg = array();
		$vatCode = '';
		$rateTxt = $selection;
		if (preg_match('/\((.*)\)/', $selection, $reg)) {
			$vatCode = trim($reg[1]);
			$rateTxt = preg_replace('/\s*\(.*\)/', '', $selection);
		}
		$npr = (strpos($rateTxt, '*') !== false) ? 1 : 0;
		$rateTxt = str_replace('*', '', $rateTxt);
		if ($rateTxt === '' || !is_numeric(price2num($rateTxt))) {
			return null;
		}
		$vatRate = (float) price2num($rateTxt);

		$sql = "SELECT vt.recuperableonly, vt.localtax1, vt.localtax1_type, vt.localtax2, vt.localtax2_type";
		$sql .= self::sqlVatCodeFromWhere("'".$db->escape($vatCode)."'", (string) $vatRate);
		if ($vatCode === '') {
			$sql .= " AND vt.recuperableonly = ".((int) $npr);
		}
		$resql = $db->query($sql);
		if (!$resql) {
			$this->error = $db->lasterror();
			dol_syslog(__METHOD__.' '.$this->error, LOG_ERR);
			return null;
		}
		$obj = $db->fetch_object($resql);
		$db->free($resql);
		if (!$obj) {
			return null;
		}

		return array(
			'rate' => $vatRate,
			'code' => $vatCode,
			'npr' => (int) $obj->recuperableonly,
			'localtaxes' => array(
				'0' => (string) $obj->localtax1_type,
				'1' => (float) $obj->localtax1,
				'2' => (string) $obj->localtax2_type,
				'3' => (float) $obj->localtax2,
			),
			'label' => vatrate((string) $vatRate, true, (int) $obj->recuperableonly).($vatCode !== '' ? ' ('.$vatCode.')' : ''),
		);
	}

	/**
	 * Syncs the VAT of the variants of a parent product that differ from it
	 * (see syncVariantVatFromParent()).
	 *
	 * @param	Product	$parent		Parent product (fetched)
	 * @param	User	$user		User doing the update
	 * @param	int		$nbSynced	Incremented with the number of variants synced
	 * @return	int					Number of errors
	 */
	public function syncVariantsOfParent(Product $parent, User $user, int &$nbSynced): int
	{
		global $db;

		$sql = 'SELECT pac.fk_product_child';
		$sql .= ' FROM '.$db->prefix().'product_attribute_combination as pac';
		$sql .= ' INNER JOIN '.$db->prefix().'product as p ON p.rowid = pac.fk_product_parent';
		$sql .= ' INNER JOIN '.$db->prefix().'product as c ON c.rowid = pac.fk_product_child';
		$sql .= self::sqlVatMismatchWhere();
		$sql .= ' AND pac.fk_product_parent = '.((int) $parent->id);
		$resql = $db->query($sql);
		if (!$resql) {
			$this->error = $db->lasterror();
			dol_syslog(__METHOD__.' '.$this->error, LOG_ERR);
			return 1;
		}
		$childIds = array();
		while ($obj = $db->fetch_object($resql)) {
			$childIds[] = (int) $obj->fk_product_child;
		}
		$db->free($resql);

		$nbErrors = 0;
		foreach ($childIds as $childId) {
			$child = new Product($db);
			if ($child->fetch($childId) <= 0 || $this->syncVariantVatFromParent($parent, $child, $user) < 0) {
				dol_syslog(__METHOD__.' VAT sync failed for variant id='.$childId.' (parent id='.$parent->id.'): '.$this->error, LOG_ERR);
				$nbErrors++;
			} else {
				$nbSynced++;
			}
		}
		return $nbErrors;
	}

	/**
	 * Returns an SQL EXISTS condition that is true when a VAT code can be selected on sales
	 * document lines: an active VAT dictionary entry for the company country, with this code
	 * and this rate, for sales (same criteria as Form::load_cache_vatrates() / load_tva()).
	 *
	 * @param	string	$codeExpr	SQL expression of the VAT code (column or escaped literal)
	 * @param	string	$rateExpr	SQL expression of the VAT rate (column or numeric literal)
	 * @return	string
	 */
	public static function sqlVatCodeExists(string $codeExpr, string $rateExpr): string
	{
		return "EXISTS (SELECT 1".self::sqlVatCodeFromWhere($codeExpr, $rateExpr).")";
	}

	/**
	 * FROM and WHERE parts shared by sqlVatCodeExists() and isValidVatCode().
	 *
	 * @param	string	$codeExpr	SQL expression of the VAT code
	 * @param	string	$rateExpr	SQL expression of the VAT rate
	 * @return	string
	 */
	private static function sqlVatCodeFromWhere(string $codeExpr, string $rateExpr): string
	{
		global $db, $mysoc;

		return " FROM ".$db->prefix()."c_tva as vt"
			." INNER JOIN ".$db->prefix()."c_country as vc ON vc.rowid = vt.fk_pays"
			." WHERE vc.code = '".$db->escape((string) $mysoc->country_code)."'"
			." AND vt.active > 0"
			." AND vt.entity IN (".getEntity('c_tva').")"
			." AND (vt.type_vat <= 0 OR vt.type_vat = 1)"
			." AND vt.code = ".$codeExpr
			." AND ABS(vt.taux - ".$rateExpr.") < 0.0001";
	}

	/**
	 * Checks that a VAT code can be selected on sales document lines (see sqlVatCodeExists()).
	 *
	 * @param	string	$vatCode	VAT code
	 * @param	float	$vatRate	VAT rate
	 * @return	bool				True if the code exists for this rate, false if not (or on SQL error)
	 */
	public function isValidVatCode(string $vatCode, float $vatRate): bool
	{
		global $db;

		$resql = $db->query("SELECT COUNT(vt.rowid) as nb".self::sqlVatCodeFromWhere("'".$db->escape($vatCode)."'", (string) ((float) $vatRate)));
		if (!$resql) {
			$this->error = $db->lasterror();
			dol_syslog(__METHOD__.' '.$this->error, LOG_ERR);
			return false;
		}
		$obj = $db->fetch_object($resql);
		return ($obj && (int) $obj->nb > 0);
	}

	/**
	 * Returns the SQL listing parent products (with variants) whose VAT code cannot be selected
	 * on sales document lines. Variants of these parents are not synced.
	 *
	 * @return	string
	 */
	public static function sqlParentsWithInvalidVatCode(): string
	{
		global $db;

		$sql = "SELECT p.rowid, p.ref, p.label, p.tva_tx, p.default_vat_code, COUNT(pac.rowid) as nb_variants";
		$sql .= " FROM ".$db->prefix()."product_attribute_combination as pac";
		$sql .= " INNER JOIN ".$db->prefix()."product as p ON p.rowid = pac.fk_product_parent";
		$sql .= " WHERE pac.entity IN (".getEntity('product').")";
		$sql .= " AND COALESCE(p.default_vat_code, '') <> ''";
		$sql .= " AND NOT ".self::sqlVatCodeExists('p.default_vat_code', 'p.tva_tx');
		$sql .= " GROUP BY p.rowid, p.ref, p.label, p.tva_tx, p.default_vat_code";
		$sql .= " ORDER BY p.ref";
		return $sql;
	}

	/**
	 * Returns the SQL WHERE clause selecting variant combinations whose child product VAT
	 * settings differ from the parent product, excluding parents with an invalid VAT code. Expects aliases pac (combination),
	 * p (parent product) and c (child product).
	 *
	 * @return	string
	 */
	public static function sqlVatMismatchWhere(): string
	{
		return " WHERE pac.entity IN (".getEntity('product').")"
			." AND (COALESCE(p.default_vat_code, '') <> COALESCE(c.default_vat_code, '')"
			." OR COALESCE(p.tva_tx, 0) <> COALESCE(c.tva_tx, 0)"
			." OR COALESCE(p.recuperableonly, 0) <> COALESCE(c.recuperableonly, 0)"
			." OR COALESCE(p.localtax1_tx, 0) <> COALESCE(c.localtax1_tx, 0)"
			." OR COALESCE(p.localtax2_tx, 0) <> COALESCE(c.localtax2_tx, 0))"
			// Never propagate a parent VAT code that cannot be selected on document lines
			." AND (COALESCE(p.default_vat_code, '') = '' OR ".self::sqlVatCodeExists('p.default_vat_code', 'p.tva_tx').")";
	}
}

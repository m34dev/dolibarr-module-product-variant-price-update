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
 * \file    productvariantpriceupdate/core/triggers/interface_99_modProductVariantPriceUpdate_ProductVariantPriceUpdateTriggers.class.php
 * \ingroup productvariantpriceupdate
 * \brief   Restores the parent VAT code on product variants (Dolibarr < 22.0 core bug).
 *
 * Dolibarr core < 22.0 ProductCombination::updateProperties() clears the variant VAT code
 * (single price mode). It runs on variant creation, combination edit, parent product save
 * and variant price updates, and always ends with Product::updatePrice() on the variant,
 * which fires PRODUCT_PRICE_MODIFY with the variant as $object.
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';


/**
 * Class of triggers for ProductVariantPriceUpdate module
 */
class InterfaceProductVariantPriceUpdateTriggers extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		parent::__construct($db);
		$this->family = "products";
		$this->description = "ProductVariantPriceUpdate triggers: restore the parent VAT code on product variants (Dolibarr < 22.0).";
		$this->version = self::VERSIONS['prod'];
		$this->picto = 'productvariantpriceupdate@productvariantpriceupdate';
	}

	/**
	 * Function called when a Dolibarr business event is done.
	 *
	 * @param string 		$action 	Event action code
	 * @param CommonObject 	$object 	Object
	 * @param User 			$user 		Object user
	 * @param Translate 	$langs 		Object langs
	 * @param Conf 			$conf 		Object conf
	 * @return int              		Return integer <0 if KO, 0 if no triggered ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if ($action !== 'PRODUCT_PRICE_MODIFY') {
			return 0;
		}
		if (!isModEnabled('productvariantpriceupdate') || !isModEnabled('variants')) {
			return 0;
		}
		// Can be disabled from module setup
		if (!getDolGlobalInt('PRODUCTVARIANTPRICEUPDATE_AUTO_VAT_CODE')) {
			return 0;
		}
		// Fixed in core from Dolibarr 22.0
		if (version_compare(DOL_VERSION, '22.0.0', '>=')) {
			return 0;
		}
		// The bug leaves the variant without VAT code: nothing to do if it has one
		if (empty($object->id) || !empty($object->default_vat_code)) {
			return 0;
		}

		// Is the product a variant, and does its parent have a VAT code?
		$sql = "SELECT p.default_vat_code, p.tva_tx";
		$sql .= " FROM ".$this->db->prefix()."product_attribute_combination as pac";
		$sql .= " INNER JOIN ".$this->db->prefix()."product as p ON p.rowid = pac.fk_product_parent";
		$sql .= " WHERE pac.fk_product_child = ".((int) $object->id);
		$resql = $this->db->query($sql);
		if (!$resql) {
			// Never block the price update of core because of this workaround
			dol_syslog(__METHOD__.' '.$this->db->lasterror(), LOG_ERR);
			return 0;
		}
		$parent = $this->db->fetch_object($resql);
		$this->db->free($resql);
		if (!$parent || empty($parent->default_vat_code)) {
			return 0;
		}

		dol_include_once('/productvariantpriceupdate/class/productvariantpriceupdate.class.php');
		$pvpu = new ProductVariantPriceUpdate($this->db);
		// Do not copy a parent VAT code that cannot be selected on document lines (deleted, disabled, other rate...)
		if (!$pvpu->isValidVatCode((string) $parent->default_vat_code, (float) $parent->tva_tx)) {
			dol_syslog("Trigger '".$this->name."': parent VAT code ".$parent->default_vat_code." of variant id=".$object->id." does not exist in active VAT rates, not copied", LOG_WARNING);
			return 0;
		}
		$result = $pvpu->reapplyVariantVatCode((int) $object->id, (string) $parent->default_vat_code, (float) $parent->tva_tx);
		if ($result > 0) {
			dol_syslog("Trigger '".$this->name."' for action '".$action."': restored VAT code ".$parent->default_vat_code." on variant id=".$object->id);
			$object->default_vat_code = $parent->default_vat_code;
			return 1;
		}

		return 0;
	}
}

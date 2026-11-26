<?php
/* <one line to give the program's name and a brief idea of what it does.>
 * Copyright (C) 2013 ATM Consulting <support@atm-consulting.fr>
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
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *	\file		lib/searcheverywhere.lib.php
 *	\ingroup	searcheverywhere
 *	\brief		This file is an example module library
 *				Put some comments here
 */

function searcheverywhereAdminPrepareHead()
{
    global $langs, $conf, $object;

    $langs->load("searcheverywhere@searcheverywhere");

    $h = 0;
    $head = array();

    $head[$h][0] = dol_buildpath("/searcheverywhere/admin/searcheverywhere_setup.php", 1);
    $head[$h][1] = $langs->trans("Settings");
    $head[$h][2] = 'settings';
    $h++;
    $head[$h][0] = dol_buildpath("/searcheverywhere/admin/about.php", 1);
    $head[$h][1] = $langs->trans("About");
    $head[$h][2] = 'about';
    $h++;

    // Show more tabs from modules
    // Entries must be declared in modules descriptor with line
    //$this->tabs = array(
    //	'entity:+tabname:Title:@searcheverywhere:/searcheverywhere/mypage.php?id=__ID__'
    //); // to add new tab
    //$this->tabs = array(
    //	'entity:-tabname:Title:@searcheverywhere:/searcheverywhere/mypage.php?id=__ID__'
    //); // to remove a tab
    complete_head_from_modules($conf, $langs, $object, $head, $h, 'searcheverywhere');

    return $head;
}

function searcheverywhere_prepare_head($str)
{
	global $langs, $conf;
	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath('/searcheverywhere/search.php?keyword='.urlencode($str), 1);
	$head[$h][1] = $langs->trans('Searcheverywhere');
	$head[$h][2] = 'search';
	$h++;

	return $head;
}

/**
 * Firmenliste aus der Einstellung SEARCHEVERYWHERE_EXCLUDE_ENTITIES lesen ("6" oder "6,7").
 * Nur positive ganze Zahlen zählen; alles andere wird ignoriert, doppelte Werte fallen weg.
 *
 * @param	string	$value	Wert der Einstellung
 * @return	int[]			aufsteigend sortiert
 */
function searcheverywhereParseEntityList($value)
{
	$entities = array();
	foreach (preg_split('/[\s,;]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) as $token) {
		if (ctype_digit($token) && (int) $token > 0) {
			$entities[(int) $token] = (int) $token;
		}
	}
	ksort($entities);

	return array_values($entities);
}

/**
 * Firmenfilter der globalen Suche als SQL-Bedingung (mit führendem AND) oder ''.
 *
 * "Nur aktuelle Firma" geht vor. Sonst werden die ausgeschlossenen Firmen herausgefiltert; die eigene Firma
 * wird nie ausgeschlossen, damit eine falsch eingetragene eigene Nummer die Suche nicht leer macht.
 *
 * @param	string	$column				Spalte mit der Firma, z. B. "llx_facture.entity"
 * @param	int		$currentEntity		Firma der Sitzung
 * @param	bool	$onlyInEntity		SEARCHEVERYWHERE_SEARCH_ONLY_IN_ENTITY
 * @param	string	$excludeSetting		SEARCHEVERYWHERE_EXCLUDE_ENTITIES
 * @return	string
 */
function searcheverywhereEntityFilterSql($column, $currentEntity, $onlyInEntity, $excludeSetting)
{
	if ($onlyInEntity) {
		return ' AND '.$column.' = '.((int) $currentEntity).' ';
	}
	$exclude = array_diff(searcheverywhereParseEntityList($excludeSetting), array((int) $currentEntity));
	if (empty($exclude)) {
		return '';
	}

	return ' AND '.$column.' NOT IN ('.implode(',', $exclude).') ';
}

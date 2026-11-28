<?php

/**
 * @file plugins/generic/advancedLicensesManager/index.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year / per-issue license & copyright holder tool.
 *
 * @ingroup plugins_generic_advancedLicensesManager
 *
 * @brief Wrapper for the Advanced Licenses Manager plugin.
 */

// This package is for OJS 3.3. OJS 3.4 and 3.5 have already loaded their
// namespaced application class when a plugin's index.php is read; OJS 3.3 has no
// such class. So on 3.4+ (wrong package, or the folder left behind after an OJS
// upgrade) this file returns a placeholder that adds no hooks.
// The second argument must stay false: with autoloading, another plugin's class
// loader on a 3.3 site can load a core file twice, which is a fatal error. Do not
// test the plain name 'PKPApplication': 3.4 and 3.5 also define it, as an alias.
if (class_exists('PKP\core\PKPApplication', false)) {
	// Listed rather than hidden: OJS 3.4/3.5 give a listed plugin the Upgrade and
	// Delete actions, so a site administrator can replace it with the 3.4-3.5
	// package. ("Upload A New Plugin" refuses while the old version is recorded
	// and its folder exists.)
	// tara-yoksay: P06 (runs only on OJS 3.4/3.5, where this placeholder class is global)
	if (!class_exists('AdvancedLicensesManagerPlugin', false)) {
		class AdvancedLicensesManagerPlugin extends \PKP\plugins\GenericPlugin
		{
			public function register($category, $path, $mainContextId = null)
			{
				parent::register($category, $path, $mainContextId);
				return true; // listed, but adds no hooks: the site is not touched
			}

			public function addLocaleData(): void
			{
				// Nothing: OJS 3.4/3.5 would take this package's OJS 3.3 locale
				// folder names (en_US, tr_TR) for site languages.
			}

			public function getDisplayName()
			{
				return 'Advanced Licenses Manager (wrong package)';
			}

			public function getDescription()
			{
				return 'This package is for OJS 3.3 and does nothing on this site. '
					. 'Replace it with Upgrade and the OJS 3.4-3.5 package (advancedLicensesManager-ojs3.4-3.5-*.tar.gz), or delete it.';
			}
		}
	}
	return new AdvancedLicensesManagerPlugin();
}

require_once('AdvancedLicensesManagerPlugin.inc.php');

return new AdvancedLicensesManagerPlugin();

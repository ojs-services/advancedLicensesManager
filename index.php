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
// such class. So on 3.4+ (wrong package) this file does nothing.
// The second argument must stay false: with autoloading, another plugin's class
// loader on a 3.3 site can load a core file twice, which is a fatal error. Do not
// test the plain name 'PKPApplication': 3.4 and 3.5 also define it, as an alias.
if (class_exists('PKP\core\PKPApplication', false)) {
	return;
}

require_once('AdvancedLicensesManagerPlugin.inc.php');

return new AdvancedLicensesManagerPlugin();

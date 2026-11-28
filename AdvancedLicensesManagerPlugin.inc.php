<?php

/**
 * @file plugins/generic/advancedLicensesManager/AdvancedLicensesManagerPlugin.inc.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year license & copyright holder tool.
 *
 * @class AdvancedLicensesManagerPlugin
 * @ingroup plugins_generic_advancedLicensesManager
 *
 * @brief Çekirdeğe dokunmadan, İzinler (Tools > Permissions) sayfasına çalışma
 *        anında bir "yıl x lisans/telif sahibi" tablosu enjekte eder ve her
 *        satırdaki "Uygula" aksiyonunu kendi handler'ı ile karşılar.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class AdvancedLicensesManagerPlugin extends GenericPlugin {

	/** Every locale key of this plugin starts with this */
	const LOCALE_PREFIX = 'plugins.generic.advancedLicensesManager.';

	/** @var bool the English fallback is registered in this request already */
	private static $_englishFallbackRegistered = false;

	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	function getDisplayName() {
		return __('plugins.generic.advancedLicensesManager.displayName');
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	function getDescription() {
		return __('plugins.generic.advancedLicensesManager.description');
	}

	/**
	 * @copydoc Plugin::register()
	 */
	function register($category, $path, $mainContextId = null) {
		// parent::register() ayrıca LazyLoadPlugin üzerinden locale .po dosyalarını yükler.
		$success = parent::register($category, $path, $mainContextId);
		// "Etkin mi" denetiminden önce: eklenti listesi kapalı eklentinin adını ve
		// açıklamasını da gösterir.
		$this->_registerEnglishFallback();
		if ($success && $this->getEnabled($mainContextId)) {
			// 1) İzinler sayfasına yıl tablosunu enjekte et.
			HookRegistry::register('TemplateManager::fetch', array($this, 'injectPermissionsTab'));
			// 2) "Uygula" POST isteğini karşılayacak handler'ı kaydet.
			HookRegistry::register('LoadHandler', array($this, 'setupApplyHandler'));
		}
		return $success;
	}

	/**
	 * English fallback for this plugin's own texts: in a language the plugin
	 * has no file for (or a key missing from a file it has) OJS 3.3 would
	 * show "##key##". OJS calls this hook only for a key it did not find;
	 * the hook answers only keys with this plugin's prefix, from the English
	 * file read directly. The file is not registered for the language, so
	 * OJS's and other plugins' texts are never touched.
	 */
	private function _registerEnglishFallback() {
		if (self::$_englishFallbackRegistered) return; // the plugin may be set up more than once in a request
		self::$_englishFallbackRegistered = true;
		$this->_refreshLocaleCache();
		$englishPath = $this->getPluginPath() . '/locale/en_US/locale.po';
		HookRegistry::register('PKPLocale::translate', function ($hookName, $args) use ($englishPath) {
			$key = (string) $args[0];
			$locale = (string) $args[2];
			$value =& $args[4];
			if ($locale === 'en_US' || strpos($key, self::LOCALE_PREFIX) !== 0) return false;
			static $english = null;
			if ($english === null) {
				import('lib.pkp.classes.i18n.LocaleFile');
				$english = new LocaleFile('en_US', $englishPath);
			}
			$text = $english->isValid() ? $english->translate($key, (array) $args[1]) : null;
			if ($text === null) return false; // not in English either: stays ##key##
			$value = $text;
			return true;
		});
	}

	/**
	 * OJS 3.3 keeps a compiled copy of each locale file (cache/fc-locale-
	 * <md5 of its path>.php) and rebuilds it only when the file is newer
	 * than the copy. Files from a package carry the time the package was
	 * built: a copy written after that (data cache cleared in between)
	 * would keep the previous version's texts after an upgrade, new texts
	 * would show as ##key## and the English fallback (same copy) could not
	 * help. A signature of this plugin's locale files (size and time) is
	 * kept; when it changes, only their compiled copies are removed.
	 */
	private function _refreshLocaleCache() {
		$dir = $this->getPluginPath() . '/locale';
		$files = array();
		foreach ((array) @scandir($dir) as $locale) {
			// The same path string OJS uses (Plugin::getLocaleFilename()), so the same cache name.
			if ($locale !== '.' && $locale !== '..' && is_file("$dir/$locale/locale.po")) $files[] = "$dir/$locale/locale.po";
		}
		$signature = '';
		foreach ($files as $file) $signature .= $file . ':' . filesize($file) . ':' . filemtime($file) . ';';
		$signature = md5($signature);
		import('lib.pkp.classes.cache.CacheManager');
		$cacheDir = CacheManager::getFileCachePath();
		$marker = $cacheDir . DIRECTORY_SEPARATOR . 'advancedLicensesManager' . DIRECTORY_SEPARATOR . 'locale-files.txt';
		if (@file_get_contents($marker) === $signature) return;
		foreach ($files as $file) @unlink($cacheDir . DIRECTORY_SEPARATOR . 'fc-locale-' . md5($file) . '.php');
		if (!is_dir(dirname($marker))) @mkdir(dirname($marker), 0775, true);
		@file_put_contents($marker, $signature);
	}

	/**
	 * management/tools/permissions.tpl render edilirken araya girer ve orijinal
	 * çıktının sonuna yıl/lisans tablomuzu ekler.
	 *
	 * permissions.tpl içinde yerleşik bir {call_hook} olmadığı için, orijinali
	 * yeniden fetch edip (recursion-guard ile) kendi şablonumuzu sona ekliyoruz.
	 *
	 * @param $hookName string
	 * @param $args array [$templateMgr, $template, $cacheId, $compileId, &$result]
	 * @return boolean
	 */
	function injectPermissionsTab($hookName, $args) {
		$templateMgr = $args[0];
		$template = $args[1];

		if ($template != 'management/tools/permissions.tpl') {
			return false;
		}

		// Orijinali render ederken bu hook tekrar tetiklenir; sonsuz döngüyü engelle.
		static $reentry = false;
		if ($reentry) {
			return false;
		}
		$reentry = true;
		$original = $templateMgr->fetch($template);
		$reentry = false;

		$request = $this->getRequest();
		$context = $request->getContext();
		if (!$context) {
			$args[4] = $original;
			return true;
		}

		// Lisans ve telif etiketleri için gereken locale bileşenlerini yükle.
		AppLocale::requireComponents(
			LOCALE_COMPONENT_PKP_SUBMISSION, // submission.license.cc.*, submission.copyrightHolder.other
			LOCALE_COMPONENT_PKP_USER,       // user.role.author
			LOCALE_COMPONENT_PKP_MANAGER,    // manager.distribution.license.other ("Other license URL")
			LOCALE_COMPONENT_APP_COMMON      // context.context
		);
		// Aynı bileşenler İngilizce de: dilin çekirdek çevirisinde eksik metin için (_coreText).
		AppLocale::requireComponents(
			LOCALE_COMPONENT_PKP_SUBMISSION,
			LOCALE_COMPONENT_PKP_USER,
			LOCALE_COMPONENT_PKP_MANAGER,
			LOCALE_COMPONENT_APP_COMMON,
			'en_US'
		);

		// Yayımlanmış sayıları topla: yıl listesi + yıla göre gruplanmış sayılar.
		$issueDao = DAORegistry::getDAO('IssueDAO');
		$issuesFactory = $issueDao->getPublishedIssues($context->getId());
		$years = array();
		$issueGroups = array(); // yıl => [ ['id' => ..., 'label' => ...], ... ]
		while ($issue = $issuesFactory->next()) {
			$year = (int) $issue->getYear();
			if (!$year) {
				continue;
			}
			$years[$year] = $year;
			$issueGroups[$year][] = array(
				'id' => (int) $issue->getId(),
				'label' => $issue->getIssueIdentification(),
			);
		}
		krsort($years);
		krsort($issueGroups);

		// Lisans seçenekleri: dağıtım ayarlarındaki ile aynı CC listesi.
		$licenseOptions = array();
		foreach (Application::getCCLicenseOptions() as $url => $localeKey) {
			$licenseOptions[$url] = $this->_coreText($localeKey);
		}

		$templateMgr->assign(array(
			'almYears' => array_values($years),
			'almIssueGroups' => $issueGroups,
			'almLicenseOptions' => $licenseOptions,
			// Tablonun kullandığı çekirdek etiketleri (seçenek adları).
			'almCoreLabels' => array(
				'licenseOther' => $this->_coreText('manager.distribution.license.other'),
				'holderAuthor' => $this->_coreText('user.role.author'),
				'holderJournal' => $this->_coreText('context.context'),
				'holderOther' => $this->_coreText('submission.copyrightHolder.other'),
			),
			// Uyarı metni, hemen üstteki çekirdek düğmenin ekranda görünen adını kullanır.
			'almResetLabel' => $this->_coreText('manager.setup.resetPermissions'),
		));

		$mine = $templateMgr->fetch($this->getTemplateResource('permissionsTab.tpl'));
		$args[4] = $original . $mine;
		return true;
	}

	/**
	 * Tablonun gösterdiği bir OJS çekirdek metni. Dilin çekirdek çevirisinde o metin
	 * yoksa (ör. OJS 3.3 it_IT'de submission.copyrightHolder.other boş) "##anahtar##"
	 * yerine çekirdeğin İngilizcesi gösterilir. OJS'in kendi metinleri değiştirilmez.
	 * @param $key string
	 * @return string
	 */
	function _coreText($key) {
		$text = __($key);
		if (strpos($text, '##') === 0) {
			$text = __($key, array(), 'en_US');
		}
		return $text;
	}

	/**
	 * index.php/<context>/advancedLicenses/apply isteğini kendi handler'ımıza yönlendir.
	 *
	 * @param $hookName string
	 * @param $args array [&$page, &$op, &$sourceFile]
	 * @return boolean
	 */
	function setupApplyHandler($hookName, $args) {
		$page = $args[0];
		if ($page === 'advancedLicenses') {
			$this->import('AdvancedLicensesManagerHandler');
			AdvancedLicensesManagerHandler::setPlugin($this);
			define('HANDLER_CLASS', 'AdvancedLicensesManagerHandler');
			return true;
		}
		return false;
	}
}

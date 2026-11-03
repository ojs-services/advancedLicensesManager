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
		if (parent::register($category, $path, $mainContextId)) {
			if ($this->getEnabled($mainContextId)) {
				// 1) İzinler sayfasına yıl tablosunu enjekte et.
				HookRegistry::register('TemplateManager::fetch', array($this, 'injectPermissionsTab'));
				// 2) "Uygula" POST isteğini karşılayacak handler'ı kaydet.
				HookRegistry::register('LoadHandler', array($this, 'setupApplyHandler'));
			}
			return true;
		}
		return false;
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
			$licenseOptions[$url] = __($localeKey);
		}

		$templateMgr->assign(array(
			'almYears' => array_values($years),
			'almIssueGroups' => $issueGroups,
			'almLicenseOptions' => $licenseOptions,
			// Uyarı metni, hemen üstteki çekirdek düğmenin ekranda görünen adını kullanır.
			'almResetLabel' => __('manager.setup.resetPermissions'),
		));

		$mine = $templateMgr->fetch($this->getTemplateResource('permissionsTab.tpl'));
		$args[4] = $original . $mine;
		return true;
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

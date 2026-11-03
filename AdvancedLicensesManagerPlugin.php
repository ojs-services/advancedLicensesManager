<?php

/**
 * @file plugins/generic/advancedLicensesManager/AdvancedLicensesManagerPlugin.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year / per-issue license & copyright holder tool.
 *
 * @class AdvancedLicensesManagerPlugin
 *
 * @brief Çekirdeğe dokunmadan, İzinler (Tools > Permissions) sayfasına çalışma
 *        anında bir "yıl/sayı x lisans/telif sahibi" tablosu enjekte eder ve her
 *        satırdaki "Uygula" aksiyonunu kendi handler'ı ile karşılar.
 */

namespace APP\plugins\generic\advancedLicensesManager;

use APP\core\Application;
use APP\facades\Repo;
use APP\issue\Collector as IssueCollector;
use PKP\core\PKPApplication;
use PKP\facades\Locale;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class AdvancedLicensesManagerPlugin extends GenericPlugin
{
	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	public function getDisplayName()
	{
		return $this->text('plugins.generic.advancedLicensesManager.displayName');
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	public function getDescription()
	{
		return $this->text('plugins.generic.advancedLicensesManager.description');
	}

	/**
	 * @copydoc Plugin::register()
	 */
	public function register($category, $path, $mainContextId = null)
	{
		if (parent::register($category, $path, $mainContextId)) {
			if ($this->getEnabled($mainContextId)) {
				// 1) İzinler sayfasına yıl/sayı tablosunu enjekte et.
				Hook::add('TemplateManager::fetch', [$this, 'injectPermissionsTab']);
				// 2) "Uygula" POST isteğini karşılayacak handler'ı kaydet.
				Hook::add('LoadHandler', [$this, 'setupApplyHandler']);
			}
			return true;
		}
		return false;
	}

	/**
	 * Eklenti metinlerinin dili: eklenti arayüz dilini içeriyorsa null (geçerli dil),
	 * içermiyorsa İngilizce. OJS 3.3 eksik eklenti dilinde İngilizceye düşer;
	 * 3.4+ düşmez ve ##anahtar## basar, bu yüzden aynı davranışı burada kuruyoruz.
	 *
	 * @return string|null
	 */
	public function getTextLocale()
	{
		return is_dir(__DIR__ . '/locale/' . Locale::getLocale()) ? null : 'en';
	}

	/**
	 * Eklenti anahtarını getTextLocale() kuralıyla çevir.
	 *
	 * @param string $key
	 * @param array $params
	 * @return string
	 */
	public function text($key, $params = [])
	{
		return __($key, $params, $this->getTextLocale());
	}

	/**
	 * management/tools/permissions.tpl render edilirken araya girer ve orijinal
	 * çıktının sonuna yıl/lisans tablomuzu ekler.
	 *
	 * permissions.tpl içinde yerleşik bir {call_hook} olmadığı için, orijinali
	 * yeniden fetch edip (recursion-guard ile) kendi şablonumuzu sona ekliyoruz.
	 *
	 * @param string $hookName
	 * @param array $args [$templateMgr, $template, $cacheId, $compileId, &$result]
	 * @return bool
	 */
	public function injectPermissionsTab($hookName, $args)
	{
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

		// Yayımlanmış sayıları topla: yıl listesi + yıla göre gruplanmış sayılar.
		// Sıralama OJS 3.3 getPublishedIssues() ile aynı (özel sıra, güncel sayı, yayın tarihi).
		$issues = Repo::issue()->getCollector()
			->filterByContextIds([$context->getId()])
			->filterByPublished(true)
			->orderBy(IssueCollector::ORDERBY_PUBLISHED_ISSUES)
			->getMany();
		$years = [];
		$issueGroups = []; // yıl => [ ['id' => ..., 'label' => ...], ... ]
		foreach ($issues as $issue) {
			$year = (int) $issue->getYear();
			if (!$year) {
				continue;
			}
			$years[$year] = $year;
			$issueGroups[$year][] = [
				'id' => (int) $issue->getId(),
				'label' => $issue->getIssueIdentification(),
			];
		}
		krsort($years);
		krsort($issueGroups);

		// Lisans seçenekleri: dağıtım ayarlarındaki ile aynı CC listesi (çekirdekten).
		$licenseOptions = [];
		foreach (Application::getCCLicenseOptions() as $url => $localeKey) {
			$licenseOptions[$url] = __($localeKey);
		}

		$dispatcher = $request->getDispatcher();
		$templateMgr->assign([
			'almYears' => array_values($years),
			'almIssueGroups' => $issueGroups,
			'almLicenseOptions' => $licenseOptions,
			'almLocale' => $this->getTextLocale(),
			'almApplyUrl' => $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'advancedLicenses', 'apply'),
			'almApplyBulkUrl' => $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'advancedLicenses', 'applyBulk'),
			'almApplyLabel' => $this->text('plugins.generic.advancedLicensesManager.apply'),
			'almApplyAllLabel' => $this->text('plugins.generic.advancedLicensesManager.applyAll'),
			// Uyarı metni, hemen üstteki çekirdek düğmenin ekranda görünen adını kullanır.
			'almResetLabel' => __('manager.setup.resetPermissions'),
		]);

		$mine = $templateMgr->fetch($this->getTemplateResource('permissionsTab.tpl'));
		$args[4] = $original . $mine;
		return true;
	}

	/**
	 * index.php/<context>/advancedLicenses/apply isteğini kendi handler'ımıza yönlendir.
	 *
	 * @param string $hookName
	 * @param array $args [&$page, &$op, &$sourceFile, &$handler]
	 * @return bool
	 */
	public function setupApplyHandler($hookName, $args)
	{
		$page = $args[0];
		if ($page === 'advancedLicenses') {
			$args[3] = new AdvancedLicensesManagerHandler($this);
			return true;
		}
		return false;
	}
}

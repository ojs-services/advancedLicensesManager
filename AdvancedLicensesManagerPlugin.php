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
	/** Every locale key of this plugin starts with this */
	const LOCALE_PREFIX = 'plugins.generic.advancedLicensesManager.';

	/** @var bool the English fallback is registered in this request already */
	private static $_englishFallbackRegistered = false;

	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	public function getDisplayName()
	{
		return __('plugins.generic.advancedLicensesManager.displayName');
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	public function getDescription()
	{
		return __('plugins.generic.advancedLicensesManager.description');
	}

	/**
	 * @copydoc Plugin::register()
	 */
	public function register($category, $path, $mainContextId = null)
	{
		$success = parent::register($category, $path, $mainContextId);
		// "Etkin mi" denetiminden önce: eklenti listesi kapalı eklentinin adını ve
		// açıklamasını da gösterir.
		$this->_registerEnglishFallback();
		if ($success && $this->getEnabled($mainContextId)) {
			// 1) İzinler sayfasına yıl/sayı tablosunu enjekte et.
			Hook::add('TemplateManager::fetch', [$this, 'injectPermissionsTab']);
			// 2) "Uygula" POST isteğini karşılayacak handler'ı kaydet.
			Hook::add('LoadHandler', [$this, 'setupApplyHandler']);
		}
		return $success;
	}

	/**
	 * English fallback for this plugin's own texts: OJS 3.4/3.5 show ##key##
	 * in a language the plugin has no file for, and for a key missing from a
	 * file it has. OJS calls this hook only for a key it did not find; only
	 * keys with this plugin's prefix are answered, so OJS's and other plugins'
	 * texts are never touched. (Locale::registerLoader() is broken in OJS
	 * 3.4/3.5 and is not used.)
	 */
	private function _registerEnglishFallback(): void
	{
		if (self::$_englishFallbackRegistered) {
			return; // the plugin may be set up more than once in a request
		}
		self::$_englishFallbackRegistered = true;
		Hook::add('Locale::translate', function (string $hookName, array $args): bool {
			$value = &$args[0];
			$key = (string) $args[1];
			$locale = (string) $args[4];
			if ($locale === 'en' || strpos($key, self::LOCALE_PREFIX) !== 0) {
				return Hook::CONTINUE;
			}
			$english = $args[3] === null
				? Locale::get($key, (array) $args[2], 'en')
				: Locale::choice($key, (int) $args[3], (array) $args[2], 'en');
			if (strpos($english, '##') === 0) {
				return Hook::CONTINUE; // not in English either: stays ##key##
			}
			$value = $english;
			return Hook::ABORT;
		});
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
			$licenseOptions[$url] = $this->_coreText($localeKey);
		}

		$dispatcher = $request->getDispatcher();
		$templateMgr->assign([
			'almYears' => array_values($years),
			'almIssueGroups' => $issueGroups,
			'almLicenseOptions' => $licenseOptions,
			// Tablonun kullandığı çekirdek etiketleri (seçenek adları).
			'almCoreLabels' => [
				'licenseOther' => $this->_coreText('manager.distribution.license.other'),
				'holderAuthor' => $this->_coreText('user.role.author'),
				'holderJournal' => $this->_coreText('context.context'),
				'holderOther' => $this->_coreText('submission.copyrightHolder.other'),
			],
			'almApplyUrl' => $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'advancedLicenses', 'apply'),
			'almApplyBulkUrl' => $dispatcher->url($request, PKPApplication::ROUTE_PAGE, null, 'advancedLicenses', 'applyBulk'),
			// Uyarı metni, hemen üstteki çekirdek düğmenin ekranda görünen adını kullanır.
			'almResetLabel' => $this->_coreText('manager.setup.resetPermissions'),
		]);

		$mine = $templateMgr->fetch($this->getTemplateResource('permissionsTab.tpl'));
		$args[4] = $original . $mine;
		return true;
	}

	/**
	 * Tablonun gösterdiği bir OJS çekirdek metni. Dilin çekirdek çevirisinde o metin
	 * yoksa "##anahtar##" yerine çekirdeğin İngilizcesi gösterilir. OJS'in kendi
	 * metinleri değiştirilmez.
	 */
	protected function _coreText(string $key): string
	{
		$text = __($key);
		return strpos($text, '##') === 0 ? __($key, [], 'en') : $text;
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
			$args[3] = new AdvancedLicensesManagerHandler();
			return true;
		}
		return false;
	}
}

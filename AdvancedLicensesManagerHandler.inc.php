<?php

/**
 * @file plugins/generic/advancedLicensesManager/AdvancedLicensesManagerHandler.inc.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year license & copyright holder tool.
 *
 * @class AdvancedLicensesManagerHandler
 * @ingroup plugins_generic_advancedLicensesManager
 *
 * @brief Belirli bir yıla ait yayımlanmış tüm yayınların lisans (licenseUrl) ve
 *        telif hakkı sahibi (copyrightHolder) bilgisini topluca uygular.
 *        OJS çekirdeğindeki PKPSubmissionDAO::resetPermissions() mantığının
 *        yıl-filtreli ve satır-seçimli halidir.
 */

import('classes.handler.Handler');

class AdvancedLicensesManagerHandler extends Handler {

	/** @var AdvancedLicensesManagerPlugin */
	static $plugin;

	/**
	 * Eklenti nesnesini handler'a tanıt.
	 * @param $plugin AdvancedLicensesManagerPlugin
	 */
	static function setPlugin($plugin) {
		self::$plugin = $plugin;
	}

	/**
	 * Constructor
	 */
	function __construct() {
		parent::__construct();
		$this->addRoleAssignment(
			array(ROLE_ID_MANAGER),
			array('apply', 'applyBulk')
		);
	}

	/**
	 * @copydoc PKPHandler::authorize()
	 */
	function authorize($request, &$args, $roleAssignments) {
		import('lib.pkp.classes.security.authorization.ContextAccessPolicy');
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	/**
	 * Bir yıla ait tüm yayınların lisans + telif bilgisini güncelle.
	 * @param $args array
	 * @param $request PKPRequest
	 */
	function apply($args, $request) {
		if (!$request->checkCSRF()) {
			return $this->_jsonExit(false);
		}

		$context = $request->getContext();
		if (!$context) {
			return $this->_jsonExit(false);
		}

		$year = (int) $request->getUserVar('year');
		$licenseUrl = trim((string) $request->getUserVar('licenseUrl'));
		$holderType = (string) $request->getUserVar('copyrightHolderType'); // '', author, context, other
		$holderOther = trim((string) $request->getUserVar('copyrightHolderOther'));

		if (!$year) {
			return $this->_jsonExit(false);
		}

		$changeHolder = in_array($holderType, array('author', 'context', 'other'), true);

		// Hiçbir alan seçilmediyse dokunma.
		if ($licenseUrl === '' && !$changeHolder) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		// Güvenlik: lisans yalnızca OJS'in tanımlı CC listesinden olabilir.
		// Aksi halde kötü niyetli bir istek licenseUrl'e javascript:/keyfi bir URL
		// yazıp makale sayfasındaki <a href> üzerinden stored-XSS oluşturabilir.
		if ($licenseUrl !== '' && !array_key_exists($licenseUrl, Application::getCCLicenseOptions())) {
			return $this->_jsonExit(false);
		}

		// Yayımlanmış sayıları yıla göre grupla ve hedef yıla uygula.
		$issuesByYear = $this->_publishedIssuesByYear($context);
		$issueIds = isset($issuesByYear[$year]) ? $issuesByYear[$year] : array();
		$count = empty($issueIds)
			? 0
			: $this->_applyToYear($context, $year, $issueIds, $licenseUrl, $holderType, $holderOther, $request);

		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.applied', array('count' => $count, 'year' => $year))
		);

		return $this->_jsonExit(true);
	}

	/**
	 * Birden çok yılı tek seferde uygula ("Tümünü Uygula").
	 * Veri rows[YIL][licenseUrl|copyrightHolderType|copyrightHolderOther] olarak gelir.
	 * Değiştirilmemiş (boş) satırlara dokunulmaz.
	 * @param $args array
	 * @param $request PKPRequest
	 */
	function applyBulk($args, $request) {
		if (!$request->checkCSRF()) {
			return $this->_jsonExit(false);
		}

		$context = $request->getContext();
		if (!$context) {
			return $this->_jsonExit(false);
		}

		$rows = $request->getUserVar('rows');
		if (!is_array($rows) || empty($rows)) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		$issuesByYear = $this->_publishedIssuesByYear($context);
		$ccOptions = Application::getCCLicenseOptions();
		$totalCount = 0;
		$appliedYears = array();

		foreach ($rows as $yearKey => $row) {
			$year = (int) $yearKey;
			if (!$year || !is_array($row)) {
				continue;
			}
			$licenseUrl = isset($row['licenseUrl']) ? trim((string) $row['licenseUrl']) : '';
			$holderType = isset($row['copyrightHolderType']) ? (string) $row['copyrightHolderType'] : '';
			$holderOther = isset($row['copyrightHolderOther']) ? trim((string) $row['copyrightHolderOther']) : '';

			// Değiştirilmemiş satır → atla.
			if ($licenseUrl === '' && !in_array($holderType, array('author', 'context', 'other'), true)) {
				continue;
			}
			// Güvenlik: lisans whitelist dışındaysa bu satırı atla.
			if ($licenseUrl !== '' && !array_key_exists($licenseUrl, $ccOptions)) {
				continue;
			}
			if (empty($issuesByYear[$year])) {
				continue;
			}

			$totalCount += $this->_applyToYear($context, $year, $issuesByYear[$year], $licenseUrl, $holderType, $holderOther, $request);
			$appliedYears[] = $year;
		}

		if (empty($appliedYears)) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		sort($appliedYears);
		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.appliedBulk', array(
				'count' => $totalCount,
				'years' => implode(', ', $appliedYears),
			))
		);
		return $this->_jsonExit(true);
	}

	/**
	 * Yayımlanmış sayıları yıla göre grupla: [yıl => [issueId, ...]].
	 * @param $context Context
	 * @return array
	 */
	function _publishedIssuesByYear($context) {
		$issueDao = DAORegistry::getDAO('IssueDAO');
		$issuesFactory = $issueDao->getPublishedIssues($context->getId());
		$map = array();
		while ($issue = $issuesFactory->next()) {
			$year = (int) $issue->getYear();
			if (!$year) {
				continue;
			}
			$map[$year][] = (int) $issue->getId();
		}
		return $map;
	}

	/**
	 * Tek bir yıla ait yayınların lisans/telif bilgisini uygular; güncellenen
	 * yayın sayısını döndürür. Hem tekil (apply) hem toplu (applyBulk) kullanır.
	 * @return int güncellenen yayın sayısı
	 */
	function _applyToYear($context, $year, $issueIds, $licenseUrl, $holderType, $holderOther, $request) {
		$publicationService = Services::get('publication');
		$processed = array(); // aynı publication'ı iki kez güncellememek için
		$count = 0;

		// Yalnızca hedef yıldaki sayılara ait gönderileri yükle (tüm dergiyi tarama).
		$submissionsIterator = Services::get('submission')->getMany(array(
			'contextId' => $context->getId(),
			'issueIds' => $issueIds,
		));
		foreach ($submissionsIterator as $submission) {
			$authorString = null; // gerekirse gönderi başına bir kez hesapla
			foreach ((array) $submission->getData('publications') as $publication) {
				$publicationId = (int) $publication->getId();
				if (isset($processed[$publicationId])) {
					continue;
				}
				if (!in_array((int) $publication->getData('issueId'), $issueIds, true)) {
					continue;
				}

				$params = array();
				if ($licenseUrl !== '') {
					$params['licenseUrl'] = $licenseUrl;
				}
				if ($holderType === 'author') {
					if ($authorString === null) {
						$authorString = (string) $submission->getAuthorString();
					}
					$params['copyrightHolder'] = $this->_allLocales($context, $publication, $authorString);
				} elseif ($holderType === 'context') {
					$params['copyrightHolder'] = $context->getName(null);
				} elseif ($holderType === 'other') {
					$params['copyrightHolder'] = $this->_allLocales($context, $publication, $holderOther);
				}

				if (empty($params)) {
					continue;
				}
				$params['copyrightYear'] = $year;

				$publicationService->edit($publication, $params, $request);
				$processed[$publicationId] = true;
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Bir değeri çok-dilli bir diziye dönüştürür: yayının mevcut copyrightHolder
	 * dilleri + bağlamın desteklediği diller. Böylece hiçbir dilde eski (bayat)
	 * değer kalmaz; makale hangi dilde görüntülenirse görüntülensin doğru telif
	 * sahibi görünür.
	 *
	 * @param $context Context
	 * @param $publication Publication
	 * @param $value string
	 * @return array locale => value
	 */
	function _allLocales($context, $publication, $value) {
		$locales = array_keys((array) $publication->getData('copyrightHolder'));
		$locales = array_merge($locales, (array) $context->getSupportedLocales());
		$locales = array_unique($locales);
		if (empty($locales)) {
			$locales = array($context->getPrimaryLocale());
		}
		$result = array();
		foreach ($locales as $locale) {
			$result[$locale] = $value;
		}
		return $result;
	}

	/**
	 * Kullanıcıya başarı bildirimi oluştur.
	 * @param $request PKPRequest
	 * @param $message string
	 */
	function _notify($request, $message) {
		$user = $request->getUser();
		if (!$user) {
			return;
		}
		import('classes.notification.NotificationManager');
		$notificationMgr = new NotificationManager();
		$notificationMgr->createTrivialNotification(
			$user->getId(),
			NOTIFICATION_TYPE_SUCCESS,
			array('contents' => $message)
		);
	}

	/**
	 * AjaxFormHandler'ın anladığı temiz bir JSON yanıtı yazıp isteği sonlandır.
	 *
	 * Page handler'da JSONMessage'ı return etmek çıktı üretmediği için (bkz.
	 * PKPToolsHandler::resetPermissions), string'i doğrudan echo ediyoruz.
	 *
	 * @param $status boolean
	 */
	function _jsonExit($status) {
		import('lib.pkp.classes.core.JSONMessage');
		$json = new JSONMessage($status);
		// Çıktı zaten başlamışsa header göndermeyi atla (headers-sent koruması).
		if (!headers_sent()) {
			header('Content-Type: application/json; charset=utf-8');
		}
		echo $json->getString();
		exit;
	}
}

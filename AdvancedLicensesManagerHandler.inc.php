<?php

/**
 * @file plugins/generic/advancedLicensesManager/AdvancedLicensesManagerHandler.inc.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year / per-issue license & copyright holder tool.
 *
 * @class AdvancedLicensesManagerHandler
 * @ingroup plugins_generic_advancedLicensesManager
 *
 * @brief Belirli bir yıla veya tek bir sayıya ait yayımlanmış yayınların lisans
 *        (licenseUrl) ve telif hakkı sahibi (copyrightHolder) bilgisini topluca
 *        uygular. Lisans için CC listesi, özel URL ("Other license URL") ve
 *        "Temizle" desteklenir; telif için Yazar / Dergi / Diğer / Temizle.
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
	 * Tek bir hedefi (yıl veya sayı) uygula.
	 * @param $args array
	 * @param $request PKPRequest
	 */
	function apply($args, $request) {
		if (!$this->_isAllowedRequest($request)) {
			return $this->_jsonExit(false);
		}
		$context = $request->getContext();

		$mode = (string) $request->getUserVar('mode'); // 'year' | 'issue'
		$key = (int) $request->getUserVar('key');
		if (!$key || !in_array($mode, array('year', 'issue'), true)) {
			return $this->_jsonExit(false);
		}

		$sel = $this->_readSelection(
			$request->getUserVar('licenseUrl'),
			$request->getUserVar('licenseCustom'),
			$request->getUserVar('copyrightHolderType'),
			$request->getUserVar('copyrightHolderOther'),
			$context
		);
		if (!$sel['touchLicense'] && !$sel['touchHolder']) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		$maps = $this->_publishedIssueMaps($context);
		$target = $this->_resolveTarget($mode, $key, $maps);
		if (!$target) {
			return $this->_jsonExit(false);
		}

		$count = $this->_applyToTarget($context, $target['issueIds'], $target['year'], $sel, $request);

		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.applied', array('count' => $count))
		);
		return $this->_jsonExit(true);
	}

	/**
	 * Birden çok hedefi tek seferde uygula ("Tümünü Uygula").
	 * Veri: mode + rows[KEY][licenseUrl|licenseCustom|copyrightHolderType|copyrightHolderOther].
	 * Değiştirilmemiş satırlara dokunulmaz.
	 * @param $args array
	 * @param $request PKPRequest
	 */
	function applyBulk($args, $request) {
		if (!$this->_isAllowedRequest($request)) {
			return $this->_jsonExit(false);
		}
		$context = $request->getContext();

		$mode = (string) $request->getUserVar('mode');
		$rows = $request->getUserVar('rows');
		if (!in_array($mode, array('year', 'issue'), true) || !is_array($rows) || empty($rows)) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		$maps = $this->_publishedIssueMaps($context);
		$totalCount = 0;
		$appliedRows = 0;

		foreach ($rows as $rowKey => $row) {
			$key = (int) $rowKey;
			if (!$key || !is_array($row)) {
				continue;
			}
			$sel = $this->_readSelection(
				isset($row['licenseUrl']) ? $row['licenseUrl'] : '',
				isset($row['licenseCustom']) ? $row['licenseCustom'] : '',
				isset($row['copyrightHolderType']) ? $row['copyrightHolderType'] : '',
				isset($row['copyrightHolderOther']) ? $row['copyrightHolderOther'] : '',
				$context
			);
			if (!$sel['touchLicense'] && !$sel['touchHolder']) {
				continue;
			}
			$target = $this->_resolveTarget($mode, $key, $maps);
			if (!$target) {
				continue;
			}
			$totalCount += $this->_applyToTarget($context, $target['issueIds'], $target['year'], $sel, $request);
			$appliedRows++;
		}

		if ($appliedRows === 0) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return $this->_jsonExit(true);
		}

		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.appliedBulk', array('count' => $totalCount, 'rows' => $appliedRows))
		);
		return $this->_jsonExit(true);
	}

	/**
	 * İşlemin içindeki ikinci denetim (authorize() politikalarına ek olarak):
	 * yalnız POST, geçerli CSRF belirteci ve bu dergide yönetici rolü olan kullanıcı.
	 * @param $request PKPRequest
	 * @return boolean
	 */
	function _isAllowedRequest($request) {
		if (!$request->isPost() || !$request->checkCSRF()) {
			return false;
		}
		$context = $request->getContext();
		$user = $request->getUser();
		if (!$context || !$user) {
			return false;
		}
		$roleDao = DAORegistry::getDAO('RoleDAO'); /* @var $roleDao RoleDAO */
		return (bool) $roleDao->userHasRole($context->getId(), $user->getId(), ROLE_ID_MANAGER);
	}

	/**
	 * Ham form girdilerini normalize edilmiş, doğrulanmış bir seçime çevirir.
	 *
	 * Lisans seçimi: '' (dokunma), '__clear__' (boşalt), '__custom__' (özel URL,
	 * http(s) doğrulanır), ya da bir CC URL'si (whitelist'e karşı doğrulanır).
	 * Telif seçimi: '' / author / context / other / '__clear__'.
	 *
	 * @return array touchLicense, licenseValue, touchHolder, holderMode, holderOther
	 */
	function _readSelection($licenseSel, $licenseCustom, $holderSel, $holderOther, $context) {
		$licenseSel = (string) $licenseSel;
		$holderSel = (string) $holderSel;
		$sel = array(
			'touchLicense' => false,
			'licenseValue' => '',
			'touchHolder' => false,
			'holderMode' => null,
			'holderOther' => '',
		);

		// Lisans
		if ($licenseSel === '__clear__') {
			$sel['touchLicense'] = true;
			$sel['licenseValue'] = '';
		} elseif ($licenseSel === '__custom__') {
			$url = trim((string) $licenseCustom);
			if ($url !== '' && $this->_isValidLicenseUrl($url)) {
				$sel['touchLicense'] = true;
				$sel['licenseValue'] = $url;
			}
			// Geçersiz/boş özel URL → lisansa dokunma (atla).
		} elseif ($licenseSel !== '') {
			// Yalnızca tanımlı CC seçeneklerine izin ver.
			if (array_key_exists($licenseSel, Application::getCCLicenseOptions())) {
				$sel['touchLicense'] = true;
				$sel['licenseValue'] = $licenseSel;
			}
		}

		// Telif sahibi
		if ($holderSel === '__clear__') {
			$sel['touchHolder'] = true;
			$sel['holderMode'] = 'clear';
		} elseif (in_array($holderSel, array('author', 'context', 'other'), true)) {
			$sel['touchHolder'] = true;
			$sel['holderMode'] = $holderSel;
			if ($holderSel === 'other') {
				$sel['holderOther'] = trim((string) $holderOther);
			}
		}

		return $sel;
	}

	/**
	 * Özel lisans URL'sinin güvenli ve geçerli olduğunu doğrula.
	 * Yalnızca http(s) şemasına izin verilir (javascript:/data: vb. reddedilir).
	 * OJS'in "Other license URL" alanındaki url doğrulamasıyla aynı niyettedir.
	 * @param $url string
	 * @return boolean
	 */
	function _isValidLicenseUrl($url) {
		return (bool) (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL));
	}

	/**
	 * Yayımlanmış sayıları iki haritada döndür:
	 *  - byYear: [yıl => [issueId, ...]]
	 *  - byId:   [issueId => yıl]  (sayı modunda hedef doğrulaması için)
	 * @param $context Context
	 * @return array
	 */
	function _publishedIssueMaps($context) {
		$issueDao = DAORegistry::getDAO('IssueDAO');
		$issuesFactory = $issueDao->getPublishedIssues($context->getId());
		$byYear = array();
		$byId = array();
		while ($issue = $issuesFactory->next()) {
			$year = (int) $issue->getYear();
			if (!$year) {
				continue;
			}
			$id = (int) $issue->getId();
			$byYear[$year][] = $id;
			$byId[$id] = $year;
		}
		return array('byYear' => $byYear, 'byId' => $byId);
	}

	/**
	 * Hedefi (mode + key) çözümle → [issueIds, year].
	 * Sayı modunda issueId'nin bu dergiye ait + yayımlanmış olduğu doğrulanır.
	 * @return array|null
	 */
	function _resolveTarget($mode, $key, $maps) {
		if ($mode === 'year') {
			if (empty($maps['byYear'][$key])) {
				return null;
			}
			return array('issueIds' => $maps['byYear'][$key], 'year' => $key);
		}
		if ($mode === 'issue') {
			if (!isset($maps['byId'][$key])) {
				return null;
			}
			return array('issueIds' => array($key), 'year' => $maps['byId'][$key]);
		}
		return null;
	}

	/**
	 * Verilen sayı id'lerindeki yayınlara seçimi uygular; güncellenen yayın
	 * sayısını döndürür. Hem tekil hem toplu uygulamada kullanılır.
	 * @return int
	 */
	function _applyToTarget($context, $issueIds, $year, $sel, $request) {
		if (empty($issueIds)) {
			return 0;
		}
		$publicationService = Services::get('publication');
		$processed = array();
		$count = 0;

		// "Dergi" telif değeri tüm yayınlar için aynıdır → bir kez hesapla (dil => ad).
		$contextName = ($sel['touchHolder'] && $sel['holderMode'] === 'context') ? (array) $context->getName(null) : null;

		// Telif yılı yalnızca gerçek bir değer uygulanınca ayarlanır (salt temizlemede dokunulmaz).
		$setYear = ($sel['touchLicense'] && $sel['licenseValue'] !== '')
			|| ($sel['touchHolder'] && in_array($sel['holderMode'], array('author', 'context', 'other'), true));

		$submissionsIterator = Services::get('submission')->getMany(array(
			'contextId' => $context->getId(),
			'issueIds' => $issueIds,
		));
		foreach ($submissionsIterator as $submission) {
			$authorString = null;
			foreach ((array) $submission->getData('publications') as $publication) {
				$publicationId = (int) $publication->getId();
				if (isset($processed[$publicationId])) {
					continue;
				}
				if (!in_array((int) $publication->getData('issueId'), $issueIds, true)) {
					continue;
				}

				$params = array();
				if ($sel['touchLicense']) {
					$params['licenseUrl'] = $sel['licenseValue'];
				}
				if ($sel['touchHolder']) {
					if ($sel['holderMode'] === 'author') {
						if ($authorString === null) {
							$authorString = (string) $submission->getAuthorString();
						}
						$params['copyrightHolder'] = $this->_allLocales($context, $publication, $authorString);
					} elseif ($sel['holderMode'] === 'context') {
						$params['copyrightHolder'] = $this->_allLocales($context, $publication, $contextName);
					} elseif ($sel['holderMode'] === 'other') {
						$params['copyrightHolder'] = $this->_allLocales($context, $publication, $sel['holderOther']);
					} elseif ($sel['holderMode'] === 'clear') {
						$params['copyrightHolder'] = $this->_allLocales($context, $publication, '');
					}
				}

				if (empty($params)) {
					continue;
				}
				if ($setYear) {
					$params['copyrightYear'] = $year;
				}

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
	 * değer kalmaz; "Temizle"de tüm diller boşaltılır. Dil bazlı bir dizi verilirse
	 * (dergi adı) her dil kendi değerini, değeri olmayan dil birincil dildekini alır.
	 * @param $value string|array
	 * @return array locale => value
	 */
	function _allLocales($context, $publication, $value) {
		$locales = array_keys((array) $publication->getData('copyrightHolder'));
		$locales = array_merge($locales, (array) $context->getSupportedLocales());
		// Makalenin kendi dili de: OJS'in Dublin Core üst verisi (DC.Rights) telif sahibini o dilde okur.
		if ((string) $publication->getData('locale') !== '') {
			$locales[] = (string) $publication->getData('locale');
		}
		if (is_array($value)) {
			$locales = array_merge($locales, array_keys($value));
		}
		$locales = array_unique($locales);
		if (empty($locales)) {
			$locales = array($context->getPrimaryLocale());
		}
		$fallback = $value;
		if (is_array($value)) {
			$filled = array_filter($value, function ($v) {
				return (string) $v !== '';
			});
			$primary = $context->getPrimaryLocale();
			$fallback = isset($filled[$primary]) ? $filled[$primary] : (string) current($filled);
		}
		$result = array();
		foreach ($locales as $locale) {
			$result[$locale] = (is_array($value) && isset($value[$locale]) && (string) $value[$locale] !== '')
				? $value[$locale]
				: $fallback;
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
	 * (Page handler'da JSONMessage'ı return etmek çıktı üretmiyor; doğrudan echo ediyoruz.)
	 * @param $status boolean
	 */
	function _jsonExit($status) {
		import('lib.pkp.classes.core.JSONMessage');
		$json = new JSONMessage($status);
		if (!headers_sent()) {
			header('Content-Type: application/json; charset=utf-8');
		}
		echo $json->getString();
		exit;
	}
}

<?php

/**
 * @file plugins/generic/advancedLicensesManager/AdvancedLicensesManagerHandler.php
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager - per-year / per-issue license & copyright holder tool.
 *
 * @class AdvancedLicensesManagerHandler
 *
 * @brief Belirli bir yıla veya tek bir sayıya ait yayımlanmış yayınların lisans
 *        (licenseUrl) ve telif hakkı sahibi (copyrightHolder) bilgisini topluca
 *        uygular. Lisans için CC listesi, özel URL ("Other license URL") ve
 *        "Temizle" desteklenir; telif için Yazar / Dergi / Diğer / Temizle.
 */

namespace APP\plugins\generic\advancedLicensesManager;

use APP\core\Application;
use APP\facades\Repo;
use APP\handler\Handler;
use APP\notification\Notification;
use APP\notification\NotificationManager;
use PKP\core\JSONMessage;
use PKP\core\PKPApplication;
use PKP\security\authorization\ContextAccessPolicy;
use PKP\security\Role;
use PKP\userGroup\UserGroup;

class AdvancedLicensesManagerHandler extends Handler
{
	/** @var \Traversable|null Bağlamın yazar rolündeki kullanıcı grupları (istek başına bir kez) */
	protected $authorUserGroups = null;

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();
		// İzinler sekmesiyle aynı kitle: OJS 3.4/3.5 bu sekmeyi yöneticiye ve site yöneticisine açar.
		$this->addRoleAssignment(
			[Role::ROLE_ID_MANAGER, Role::ROLE_ID_SITE_ADMIN],
			['apply', 'applyBulk']
		);
	}

	/**
	 * @copydoc PKPHandler::authorize()
	 */
	public function authorize($request, &$args, $roleAssignments)
	{
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	/**
	 * Tek bir hedefi (yıl veya sayı) uygula.
	 *
	 * @param array $args
	 * @param \PKP\core\PKPRequest $request
	 * @return JSONMessage
	 */
	public function apply($args, $request)
	{
		if (!$this->_isAllowedRequest($request)) {
			return new JSONMessage(false);
		}
		$context = $request->getContext();

		$mode = (string) $request->getUserVar('mode'); // 'year' | 'issue'
		$key = (int) $request->getUserVar('key');
		if (!$key || !in_array($mode, ['year', 'issue'], true)) {
			return new JSONMessage(false);
		}

		$sel = $this->_readSelection(
			$request->getUserVar('licenseUrl'),
			$request->getUserVar('licenseCustom'),
			$request->getUserVar('copyrightHolderType'),
			$request->getUserVar('copyrightHolderOther')
		);
		if (!$sel['touchLicense'] && !$sel['touchHolder']) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return new JSONMessage(true);
		}

		$maps = $this->_publishedIssueMaps($context);
		$target = $this->_resolveTarget($mode, $key, $maps);
		if (!$target) {
			return new JSONMessage(false);
		}

		$count = $this->_applyToTarget($context, $target['issueIds'], $target['year'], $sel);

		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.applied', ['count' => $count])
		);
		return new JSONMessage(true);
	}

	/**
	 * Birden çok hedefi tek seferde uygula ("Tümünü Uygula").
	 * Veri: mode + rows[KEY][licenseUrl|licenseCustom|copyrightHolderType|copyrightHolderOther].
	 * Değiştirilmemiş satırlara dokunulmaz.
	 *
	 * @param array $args
	 * @param \PKP\core\PKPRequest $request
	 * @return JSONMessage
	 */
	public function applyBulk($args, $request)
	{
		if (!$this->_isAllowedRequest($request)) {
			return new JSONMessage(false);
		}
		$context = $request->getContext();

		$mode = (string) $request->getUserVar('mode');
		$rows = $request->getUserVar('rows');
		if (!in_array($mode, ['year', 'issue'], true) || !is_array($rows) || empty($rows)) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return new JSONMessage(true);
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
				$row['licenseUrl'] ?? '',
				$row['licenseCustom'] ?? '',
				$row['copyrightHolderType'] ?? '',
				$row['copyrightHolderOther'] ?? ''
			);
			if (!$sel['touchLicense'] && !$sel['touchHolder']) {
				continue;
			}
			$target = $this->_resolveTarget($mode, $key, $maps);
			if (!$target) {
				continue;
			}
			$totalCount += $this->_applyToTarget($context, $target['issueIds'], $target['year'], $sel);
			$appliedRows++;
		}

		if ($appliedRows === 0) {
			$this->_notify($request, __('plugins.generic.advancedLicensesManager.nothingSelected'));
			return new JSONMessage(true);
		}

		$this->_notify(
			$request,
			__('plugins.generic.advancedLicensesManager.appliedBulk', ['count' => $totalCount, 'rows' => $appliedRows])
		);
		return new JSONMessage(true);
	}

	/**
	 * İşlemin içindeki ikinci denetim (authorize() politikalarına ek olarak):
	 * yalnız POST, geçerli CSRF belirteci ve bu dergide yönetici ya da site
	 * yöneticisi olan kullanıcı (İzinler sekmesinin OJS 3.4/3.5'teki kitlesi).
	 *
	 * @param \PKP\core\PKPRequest $request
	 */
	protected function _isAllowedRequest($request): bool
	{
		if (!$request->isPost() || !$request->checkCSRF()) {
			return false;
		}
		$context = $request->getContext();
		$user = $request->getUser();
		if (!$context || !$user) {
			return false;
		}
		return $user->hasRole([Role::ROLE_ID_MANAGER], $context->getId())
			|| $user->hasRole([Role::ROLE_ID_SITE_ADMIN], PKPApplication::CONTEXT_ID_NONE);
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
	protected function _readSelection($licenseSel, $licenseCustom, $holderSel, $holderOther)
	{
		$licenseSel = (string) $licenseSel;
		$holderSel = (string) $holderSel;
		$sel = [
			'touchLicense' => false,
			'licenseValue' => '',
			'touchHolder' => false,
			'holderMode' => null,
			'holderOther' => '',
		];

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
		} elseif (in_array($holderSel, ['author', 'context', 'other'], true)) {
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
	 *
	 * @param string $url
	 * @return bool
	 */
	protected function _isValidLicenseUrl($url)
	{
		return (bool) (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL));
	}

	/**
	 * Yayımlanmış sayıları iki haritada döndür:
	 *  - byYear: [yıl => [issueId, ...]]
	 *  - byId:   [issueId => yıl]  (sayı modunda hedef doğrulaması için)
	 *
	 * @param \PKP\context\Context $context
	 * @return array
	 */
	protected function _publishedIssueMaps($context)
	{
		$issues = Repo::issue()->getCollector()
			->filterByContextIds([$context->getId()])
			->filterByPublished(true)
			->getMany();
		$byYear = [];
		$byId = [];
		foreach ($issues as $issue) {
			$year = (int) $issue->getYear();
			if (!$year) {
				continue;
			}
			$id = (int) $issue->getId();
			$byYear[$year][] = $id;
			$byId[$id] = $year;
		}
		return ['byYear' => $byYear, 'byId' => $byId];
	}

	/**
	 * Hedefi (mode + key) çözümle → [issueIds, year].
	 * Sayı modunda issueId'nin bu dergiye ait + yayımlanmış olduğu doğrulanır.
	 *
	 * @return array|null
	 */
	protected function _resolveTarget($mode, $key, $maps)
	{
		if ($mode === 'year') {
			if (empty($maps['byYear'][$key])) {
				return null;
			}
			return ['issueIds' => $maps['byYear'][$key], 'year' => $key];
		}
		if ($mode === 'issue') {
			if (!isset($maps['byId'][$key])) {
				return null;
			}
			return ['issueIds' => [$key], 'year' => $maps['byId'][$key]];
		}
		return null;
	}

	/**
	 * Verilen sayı id'lerindeki yayınlara seçimi uygular; güncellenen yayın
	 * sayısını döndürür. Hem tekil hem toplu uygulamada kullanılır.
	 *
	 * @return int
	 */
	protected function _applyToTarget($context, $issueIds, $year, $sel)
	{
		if (empty($issueIds)) {
			return 0;
		}
		$processed = [];
		$count = 0;

		// "Dergi" telif değeri tüm yayınlar için aynıdır → bir kez hesapla (dil => ad).
		$contextName = ($sel['touchHolder'] && $sel['holderMode'] === 'context') ? (array) $context->getName(null) : null;

		// Telif yılı yalnızca gerçek bir değer uygulanınca ayarlanır (salt temizlemede dokunulmaz).
		$setYear = ($sel['touchLicense'] && $sel['licenseValue'] !== '')
			|| ($sel['touchHolder'] && in_array($sel['holderMode'], ['author', 'context', 'other'], true));

		$submissions = Repo::submission()->getCollector()
			->filterByContextIds([$context->getId()])
			->filterByIssueIds($issueIds)
			->getMany();
		foreach ($submissions as $submission) {
			$authorString = null;
			// 3.4+ yayınlar bir koleksiyon olarak gelir (dizi değil): doğrudan dolaş.
			foreach ($submission->getData('publications') ?? [] as $publication) {
				$publicationId = (int) $publication->getId();
				if (isset($processed[$publicationId])) {
					continue;
				}
				if (!in_array((int) $publication->getData('issueId'), $issueIds, true)) {
					continue;
				}

				$params = [];
				if ($sel['touchLicense']) {
					$params['licenseUrl'] = $sel['licenseValue'];
				}
				if ($sel['touchHolder']) {
					if ($sel['holderMode'] === 'author') {
						if ($authorString === null) {
							$authorString = $this->_authorString($submission, $context);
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

				Repo::publication()->edit($publication, $params);
				$processed[$publicationId] = true;
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Yazar dizesi: OJS'in telif "Yazar" seçeneğinde kullandığı biçim
	 * (güncel yayının yazarları, bağlamın yazar rolündeki grupları ile).
	 *
	 * @return string
	 */
	protected function _authorString($submission, $context)
	{
		$publication = $submission->getCurrentPublication();
		if (!$publication) {
			return '';
		}
		if ($this->authorUserGroups === null) {
			if (method_exists(UserGroup::class, 'scopeWithRoleIds')) {
				// OJS 3.5: kullanıcı grupları Eloquent modeli.
				$this->authorUserGroups = UserGroup::withRoleIds([Role::ROLE_ID_AUTHOR])
					->withContextIds([$context->getId()])
					->get();
			} else {
				// OJS 3.4: depo toplayıcısı.
				$this->authorUserGroups = Repo::userGroup()->getCollector()
					->filterByRoleIds([Role::ROLE_ID_AUTHOR])
					->filterByContextIds([$context->getId()])
					->getMany()
					->collect();
			}
		}
		return (string) $publication->getAuthorString($this->authorUserGroups);
	}

	/**
	 * Bir değeri çok-dilli bir diziye dönüştürür: yayının mevcut copyrightHolder
	 * dilleri + bağlamın desteklediği diller. Böylece hiçbir dilde eski (bayat)
	 * değer kalmaz; "Temizle"de tüm diller boşaltılır. Dil bazlı bir dizi verilirse
	 * (dergi adı) her dil kendi değerini, değeri olmayan dil birincil dildekini alır.
	 *
	 * @param string|array $value
	 * @return array locale => value
	 */
	protected function _allLocales($context, $publication, $value)
	{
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
			$locales = [$context->getPrimaryLocale()];
		}
		$fallback = $value;
		if (is_array($value)) {
			$filled = array_filter($value, function ($v) {
				return (string) $v !== '';
			});
			$primary = $context->getPrimaryLocale();
			$fallback = isset($filled[$primary]) ? $filled[$primary] : (string) current($filled);
		}
		$result = [];
		foreach ($locales as $locale) {
			$result[$locale] = (is_array($value) && isset($value[$locale]) && (string) $value[$locale] !== '')
				? $value[$locale]
				: $fallback;
		}
		return $result;
	}

	/**
	 * Kullanıcıya başarı bildirimi oluştur.
	 *
	 * @param \PKP\core\PKPRequest $request
	 * @param string $message
	 */
	protected function _notify($request, $message)
	{
		$user = $request->getUser();
		if (!$user) {
			return;
		}
		$notificationMgr = new NotificationManager();
		$notificationMgr->createTrivialNotification(
			$user->getId(),
			Notification::NOTIFICATION_TYPE_SUCCESS,
			['contents' => $message]
		);
	}
}

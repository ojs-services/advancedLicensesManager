{**
 * plugins/generic/advancedLicensesManager/templates/permissionsTab.tpl
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager — yıl/sayı bazlı lisans / telif hakkı sahibi tablosu.
 * İzinler (Tools > Permissions) sayfasının altına çalışma anında enjekte edilir.
 * Eklenti metinleri locale=$almLocale ile çevrilir: arayüz dili eklentide yoksa İngilizce.
 *}

{* Tek bir satırı (yıl veya sayı) üreten yeniden kullanılabilir fonksiyon *}
{function name="almRow" mode="year" rowkey=0 rowlabel=""}
	<form class="pkp_form almApplyForm" id="almRow-{$mode}-{$rowkey|escape}" method="post" action="{$almApplyUrl|escape}">
		{csrf}
		<input type="hidden" name="mode" value="{$mode|escape}" />
		<input type="hidden" name="key" value="{$rowkey|escape}" />

		<div class="almRow" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-start; padding:.6rem 0; border-bottom:1px solid #eee;">
			<div style="flex:0 0 210px; padding-top:.45rem;"><strong>{$rowlabel|escape}</strong></div>

			<div style="flex:1 1 230px;">
				<select name="licenseUrl" class="almLicenseSel" style="width:100%;" aria-label="{translate key="plugins.generic.advancedLicensesManager.license" locale=$almLocale} {$rowlabel|escape}">
					<option value="">{translate key="plugins.generic.advancedLicensesManager.noChange" locale=$almLocale}</option>
					{foreach from=$almLicenseOptions key=almUrl item=almLabel}
						<option value="{$almUrl|escape}">{$almLabel|escape}</option>
					{/foreach}
					<option value="__custom__">{translate key="manager.distribution.license.other"}</option>
					<option value="__clear__">{translate key="plugins.generic.advancedLicensesManager.clear" locale=$almLocale}</option>
				</select>
				{* tara-yoksay: T19 URL biçimi örneği; dile bağlı metin değil *}
				<input type="text" name="licenseCustom" class="almLicenseCustom" placeholder="https://..." style="width:100%; margin-top:.4rem; display:none;" />
			</div>

			<div style="flex:1 1 240px;">
				<select name="copyrightHolderType" class="almHolderType" style="width:100%;" aria-label="{translate key="plugins.generic.advancedLicensesManager.copyrightHolder" locale=$almLocale} {$rowlabel|escape}">
					<option value="">{translate key="plugins.generic.advancedLicensesManager.noChange" locale=$almLocale}</option>
					<option value="author">{translate key="user.role.author"}</option>
					<option value="context">{translate key="context.context"}</option>
					<option value="other">{translate key="submission.copyrightHolder.other"}</option>
					<option value="__clear__">{translate key="plugins.generic.advancedLicensesManager.clear" locale=$almLocale}</option>
				</select>
				<input type="text" name="copyrightHolderOther" class="almHolderOther" placeholder="{translate key="plugins.generic.advancedLicensesManager.holderOtherPlaceholder" locale=$almLocale}" style="width:100%; margin-top:.4rem; display:none;" />
			</div>

			<div style="flex:0 0 120px;">
				{fbvElement type="submit" id="almApply-`$mode`-`$rowkey`" label=$almApplyLabel translate=false}
			</div>
		</div>
	</form>
{/function}

{* Yazı boyu, üstteki çekirdek .pkp_form bölümüyle aynı (OJS 3.4/3.5: .875rem / 1.5rem) *}
<div class="pkp_page_content pkp_page_permissions" id="advancedLicensesManager" style="margin-top:2.5rem; padding-top:1.5rem; border-top:1px solid #ddd; font-size:.875rem; line-height:1.5rem;">
	<h3>{translate key="plugins.generic.advancedLicensesManager.title" locale=$almLocale}</h3>
	<p>{translate key="plugins.generic.advancedLicensesManager.intro" locale=$almLocale resetLabel=$almResetLabel}</p>

	{if $almYears|@count}

		{* Listeleme modu: Yıl / Sayı *}
		<div class="almModeBar" style="margin:1rem 0 .5rem; display:flex; gap:1.5rem; align-items:center;">
			<strong>{translate key="plugins.generic.advancedLicensesManager.listBy" locale=$almLocale}:</strong>
			<label><input type="radio" name="almMode" value="year" checked /> {translate key="plugins.generic.advancedLicensesManager.modeYear" locale=$almLocale}</label>
			<label><input type="radio" name="almMode" value="issue" /> {translate key="plugins.generic.advancedLicensesManager.modeIssue" locale=$almLocale}</label>
		</div>

		{* ----- YIL BAZLI ----- *}
		<div class="almModePanel" id="almPanelYear">
			<div class="almRow almHead" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:center; font-weight:bold; padding:.5rem 0; border-bottom:2px solid #ccc;">
				<div style="flex:0 0 210px;">{translate key="plugins.generic.advancedLicensesManager.year" locale=$almLocale}</div>
				<div style="flex:1 1 230px;">{translate key="plugins.generic.advancedLicensesManager.license" locale=$almLocale}</div>
				<div style="flex:1 1 240px;">{translate key="plugins.generic.advancedLicensesManager.copyrightHolder" locale=$almLocale}</div>
				<div style="flex:0 0 120px;"></div>
			</div>
			{foreach from=$almYears item=almYear}
				{call name="almRow" mode="year" rowkey=$almYear rowlabel=$almYear}
			{/foreach}
		</div>

		{* ----- SAYI BAZLI (yıl alt-başlıkları altında) ----- *}
		<div class="almModePanel" id="almPanelIssue" style="display:none;">
			<div class="almRow almHead" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:center; font-weight:bold; padding:.5rem 0; border-bottom:2px solid #ccc;">
				<div style="flex:0 0 210px;">{translate key="plugins.generic.advancedLicensesManager.issue" locale=$almLocale}</div>
				<div style="flex:1 1 230px;">{translate key="plugins.generic.advancedLicensesManager.license" locale=$almLocale}</div>
				<div style="flex:1 1 240px;">{translate key="plugins.generic.advancedLicensesManager.copyrightHolder" locale=$almLocale}</div>
				<div style="flex:0 0 120px;"></div>
			</div>
			{foreach from=$almIssueGroups key=groupYear item=groupIssues}
				<div class="almYearGroup" style="font-weight:bold; color:#555; padding:.7rem 0 .15rem;">{$groupYear|escape}</div>
				{foreach from=$groupIssues item=iss}
					{call name="almRow" mode="issue" rowkey=$iss.id rowlabel=$iss.label}
				{/foreach}
			{/foreach}
		</div>

		{* Toplu uygula (tek form; mod JS ile set edilir) *}
		<form class="pkp_form" id="almBulkForm" method="post" action="{$almApplyBulkUrl|escape}">
			{csrf}
			<input type="hidden" name="mode" id="almBulkMode" value="year" />
			<div class="almBulkBar" style="margin-top:1.25rem; padding-top:1rem; border-top:2px solid #ccc; display:flex; justify-content:flex-end;">
				{fbvElement type="submit" id="almApplyAllButton" label=$almApplyAllLabel translate=false}
			</div>
		</form>

		<span id="almMsgNothing" style="display:none;">{translate key="plugins.generic.advancedLicensesManager.nothingSelected" locale=$almLocale}</span>
		<span id="almMsgBadUrl" style="display:none;">{translate key="plugins.generic.advancedLicensesManager.invalidUrl" locale=$almLocale}</span>
	{else}
		<p><em>{translate key="plugins.generic.advancedLicensesManager.noIssues" locale=$almLocale}</em></p>
	{/if}
</div>

{literal}
<script type="text/javascript">
	$(function() {
		function almAddHidden($form, name, val) {
			$('<input>', {type: 'hidden', 'class': 'almBulkData', name: name}).val(val == null ? '' : val).appendTo($form);
		}
		function almIsHttpUrl(u) {
			return /^https?:\/\//i.test(u || '');
		}

		// Tekil satır formları (satır başına "Uygula").
		$('#advancedLicensesManager .almApplyForm').each(function() {
			$(this).pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
		});
		// Toplu uygula formu.
		$('#almBulkForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');

		// Listeleme modu geçişi (Yıl / Sayı).
		$('input[name="almMode"]').on('change', function() {
			var m = $('input[name="almMode"]:checked').val();
			$('#almPanelYear').toggle(m === 'year');
			$('#almPanelIssue').toggle(m === 'issue');
		});

		// Lisansta "Other license URL" seçilince özel URL kutusunu göster/gizle.
		$('#advancedLicensesManager').on('change', '.almLicenseSel', function() {
			$(this).closest('div').find('.almLicenseCustom').toggle($(this).val() === '__custom__');
		});
		// Telifte "Diğer" seçilince serbest metin kutusunu göster/gizle.
		$('#advancedLicensesManager').on('change', '.almHolderType', function() {
			$(this).closest('div').find('.almHolderOther').toggle($(this).val() === 'other');
		});

		// Tekil uygula: özel URL geçersizse gönderimi durdur (sunucu da doğrular).
		$('#advancedLicensesManager').on('click', '.almApplyForm [type="submit"]', function(e) {
			var $f = $(this).closest('form');
			if ($f.find('select[name="licenseUrl"]').val() === '__custom__'
				&& !almIsHttpUrl($f.find('input[name="licenseCustom"]').val())) {
				e.preventDefault();
				alert($('#almMsgBadUrl').text());
				return false;
			}
		});

		// "Tümünü Uygula": görünen moddaki değiştirilmiş satırları toplu forma kopyala.
		$('#almApplyAllButton').on('click', function(e) {
			var mode = $('input[name="almMode"]:checked').val() || 'year';
			var $panel = (mode === 'issue') ? $('#almPanelIssue') : $('#almPanelYear');
			var $bulk = $('#almBulkForm');
			$('#almBulkMode').val(mode);
			$bulk.find('.almBulkData').remove();

			var changed = 0, badUrl = false;
			$panel.find('.almApplyForm').each(function() {
				var $f = $(this);
				var key = $f.find('input[name="key"]').val();
				var lic = $f.find('select[name="licenseUrl"]').val() || '';
				var licCustom = $f.find('input[name="licenseCustom"]').val() || '';
				var ht = $f.find('select[name="copyrightHolderType"]').val() || '';
				var ho = $f.find('input[name="copyrightHolderOther"]').val() || '';
				if (lic === '' && ht === '') { return; } // değiştirilmemiş
				if (lic === '__custom__' && !almIsHttpUrl(licCustom)) { badUrl = true; return; }
				changed++;
				almAddHidden($bulk, 'rows[' + key + '][licenseUrl]', lic);
				almAddHidden($bulk, 'rows[' + key + '][licenseCustom]', licCustom);
				almAddHidden($bulk, 'rows[' + key + '][copyrightHolderType]', ht);
				almAddHidden($bulk, 'rows[' + key + '][copyrightHolderOther]', ho);
			});

			if (changed === 0) {
				e.preventDefault();
				alert(badUrl ? $('#almMsgBadUrl').text() : $('#almMsgNothing').text());
				return false;
			}
		});
	});
</script>
{/literal}

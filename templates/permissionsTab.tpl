{**
 * plugins/generic/advancedLicensesManager/templates/permissionsTab.tpl
 *
 * Copyright (c) 2026 OJS Services <https://ojs-services.com>
 * Distributed under the GNU GPL v3. For full terms see the LICENSE file.
 *
 * Advanced Licenses Manager — yıl bazlı lisans / telif hakkı sahibi tablosu.
 * İzinler (Tools > Permissions) sayfasının altına çalışma anında enjekte edilir.
 *}
<div class="pkp_page_content pkp_page_permissions" id="advancedLicensesManager" style="margin-top:2.5rem; padding-top:1.5rem; border-top:1px solid #ddd;">
	<h3>{translate key="plugins.generic.advancedLicensesManager.title"}</h3>
	<p>{translate key="plugins.generic.advancedLicensesManager.intro"}</p>

	{if $almYears|@count}
		<div class="almTable">
			<div class="almRow almHead" style="display:flex; gap:1rem; align-items:center; font-weight:bold; padding:.5rem 0; border-bottom:2px solid #ccc;">
				<div style="flex:0 0 80px;">{translate key="plugins.generic.advancedLicensesManager.year"}</div>
				<div style="flex:1 1 220px;">{translate key="plugins.generic.advancedLicensesManager.license"}</div>
				<div style="flex:1 1 260px;">{translate key="plugins.generic.advancedLicensesManager.copyrightHolder"}</div>
				<div style="flex:0 0 130px;"></div>
			</div>

			{foreach from=$almYears item=almYear}
				<form
					class="pkp_form almApplyForm"
					id="almApplyForm-{$almYear|escape}"
					method="post"
					action="{url router=$smarty.const.ROUTE_PAGE page="advancedLicenses" op="apply"}"
				>
					{csrf}
					<input type="hidden" name="year" value="{$almYear|escape}" />

					<div class="almRow" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-start; padding:.75rem 0; border-bottom:1px solid #eee;">
						<div style="flex:0 0 80px; padding-top:.45rem;"><strong>{$almYear|escape}</strong></div>

						<div style="flex:1 1 220px;">
							<select name="licenseUrl" style="width:100%;" aria-label="{translate key="plugins.generic.advancedLicensesManager.license"} {$almYear|escape}">
								<option value="">{translate key="plugins.generic.advancedLicensesManager.noChange"}</option>
								{foreach from=$almLicenseOptions key=almUrl item=almLabel}
									<option value="{$almUrl|escape}">{$almLabel|escape}</option>
								{/foreach}
							</select>
						</div>

						<div style="flex:1 1 260px;">
							<select name="copyrightHolderType" class="almHolderType" style="width:100%;" aria-label="{translate key="plugins.generic.advancedLicensesManager.copyrightHolder"} {$almYear|escape}">
								<option value="">{translate key="plugins.generic.advancedLicensesManager.noChange"}</option>
								<option value="author">{translate key="user.role.author"}</option>
								<option value="context">{translate key="context.context"}</option>
								<option value="other">{translate key="submission.copyrightHolder.other"}</option>
							</select>
							<input
								type="text"
								name="copyrightHolderOther"
								class="almHolderOther"
								placeholder="{translate key="plugins.generic.advancedLicensesManager.holderOtherPlaceholder"}"
								aria-label="{translate key="plugins.generic.advancedLicensesManager.holderOtherPlaceholder"}"
								style="width:100%; margin-top:.4rem; display:none;"
							/>
						</div>

						<div style="flex:0 0 130px;">
							{fbvElement type="submit" id="almApplyButton-`$almYear`" label="plugins.generic.advancedLicensesManager.apply"}
						</div>
					</div>
				</form>
			{/foreach}
		</div>
	{else}
		<p><em>{translate key="plugins.generic.advancedLicensesManager.noIssues"}</em></p>
	{/if}

	{if $almYears|@count}
		<form class="pkp_form" id="almBulkForm" method="post" action="{url router=$smarty.const.ROUTE_PAGE page="advancedLicenses" op="applyBulk"}">
			{csrf}
			<div class="almBulkBar" style="margin-top:1.25rem; padding-top:1rem; border-top:2px solid #ccc; display:flex; justify-content:flex-end;">
				{fbvElement type="submit" id="almApplyAllButton" label="plugins.generic.advancedLicensesManager.applyAll"}
			</div>
		</form>
		<span id="almMsgNothing" style="display:none;">{translate key="plugins.generic.advancedLicensesManager.nothingSelected"}</span>
	{/if}
</div>

{literal}
<script type="text/javascript">
	$(function() {
		// Tekil satır formlarına AjaxFormHandler bağla (satır başına "Uygula").
		$('#advancedLicensesManager .almApplyForm').each(function() {
			$(this).pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
		});

		// Toplu uygula formu.
		$('#almBulkForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');

		// "Tümünü Uygula": değiştirilmiş satırları toplu forma kopyala, değişmeyenleri atla.
		$('#almApplyAllButton').on('click', function(e) {
			var $bulk = $('#almBulkForm');
			$bulk.find('.almBulkData').remove();
			var changed = 0;
			$('#advancedLicensesManager .almApplyForm').each(function() {
				var $f = $(this);
				var year = $f.find('input[name="year"]').val();
				var lic = $f.find('select[name="licenseUrl"]').val() || '';
				var ht = $f.find('select[name="copyrightHolderType"]').val() || '';
				var ho = $f.find('input[name="copyrightHolderOther"]').val() || '';
				if (lic === '' && ht === '') { return; } // değiştirilmemiş satır
				changed++;
				$('<input>', {type: 'hidden', 'class': 'almBulkData', name: 'rows[' + year + '][licenseUrl]'}).val(lic).appendTo($bulk);
				$('<input>', {type: 'hidden', 'class': 'almBulkData', name: 'rows[' + year + '][copyrightHolderType]'}).val(ht).appendTo($bulk);
				$('<input>', {type: 'hidden', 'class': 'almBulkData', name: 'rows[' + year + '][copyrightHolderOther]'}).val(ho).appendTo($bulk);
			});
			if (changed === 0) {
				e.preventDefault();
				alert($('#almMsgNothing').text());
				return false;
			}
		});

		// "Diğer" seçilince serbest metin kutusunu göster/gizle.
		$('#advancedLicensesManager').on('change', '.almHolderType', function() {
			var $other = $(this).closest('div').find('.almHolderOther');
			$other.toggle($(this).val() === 'other');
		});
	});
</script>
{/literal}

<div class="row">
	<div class="col-lg-6">
		<h2><i class="fa fa-exclamation-triangle"></i> <span data-i18n="munkireport.errors_and_warnings"></span></h2>
		<pre id="munkireport-errors" class="hide alert alert-danger"></pre>
		<pre id="munkireport-warnings" class="hide alert alert-warning"></pre>
		<p><i data-i18n="no_errors_or_warnings" data-i18n="listing.loading" id="munkireport-no-errors"></i></p>
	</div><!-- </div class="col-lg-6"> -->

	<div class="col-lg-6">
		<div style="position: relative;">
			<div style="position: absolute; right: 0; top: 0; z-index: 10; font-size: large;">
				<div id="report_btn" style="float: left;">
					<a href="/show/report/munkireport/munki" title="Report">
						<i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
					</a>
				</div>
				<div id="lister" style="float: left;">
					<a href="/show/listing/munkireport/munki" title="List">
						<i class="btn btn-default tab-btn fa fa-list-alt"></i>
					</a>
				</div>
			</div>
			<h2><i class="fa fa-wrench"></i> Munki</h2>
		</div>
		<table class="table table-striped">
			<tr>
				<th data-i18n="version"></th>
				<td id="munki-version"></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.softwarerepourl"></th>
				<td><div id="munkiinfo-SoftwareRepoURL"></div></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.applecatalog"></th>
				<td><div id="munkiinfo-AppleCatalogURL"></div></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.manifest"></th>
				<td id="munki-manifestname"></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.localonlymanifest"></th>
				<td><div id="munkiinfo-LocalOnlyManifest"></div></td>
			</tr>
			<tr>
				<th data-i18n="munkireport.run_type"></th>
				<td id="munki-runtype"></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.start"></th>
				<td id="munki-starttime"></td>
			</tr>
			<tr>
				<th data-i18n="munkiinfo.duration"></th>
				<td id="munki-duration"></td>
			</tr>
		</table>
		<button id="popoverId" class="btn btn-info btn-sm"><span data-i18n="munkireport.additional_info"></span></button>
	</div><!-- </div class="col-lg-6"> -->

	<div class="col-lg-12">
		<h2><i class="fa fa-download"></i> <span data-i18n="managedinstalls.title"></span><span id="managedinstalls-statuslist"></span></h2>
		<table id="managedinstalls-table" class="table table-striped">
			<thead>
				<tr>
					<th data-i18n="name"></th>
					<th data-i18n="version"></th>
					<th data-i18n="size"></th>
					<th data-i18n="status"></th>
					<th data-i18n="managedinstalls.timestamp"></th>
					<th data-i18n="managedinstalls.optional_install"></th>
					<th data-i18n="type"></th>
				</tr>
			</thead>
			<tbody>
			</tbody>
		</table>
	</div><!-- </div class="col-lg-12"> -->
</div><!-- </div class="row"> -->

<script>
window.getMunkiInfoData = window.getMunkiInfoData || function(serial) {
	window.mrMunkiInfoDataBySerial = window.mrMunkiInfoDataBySerial || {};
	window.mrMunkiInfoPromiseBySerial = window.mrMunkiInfoPromiseBySerial || {};
	if (window.mrMunkiInfoDataBySerial[serial]) {
		return $.Deferred().resolve(window.mrMunkiInfoDataBySerial[serial]).promise();
	}
	if (!window.mrMunkiInfoPromiseBySerial[serial]) {
		window.mrMunkiInfoPromiseBySerial[serial] = $.getJSON(appUrl + '/module/munkiinfo/get_data/' + serial)
			.done(function(data) {
				window.mrMunkiInfoDataBySerial[serial] = data;
			})
			.fail(function() {
				window.mrMunkiInfoPromiseBySerial[serial] = null;
			});
	}
	return window.mrMunkiInfoPromiseBySerial[serial];
};

window.getManagedInstallsData = window.getManagedInstallsData || function(serial) {
	window.mrManagedInstallsDataBySerial = window.mrManagedInstallsDataBySerial || {};
	window.mrManagedInstallsPromiseBySerial = window.mrManagedInstallsPromiseBySerial || {};
	if (window.mrManagedInstallsDataBySerial[serial]) {
		return $.Deferred().resolve(window.mrManagedInstallsDataBySerial[serial]).promise();
	}
	if (!window.mrManagedInstallsPromiseBySerial[serial]) {
		window.mrManagedInstallsPromiseBySerial[serial] = $.getJSON(appUrl + '/module/managedinstalls/get_data/' + serial)
			.done(function(data) {
				window.mrManagedInstallsDataBySerial[serial] = data;
			})
			.fail(function() {
				window.mrManagedInstallsPromiseBySerial[serial] = null;
			});
	}
	return window.mrManagedInstallsPromiseBySerial[serial];
};

window.getMunkiReportData = window.getMunkiReportData || function(serial) {
	window.mrMunkiReportDataBySerial = window.mrMunkiReportDataBySerial || {};
	window.mrMunkiReportPromiseBySerial = window.mrMunkiReportPromiseBySerial || {};
	if (window.mrMunkiReportDataBySerial[serial]) {
		return $.Deferred().resolve(window.mrMunkiReportDataBySerial[serial]).promise();
	}
	if (!window.mrMunkiReportPromiseBySerial[serial]) {
		window.mrMunkiReportPromiseBySerial[serial] = $.getJSON(appUrl + '/module/munkireport/get_data/' + serial)
			.done(function(data) {
				window.mrMunkiReportDataBySerial[serial] = data;
			})
			.fail(function() {
				window.mrMunkiReportPromiseBySerial[serial] = null;
			});
	}
	return window.mrMunkiReportPromiseBySerial[serial];
};

$(document).on('appReady', function(){

	var table = $('<div>');
	var munkiInfoRequest = window.getMunkiInfoData(serialNumber);
	var managedInstallsRequest = window.getManagedInstallsData(serialNumber);
	var munkiReportRequest = window.getMunkiReportData(serialNumber);

	$('#popoverId').click(function(e){

		// Archive (and other confirms) leave modal-sm on #myModal; clear size
		// classes so the default dialog width shows the prefs value column.
		$('#myModal .modal-dialog').removeClass('modal-sm modal-lg');

		$('#myModal .modal-title')
			.empty()
			.append(i18n.t("munkireport.additional_info"))
		$('#myModal .modal-body')
			.empty()
			.append(table);

		$('#myModal button.ok').text(i18n.t("dialog.close"));

		// Set ok button
		$('#myModal button.ok')
			.off()
			.click(function(){$('#myModal').modal('hide')});


		$('#myModal').modal('show');
	})

	munkiInfoRequest.done(function(data){
		// These are single preferences
		$('#munkiinfo-SoftwareRepoURL').text(data['SoftwareRepoURL']);
		$('#munkiinfo-AppleCatalogURL').text(data['AppleCatalogURL']);
		$('#munkiinfo-LocalOnlyManifest').text(data['LocalOnlyManifest']);

		// Create table of all preferences (use .text() to avoid XSS from client-uploaded prefs)
		var $tbody = $('<tbody>');
		$.each(data, function(key, val){
			$tbody.append(
				$('<tr>')
					.append($('<th>').text(key))
					.append($('<td>').text(val == null ? '' : String(val)))
			);
		});
		table.empty()
			.append('<center><a target="_blank" href="https://github.com/munki/munki/wiki/Preferences#supported-managedinstalls-keys">Munki Wiki - Supported Managedinstalls Keys</a></center>')
			.append($('<div>')
				.addClass('table-responsive')
				.append($('<table>')
					.addClass('table table-striped')
					.append($tbody)));
	});

	// Get managedinstalls data
	managedInstallsRequest.done(function(data){

		var dataSet = [],
			statusList = {
				installed: 0,
				install_succeeded: 0,
				install_failed: 0,
				pending_install: 0,
				removed: 0,
				pending_removal: 0,
				uninstalled: 0,
				uninstall_failed: 0
			};

		$.each(data, function(index, val){
			dataSet.push([
				val.display_name,
				val.version,
				val.size,
				val.status,
				val.munki_timestamp,
				val.optional_install,
				val.type
			]);
			statusList[val.status] ++;
		});

		// Show statusList
		$('#managedinstalls-statuslist').empty();
		for (var prop in mr.statusFormat) {
			if(statusList[prop]){
				var format = mr.statusFormat[prop];
				$('#managedinstalls-statuslist')
					.append(' ')
					.append($('<button>')
						.addClass('btn btn-xs')
						.addClass('btn-' + format.type)
						.text((prop.charAt(0).toUpperCase() + prop.slice(1)).replace("_i", ' I').replace("_s", ' S').replace("_r", ' R').replace("_f", ' F') + ' ' + statusList[prop])
						.data('prop', prop)
						.click(function(){
							var table = $('#managedinstalls-table').DataTable();
							table.search( $(this).data('prop') ).draw();
						})
					);
			}
		}

		// Initialize datatables
		$('#managedinstalls-table tbody').empty();
		$('#managedinstalls-table').dataTable({
			data: dataSet,
			serverSide: false,
			deferRender: true,
			order: [[4, 'desc']],
			columnDefs: [{ targets: '_all', render: $.fn.dataTable.render.text() }],
			createdRow: function( nRow, aData, iDataIndex ) {
				// Local app icons (custom.js). Keep dataSet[0] plain text for search/sort.
				if (typeof mr.appIcon === 'function' && mr.appIconsEnabled()) {
					var row = data[iDataIndex] || {};
					$('td:eq(0)', nRow).empty().append(
						mr.appIcon(row.name, aData[0])
					);
				}

				// Make filesize human readable
				var size=$('td:eq(2)', nRow).text();
				$('td:eq(2)', nRow).text(fileSize(size * 1024, 0));

				// Add status labels
				var status = $('td:eq(3)', nRow).text();
				if(mr.statusFormat[status]){
					$('td:eq(3)', nRow).empty()
						.append($('<span>')
							.addClass('label')
							.addClass('label-' + mr.statusFormat[status].type)
							.text((status.charAt(0).toUpperCase() + status.slice(1)).replace("_i", ' I').replace("_s", ' S').replace("_r", ' R').replace("_f", ' F')));
				}
				
				// Format timestamp (Munki 7+ compatibility)
				var timestamp = $('td:eq(4)', nRow).text();
				if (timestamp > 0){
					var date = new Date(timestamp * 1000);
					$('td:eq(4)', nRow).empty().append(
						$('<span>')
							.attr({
								'title': String(date),
								'data-toggle': 'tooltip',
								'data-placement': 'top'
							})
							.text(moment((timestamp * 1000)).fromNow())
					);
				} else {
					$('td:eq(4)', nRow).text("")
				}

				// Format optional_install
				var colvar = $('td:eq(5)', nRow).text();
				if (colvar == '0') {
					$('td:eq(5)', nRow).empty().append(
						$('<span>').addClass('label label-info').text(i18n.t('No'))
					);
				} else if (colvar == '1') {
					$('td:eq(5)', nRow).empty().append(
						$('<span>').addClass('label label-success').text(i18n.t('Yes'))
					);
				} else {
					$('td:eq(5)', nRow).text(colvar);
				}
			},
			drawCallback: function(){
				$('#managedinstalls-table [data-toggle="tooltip"]').tooltip({
					placement: 'top',
					container: 'body'
				});
			}
		});
	});

	// Get mwa2Link (json_encode keeps quotes/control chars out of JS)
	mr.mwa2Link = <?=json_encode(conf('mwa2_link'))?>;

	// Get munkireport data TODO: move to client_detail.js
		munkiReportRequest.done(function(data){
		// TODO: check for errors
		$.each(data, function(prop, val){
			$('#munki-'+prop).text(val == null ? '' : String(val));
		});

		// Get mwa2 link
		if(mr.mwa2Link){
			var manifestName = $('#munki-manifestname').text();
			$('#munki-manifestname').append(
				$('<a>')
					.addClass('btn btn-xs btn-info')
					.attr({
						target: '_blank',
						href: mr.mwa2Link + '/manifests/#' + encodeURIComponent(manifestName)
					})
					.append($('<i>').addClass('fa fa-arrow-circle-right'))
			);
			$('#munki-manifestname a').tooltip(
				{title: i18n.t('mwa.mwa_link'), container: 'body'}
			);
		}

		// Set times
		// Munki 7+ compatibility: Handle both timestamp (Munki 7+) and string format (older versions)
		if (data.starttime && !isNaN(data.starttime)){
			// Munki 7+ has this as a Unix timestamp
			var starttime = new Date(data.starttime * 1000),
			endtime = new Date(data.endtime * 1000),
			duration = moment(endtime).diff(starttime, 'seconds'),
			startdate = starttime;
		} else {
			// Older versions of Munki save it as a string
			var startdate = new Date(data.starttime);
			var starttime = moment(data.starttime, "YYYY-MM-DD HH:mm:ss Z"),
			endtime = moment(data.endtime, "YYYY-MM-DD HH:mm:ss Z"),
			duration = endtime.diff(starttime, 'seconds');
		}

		$('#munki-starttime').empty().append(
			$('<span>')
				.attr({
					'title': String(startdate),
					'data-toggle': 'tooltip',
					'data-placement': 'top'
				})
				.text(moment(starttime).fromNow())
		).find('[data-toggle="tooltip"]').tooltip({
			placement: 'top',
			container: 'body'
		});
		$('#munki-duration').text(moment.duration(duration, "seconds").humanize());

		// Handle Errors and Warnings
		if (data.errors > 0) {
			try {
				var errors = JSON.parse(data.error_json);
				if (Array.isArray(errors)) {
					$('#munkireport-errors')
						.removeClass('hide')
						.text(errors.join("\n"));
					$('#munkireport-no-errors').addClass('hide');
				}
			} catch (e) {}
		}

		if (data.warnings > 0) {
			try {
				var warnings = JSON.parse(data.warning_json);
				if (Array.isArray(warnings)) {
					$('#munkireport-warnings')
						.removeClass('hide')
						.text(warnings.join("\n"));
					$('#munkireport-no-errors').addClass('hide');
				}
			} catch (e) {}
		}
	});
});
</script>

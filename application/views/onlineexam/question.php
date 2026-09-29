<?php $widget = (is_superadmin_loggedin() ? 3 : 4); ?>
<div class="row">
	<div class="col-md-12">
		<section class="panel">
			<header class="panel-heading">
				<h4 class="panel-title"><i class="fas fa-file-circle-question"></i> <?=translate('question') . " " . translate('list')?></h4>
			<?php if(get_permission('question_bank', 'is_add')) { ?>
				<div class="panel-btn">
					<a href="<?=base_url('onlineexam/question_add')?>" class="btn btn-default btn-circle">
						<i class="fas fa-circle-question"></i> <?=translate('add') . " " . translate('question')?>
					</a>
					<a href="<?=base_url('onlineexam/question_import')?>" class="btn btn-default btn-circle">
						<i class="fas fa-plus"></i> <?=translate('question') . " " . translate('import')?>
					</a>
					<a href="<?=base_url('examtype')?>" class="btn btn-default btn-circle">
						<i class="fas fa-tags"></i> Manage Exam Types
					</a>
				</div>
			<?php } ?>
			</header>
			<div class="panel-body">
				<div class="row mb-sm">
					<div class="col-md-3">
						<div class="form-group mb-xs">
							<label class="control-label">Session</label>
							<select id="filter_session" class="form-control input-sm">
								<option value="">— All Sessions —</option>
								<?php foreach ($sessions as $sy): ?>
								<option value="<?=$sy['id']?>"><?=htmlspecialchars($sy['school_year'])?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="col-md-3">
						<div class="form-group mb-xs">
							<label class="control-label"><?=translate('class')?></label>
							<?php
								if (is_superadmin_loggedin()) {
									$allClasses = $this->db->select('MIN(id) as id, name')->group_by('name')->order_by("CASE WHEN UPPER(name) LIKE 'PRE%' THEN 1 WHEN UPPER(name) LIKE 'REC%' THEN 2 WHEN UPPER(name) LIKE 'NUR%' THEN 3 ELSE 4 END, LENGTH(name), name", '', false)->get('class')->result_array();
									$classFilterOpts = array('' => '— All Classes —');
									foreach ($allClasses as $_c) { $classFilterOpts[$_c['id']] = $_c['name']; }
								} else {
									$classFilterOpts = array('' => '— All Classes —') + $this->app_lib->getClass($branch_id);
								}
								echo form_dropdown('filter_class', $classFilterOpts, '', "id='filter_class' class='form-control input-sm'");
							?>
						</div>
					</div>
					<div class="col-md-3">
						<div class="form-group mb-xs">
							<label class="control-label"><?=translate('subject')?></label>
							<select id="filter_subject" class="form-control input-sm">
								<option value="">— All Subjects —</option>
							</select>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-group mb-xs">
							<label class="control-label"><?=translate('level')?></label>
							<select id="filter_level" class="form-control input-sm">
								<option value="">— All Levels —</option>
								<option value="1">Easy</option>
								<option value="2">Medium</option>
								<option value="3">Hard</option>
							</select>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-group mb-xs">
							<label class="control-label"><?=translate('term')?></label>
							<select id="filter_term" class="form-control input-sm">
								<option value="">— All Terms —</option>
								<option value="1ST">1st Term</option>
								<option value="2ND">2nd Term</option>
								<option value="3RD">3rd Term</option>
							</select>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-group mb-xs">
							<label class="control-label">Exam Type</label>
							<select id="filter_ca_type" class="form-control input-sm">
								<option value="">— All Types —</option>
								<?php foreach ($exam_types as $val => $label): if($val==='') continue; ?>
								<option value="<?=htmlspecialchars($val)?>"><?=htmlspecialchars($label)?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				</div>
				<div class="row mb-sm">
					<div class="col-md-12">
						<button id="btn_filter_questions" class="btn btn-default btn-sm"><i class="fas fa-filter"></i> Filter</button>
						<button id="btn_clear_filters" type="button" class="btn btn-default btn-sm"><i class="fas fa-times"></i> Clear</button>
						<button id="btn_bulk_delete" type="button" class="btn btn-danger btn-sm" style="display:none;margin-left:10px;"><i class="fas fa-trash"></i> Delete Selected</button>
					</div>
				</div>
				<table class="table table-bordered table-hover table-condensed table-question" cellpadding="0" cellspacing="0" width="100%">
					<thead>
						<tr>
							<th class="no-sort"><input type="checkbox" id="chk-all" title="Select all on this page"></th>
							<th class="no-sort"><?=translate('sl')?></th>
<?php if (is_superadmin_loggedin()): ?>
							<th><?=translate('branch')?></th>
<?php endif; ?>
							<th><?=translate('question')?></th>
							<th><?=translate('group')?></th>
							<th><?=translate('class')?></th>
							<th><?=translate('subject')?></th>
							<th><?=translate('type')?></th>
							<th><?=translate('level')?></th>
							<th>Term</th>
							<th>Exam Type</th>
							<th><?=translate('action')?></th>
						</tr>
					</thead>
				</table>
			</div>
		</section>
	</div>
</div>

<div class="zoom-anim-dialog modal-block modal-block-lg mfp-hide payroll-t-modal" id="modal">
	<section class="panel">
		<header class="panel-heading">
			<h4 class="panel-title"><i class="fas fa-file-circle-question"></i> <?php echo translate('question') . " " . translate('view'); ?></h4>
		</header>
		<div class="panel-body">
			<div id="quick_view"></div>
		</div>
		<footer class="panel-footer">
			<div class="row">
				<div class="col-md-12 text-right">
					<button class="btn btn-default modal-dismiss"><?php echo translate('close'); ?></button>
				</div>
			</div>
		</footer>
	</section>
</div>

<script type="text/javascript">
	$(document).ready(function() {
		var questionTable = $('.table-question').DataTable({
			"dom": '<"row"<"col-sm-4 mb-xs"B><"col-sm-4 mb-xs"l><"col-sm-4"f>><"table-responsive"tr>p',
			"lengthChange": true,
			"lengthMenu": [[20, 50, 100, -1], ["20", "50", "100", "All"]],
			"order": [],
			"pageLength": 20,
			"columnDefs": [
				{"orderable": false, "targets": 'no-sort'},
				{"orderable": false, "targets": [-1], "class": "action"}
			],
			"buttons": [
				{extend: 'copyHtml5',  text: '<i class="far fa-copy"></i>',     titleAttr: 'Copy',  exportOptions: {columns: ':visible'}},
				{extend: 'excelHtml5', text: '<i class="fa fa-file-excel"></i>', titleAttr: 'Excel', exportOptions: {columns: ':visible'}},
				{extend: 'csvHtml5',   text: '<i class="fa fa-file-alt"></i>',   titleAttr: 'CSV',   exportOptions: {columns: ':visible'}},
				{extend: 'pdfHtml5',   text: '<i class="fa fa-file-pdf"></i>',   titleAttr: 'PDF',   footer: true,
					customize: function(win) {
						win.styles.tableHeader.fontSize = 10;
						win.styles.tableFooter.fontSize = 10;
						win.styles.tableHeader.alignment = 'left';
					},
					exportOptions: {columns: ':visible'}
				},
				{extend: 'print', text: '<i class="fa fa-print"></i>', titleAttr: 'Print', footer: true,
					customize: function(win) {
						$(win.document.body).css('font-size', '9pt');
						$(win.document.body).find('table').addClass('compact').css('font-size', 'inherit');
						$(win.document.body).find('h1').css('font-size', '14pt');
					},
					exportOptions: {columns: ':visible'}
				},
				{extend: 'colvis', text: '<i class="fas fa-columns"></i>', titleAttr: 'Columns', postfixButtons: ['colvisRestore']}
			],
			'processing': true,
			'serverSide': true,
			'dataSrc': 'data',
			'serverMethod': 'POST',
			'ajax': {
				'url': base_url + 'onlineexam/getQuestionListDT',
				'data': function(d) {
					d.session_id = $('#filter_session').val();
					d.class_id   = $('#filter_class').val();
					d.subject_id = $('#filter_subject').val();
					d.level      = $('#filter_level').val();
					d.term       = $('#filter_term').val();
					d.ca_type    = $('#filter_ca_type').val();
				}
			},
			"fnDrawCallback": function() {
				$('[data-toggle="tooltip"]').tooltip();
			}
		});

		$('#btn_filter_questions').on('click', function(e) {
			e.preventDefault();
			questionTable.ajax.reload();
		});

		$('#btn_clear_filters').on('click', function() {
			$('#filter_session').val('');
			$('#filter_class').val('');
			$('#filter_subject').html('<option value="">— All Subjects —</option>');
			$('#filter_level').val('');
			$('#filter_term').val('');
			$('#filter_ca_type').val('');
			questionTable.ajax.reload();
		});

		$('#filter_class').on('change', function() {
			var classID = $(this).val();
			$('#filter_subject').html('<option value="">— All Subjects —</option>');
			if (!classID) return;
			$.ajax({
				url: base_url + 'ajax/getSubjectByClass',
				type: 'POST',
				data: { classID: classID },
				success: function(html) {
					$('#filter_subject').append(html.replace(/<option[^>]*value=""[^>]*>.*?<\/option>/i, ''));
				}
			});
		});

		// ── Bulk delete ───────────────────────────────────────────
		function updateBulkBtn() {
			var count = $('.q-chk:checked').length;
			var total = $('.q-chk').length;
			if (count > 0) {
				$('#btn_bulk_delete').show().html('<i class="fas fa-trash"></i> Delete Selected (' + count + ')');
			} else {
				$('#btn_bulk_delete').hide();
			}
			$('#chk-all').prop('indeterminate', count > 0 && count < total)
			             .prop('checked', total > 0 && count === total);
		}

		$(document).on('change', '#chk-all', function() {
			$('.q-chk').prop('checked', this.checked);
			updateBulkBtn();
		});

		$(document).on('change', '.q-chk', function() {
			updateBulkBtn();
		});

		questionTable.on('draw', function() {
			$('#chk-all').prop('checked', false).prop('indeterminate', false);
			$('#btn_bulk_delete').hide();
		});

		$('#btn_bulk_delete').on('click', function() {
			var ids = $('.q-chk:checked').map(function() { return $(this).val(); }).get();
			if (!ids.length) return;
			if (!confirm('Permanently delete ' + ids.length + ' question(s)? This cannot be undone.')) return;
			var $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Deleting…');
			$.ajax({
				url: base_url + 'onlineexam/question_bulk_delete',
				type: 'POST',
				data: { ids: ids },
				success: function(res) {
					try { res = JSON.parse(res); } catch(e) {}
					if (res && res.status === 'success') {
						questionTable.ajax.reload(null, false);
					} else {
						alert((res && res.message) ? res.message : 'Delete failed.');
						$btn.prop('disabled', false).html('<i class="fas fa-trash"></i> Delete Selected');
					}
				},
				error: function() {
					alert('Request failed. Please try again.');
					$btn.prop('disabled', false).html('<i class="fas fa-trash"></i> Delete Selected');
				}
			});
		});
	});
</script>

<div class="row">
	<div class="col-md-12">
		<section class="panel">
			<header class="panel-heading">
				<h4 class="panel-title"><i class="fas fa-tags"></i> Exam Types</h4>
				<div class="panel-btn">
					<a href="<?=base_url('onlineexam/question')?>" class="btn btn-default btn-circle">
						<i class="fas fa-list"></i> Question List
					</a>
				</div>
			</header>
			<div class="panel-body">
				<p class="text-muted mb-sm">These types appear in the <strong>Exam Type</strong> dropdown when adding, importing, or filtering questions. Changes take effect immediately.</p>

				<?php if (is_superadmin_loggedin()): ?>
				<div class="alert alert-info mb-sm">Showing types for the current branch (branch ID: <?=$branch_id?>).</div>
				<?php endif; ?>

				<table class="table table-bordered table-hover table-condensed mb-md">
					<thead>
						<tr>
							<th style="width:60px">#</th>
							<th>Name (stored value)</th>
							<th class="no-sort" style="width:80px">Action</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($types as $i => $t): ?>
						<tr id="et-row-<?=$t->id?>">
							<td><?=$i+1?></td>
							<td><?=htmlspecialchars($t->name)?></td>
							<td>
								<?php if(get_permission('question_bank', 'is_delete')): ?>
								<button type="button" class="btn btn-danger btn-xs btn-del-type" data-id="<?=$t->id?>" data-name="<?=htmlspecialchars($t->name)?>">
									<i class="fas fa-trash"></i>
								</button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					<?php if (empty($types)): ?>
						<tr><td colspan="3" class="text-center text-muted">No exam types defined yet.</td></tr>
					<?php endif; ?>
					</tbody>
				</table>

				<?php if(get_permission('question_bank', 'is_add')): ?>
				<div class="row">
					<div class="col-md-4">
						<div class="input-group">
							<input type="text" id="new_type_name" class="form-control" placeholder="e.g. CA3 or MID-TERM" maxlength="50">
							<span class="input-group-btn">
								<button id="btn_add_type" class="btn btn-default"><i class="fas fa-plus"></i> Add</button>
							</span>
						</div>
						<span class="text-muted" style="font-size:11px">Will be stored in UPPERCASE. Max 50 characters.</span>
					</div>
				</div>
				<?php endif; ?>
			</div>
		</section>
	</div>
</div>

<script>
$(function() {
	$('#btn_add_type').on('click', function() {
		var name = $.trim($('#new_type_name').val());
		if (!name) return;
		$.post(base_url + 'examtype/add', { name: name }, function(res) {
			try { res = JSON.parse(res); } catch(e) {}
			if (res && res.status === 'success') {
				var count = $('table tbody tr').filter(function() {
					return $(this).find('td').length > 1;
				}).length + 1;
				var html = '<tr id="et-row-' + res.id + '">' +
					'<td>' + count + '</td>' +
					'<td>' + $('<div>').text(res.name).html() + '</td>' +
					'<td><button type="button" class="btn btn-danger btn-xs btn-del-type" data-id="' + res.id + '" data-name="' + $('<div>').text(res.name).html() + '"><i class="fas fa-trash"></i></button></td>' +
					'</tr>';
				$('table tbody tr:last').after(html);
				$('#new_type_name').val('');
			} else {
				alert((res && res.message) ? res.message : 'Error adding type.');
			}
		});
	});

	$(document).on('click', '.btn-del-type', function() {
		var id   = $(this).data('id');
		var name = $(this).data('name');
		if (!confirm('Delete exam type "' + name + '"? This will not affect existing questions already tagged with this type.')) return;
		var $row = $(this).closest('tr');
		$.post(base_url + 'examtype/delete/' + id, function(res) {
			try { res = JSON.parse(res); } catch(e) {}
			if (res && res.status === 'success') {
				$row.remove();
			} else {
				alert((res && res.message) ? res.message : 'Delete failed.');
			}
		});
	});
});
</script>

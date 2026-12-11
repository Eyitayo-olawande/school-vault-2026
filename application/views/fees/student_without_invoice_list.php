<?php
$widget     = (is_superadmin_loggedin() ? 2 : 3);
$selSession = isset($session_id) ? $session_id : '';
$selTerm    = isset($term) ? $term : '';
?>
<div class="row">
    <div class="col-md-12">
        <section class="panel">
            <header class="panel-heading">
                <h4 class="panel-title"><?=translate('select_ground')?></h4>
            </header>
            <?php echo form_open($this->uri->uri_string(), ['class' => 'validate']); ?>
            <div class="panel-body">
                <div class="row mb-sm">

                <?php if (is_superadmin_loggedin()): ?>
                    <div class="col-md-2 mb-sm">
                        <div class="form-group">
                            <label class="control-label"><?=translate('branch')?> <span class="required">*</span></label>
                            <?php
                                $arrayBranch = $this->app_lib->getSelectList('branch');
                                echo form_dropdown('branch_id', $arrayBranch, set_value('branch_id'),
                                    "class='form-control' onchange='getClassByBranch(this.value)'
                                     data-plugin-selectTwo data-width='100%' data-minimum-results-for-search='Infinity'");
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

                    <div class="col-md-<?=$widget?> mb-sm">
                        <div class="form-group">
                            <label class="control-label">Academic Session <span class="required">*</span></label>
                            <?php
                                echo form_dropdown('session_id', $session_list, $selSession,
                                    "class='form-control' required
                                     data-plugin-selectTwo data-width='100%' data-minimum-results-for-search='Infinity'");
                            ?>
                        </div>
                    </div>

                    <div class="col-md-<?=$widget?> mb-sm">
                        <div class="form-group">
                            <label class="control-label">Term <small class="text-muted">(optional)</small></label>
                            <select name="term" class="form-control"
                                data-plugin-selectTwo data-width="100%" data-minimum-results-for-search="Infinity">
                                <option value="" <?= empty($selTerm) ? 'selected' : '' ?>>All Terms (no allocation at all)</option>
                                <option value="1ST TERM" <?= ($selTerm === '1ST TERM') ? 'selected' : '' ?>>1st Term only</option>
                                <option value="2ND TERM" <?= ($selTerm === '2ND TERM') ? 'selected' : '' ?>>2nd Term only</option>
                                <option value="3RD TERM" <?= ($selTerm === '3RD TERM') ? 'selected' : '' ?>>3rd Term only</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-<?=$widget?> mb-sm">
                        <div class="form-group">
                            <label class="control-label"><?=translate('class')?> <span class="required">*</span></label>
                            <?php
                                $arrayClass = $this->app_lib->getClass($branch_id);
                                echo form_dropdown('class_id', $arrayClass, set_value('class_id'),
                                    "class='form-control' id='class_id' onchange='getSectionByClass(this.value,1)' required
                                     data-plugin-selectTwo data-width='100%' data-minimum-results-for-search='Infinity'");
                            ?>
                        </div>
                    </div>

                    <div class="col-md-<?=$widget?> mb-sm">
                        <div class="form-group">
                            <label class="control-label"><?=translate('section')?></label>
                            <?php
                                $arraySection = $this->app_lib->getSections(set_value('class_id'), true);
                                echo form_dropdown('section_id', $arraySection, set_value('section_id'),
                                    "class='form-control' id='section_id'
                                     data-plugin-selectTwo data-width='100%' data-minimum-results-for-search='Infinity'");
                            ?>
                        </div>
                    </div>

                </div>
            </div>
            <footer class="panel-footer">
                <div class="row">
                    <div class="col-md-offset-10 col-md-2">
                        <button type="submit" name="search" value="1" class="btn btn-default btn-block">
                            <i class="fas fa-filter"></i> <?=translate('filter')?>
                        </button>
                    </div>
                </div>
            </footer>
            <?php echo form_close(); ?>
        </section>

        <?php if (isset($invoicelist)): ?>
        <section class="panel appear-animation" data-appear-animation="<?=$global_config['animations']?>" data-appear-animation-delay="100">
            <?php echo form_open('fees/save_exit_status', ['id' => 'exitStatusForm']); ?>
            <!-- pass filter context so the save action can show a useful redirect -->
            <input type="hidden" name="back_session_id"  value="<?=htmlspecialchars($selSession)?>">
            <input type="hidden" name="back_class_id"    value="<?=htmlspecialchars(isset($class_id) ? $class_id : '')?>">
            <input type="hidden" name="back_section_id"  value="<?=htmlspecialchars(isset($section_id) ? $section_id : '')?>">
            <input type="hidden" name="back_term"        value="<?=htmlspecialchars($selTerm)?>">
            <header class="panel-heading">
                <h4 class="panel-title">
                    <i class="fas fa-user-graduate"></i> <?=translate('student_list')?>
                    <?php if (!empty($selTerm)): ?>
                        <span class="text-muted" style="font-size:0.85em"> &mdash; No <?=htmlspecialchars($selTerm)?> allocation</span>
                    <?php else: ?>
                        <span class="text-muted" style="font-size:0.85em"> &mdash; No fees allocated</span>
                    <?php endif; ?>
                    <span class="badge badge-danger ml-sm"><?=count($invoicelist)?></span>
                    <?php if (!empty($invoicelist)): ?>
                    <div class="panel-btn">
                        <button type="submit" form="exitStatusForm" id="saveExitBtn"
                            class="btn btn-default btn-circle"
                            data-loading-text="<i class='fas fa-spinner fa-spin'></i> Saving...">
                            <i class="fas fa-save"></i> Save Exit Status
                        </button>
                    </div>
                    <?php endif; ?>
                    <div class="panel-btn">
                        <button type="button" id="printListBtn" class="btn btn-default btn-circle">
                            <i class="fas fa-print"></i> <?=translate('generate')?>
                        </button>
                    </div>
                </h4>
            </header>
            <div class="panel-body">
                <?php if (empty($invoicelist)): ?>
                <div class="alert alert-success mb-none mt-sm">
                    <i class="fas fa-check-circle"></i>
                    All students in this class<?= !empty($selTerm) ? ' have a ' . htmlspecialchars($selTerm) . ' fee allocation' : ' have fee allocations'?>.
                </div>
                <?php else: ?>
                <div class="table-responsive mb-md mt-sm">
                    <table class="table table-bordered table-condensed table-hover table-export" id="withoutFeesTable">
                        <thead>
                            <tr>
                                <th width="10" class="no-sort">
                                    <div class="checkbox-replace">
                                        <label class="i-checks" data-toggle="tooltip" data-original-title="Select all">
                                            <input type="checkbox" id="selectAllchkbox"><i></i>
                                        </label>
                                    </div>
                                </th>
                                <th class="no-sort"><?=translate('photo')?></th>
                                <th><?=translate('student')?></th>
                                <th><?=translate('class')?></th>
                                <th><?=translate('section')?></th>
                                <th><?=translate('register_no')?></th>
                                <th width="60"><?=translate('roll')?></th>
                                <th><?=translate('age')?></th>
                                <th><?=translate('guardian_name')?></th>
                                <th class="no-sort">
                                    Exit Status
                                    <div style="margin-top:5px; white-space:nowrap;">
                                        <button type="button" class="btn btn-xs btn-default btn-set-all-exit" data-value="left" title="Set all to Left/Withdrawn">All Left</button>
                                        <button type="button" class="btn btn-xs btn-primary btn-set-all-exit" data-value="graduated" title="Set all to Graduate">All Graduate</button>
                                        <button type="button" class="btn btn-xs btn-link btn-set-all-exit" data-value="" title="Clear all exit status">Clear</button>
                                    </div>
                                </th>
                                <th class="no-sort"><?=translate('action')?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($invoicelist as $row): ?>
                            <tr>
                                <td class="checked-area">
                                    <div class="checkbox-replace">
                                        <label class="i-checks">
                                            <input type="checkbox" name="student_id[]" value="<?=$row['student_id']?>"><i></i>
                                        </label>
                                    </div>
                                </td>
                                <td class="center">
                                    <img src="<?=get_image_url('student', $row['photo'])?>" height="50">
                                </td>
                                <td><?=htmlspecialchars($row['first_name'] . ' ' . $row['last_name'])?></td>
                                <td><?=htmlspecialchars($row['class_name'])?></td>
                                <td><?=htmlspecialchars($row['section_name'])?></td>
                                <td><?=htmlspecialchars($row['register_no'])?></td>
                                <td><?=htmlspecialchars($row['roll'])?></td>
                                <td>
                                    <?php
                                    if (!empty($row['birthday'])) {
                                        $bday = new DateTime($row['birthday']);
                                        echo html_escape($bday->diff(new DateTime('today'))->y);
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td><?=(!empty($row['parent_id']) ? get_type_name_by_id('parent', $row['parent_id']) : 'N/A')?></td>
                                <td class="leave">
                                    <select name="exit_status[<?=(int)$row['enroll_id']?>]"
                                        class="form-control input-sm exit-type-select">
                                        <option value="">— Keep enrolled —</option>
                                        <option value="left">Left / Withdrawn</option>
                                        <option value="graduated">Graduate</option>
                                    </select>
                                    <small class="leave-note text-muted" style="display:none; margin-top:4px;">
                                        <i class="fas fa-info-circle"></i> Will be moved to alumni
                                    </small>
                                </td>
                                <td class="action">
                                    <a href="<?=base_url('student/profile/' . $row['student_id'])?>"
                                        class="btn btn-default btn-circle icon"
                                        data-toggle="tooltip" data-original-title="<?=translate('details')?>" target="_blank">
                                        <i class="far fa-arrow-alt-circle-right"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="row">
                    <div class="col-md-offset-9 col-md-3">
                        <button type="submit" form="exitStatusForm" class="btn btn-default btn-block"
                            data-loading-text="<i class='fas fa-spinner fa-spin'></i> Saving...">
                            <i class="fas fa-save"></i> Save Exit Status
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php echo form_close(); ?>
        </section>
        <?php endif; ?>
    </div>
</div>

<!-- Hidden print form -->
<?php if (isset($invoicelist) && !empty($invoicelist)): ?>
<form id="printListForm" action="<?=base_url('fees/invoicePrint')?>" method="post" style="display:none;" class="printIn">
    <?=form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash())?>
    <?php foreach ($invoicelist as $row): ?>
        <input type="checkbox" name="student_id[]" value="<?=$row['student_id']?>" checked>
    <?php endforeach; ?>
</form>
<?php endif; ?>

<script>
$(document).ready(function () {

    // Select-all checkbox
    $('#selectAllchkbox').on('change', function () {
        $('#withoutFeesTable tbody input[type="checkbox"]').prop('checked', this.checked);
    });

    // Bulk exit status buttons
    $(document).on('click', '.btn-set-all-exit', function () {
        var val = $(this).data('value');
        $('.exit-type-select').val(val).trigger('change');
    });

    // Per-row exit type change: show/hide leave note
    $(document).on('change', '.exit-type-select', function () {
        var isExit = $(this).val() !== '';
        $(this).closest('td').find('.leave-note').toggle(isExit);
    });

    // Warn before saving if no rows have an exit status set
    $('#exitStatusForm').on('submit', function () {
        var anySet = false;
        $('.exit-type-select').each(function () {
            if ($(this).val() !== '') { anySet = true; return false; }
        });
        if (!anySet) {
            alert('No exit status selected. Please choose Left/Withdrawn or Graduate for at least one student.');
            return false;
        }
        var count = $('.exit-type-select').filter(function () { return $(this).val() !== ''; }).length;
        return confirm(count + ' student(s) will be marked and moved to alumni. Continue?');
    });

    // Print button
    $('#printListBtn').on('click', function () {
        var form = document.getElementById('printListForm');
        if (!form) return;
        $.ajax({
            url: form.action,
            type: 'POST',
            data: $(form).serialize(),
            dataType: 'html',
            cache: false,
            success: function (data) { fn_printElem(data, true); },
            error: function () { alert('Print error, please try again.'); }
        });
    });

});
</script>

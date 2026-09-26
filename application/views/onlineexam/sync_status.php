<div class="row">
    <div class="col-md-12">
        <section class="panel">
            <header class="panel-heading">
                <h4 class="panel-title">
                    <i class="fas fa-rotate"></i> LAN Sync &mdash; Status Log
                </h4>
                <div class="panel-btn">
                    <a href="<?=base_url('onlineexam/syncKeys')?>" class="btn btn-default btn-circle btn-sm">
                        <i class="fas fa-key"></i> API Keys
                    </a>
                </div>
            </header>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-condensed table-bordered table-hover" id="syncLogTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Sync Key</th>
                                <th>Exam</th>
                                <th>Student</th>
                                <th>Score</th>
                                <th>Submitted (Offline)</th>
                                <th>Synced At</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="7" class="text-center text-muted">No sync records yet.</td></tr>
                        <?php else: foreach ($logs as $i => $log): ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td><?=htmlspecialchars($log['key_label'] ?? '—')?></td>
                                <td><?=htmlspecialchars($log['exam_title'] ?? '—')?></td>
                                <td><?=htmlspecialchars(trim(($log['firstname'] ?? '') . ' ' . ($log['lastname'] ?? '')))?></td>
                                <td><?=$log['score'] !== null ? number_format((float)$log['score'], 1) : '—'?></td>
                                <td><?=$log['submitted_at'] ?? '—'?></td>
                                <td><?=$log['synced_at'] ?? '—'?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#syncLogTable').DataTable({ order: [[6,'desc']], pageLength: 25 });
});
</script>

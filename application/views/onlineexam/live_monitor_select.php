<section class="panel">
    <header class="panel-heading">
        <h4 class="panel-title">
            <i class="fas fa-satellite-dish"></i> Live Exam Monitor
        </h4>
    </header>
    <div class="panel-body">
        <p class="text-muted mb-sm">Select an exam to open its live monitor dashboard.</p>
        <?php if (empty($exams)): ?>
            <div class="alert alert-info">No exams found.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-condensed table-hover">
                <thead>
                    <tr>
                        <th>Exam Title</th>
                        <th>Class</th>
                        <th>Session</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $now = time();
                foreach ($exams as $e):
                    $start    = strtotime($e['exam_start']);
                    $end      = strtotime($e['exam_end']);
                    $isLive   = ($now >= $start && $now <= $end && $e['publish_status'] == 1);
                    $upcoming = ($now < $start && $e['publish_status'] == 1);
                ?>
                <tr>
                    <td><?=htmlspecialchars($e['title'])?></td>
                    <td><?=htmlspecialchars($e['class_name'] ?? '—')?></td>
                    <td><?=htmlspecialchars($e['session_label'] ?? '—')?></td>
                    <td><?=date('d M Y, h:i A', $start)?></td>
                    <td><?=date('d M Y, h:i A', $end)?></td>
                    <td>
                        <?php if ($isLive): ?>
                            <span class="label label-success">LIVE</span>
                        <?php elseif ($upcoming): ?>
                            <span class="label label-warning">Upcoming</span>
                        <?php elseif ($e['publish_status'] != 1): ?>
                            <span class="label label-default">Draft</span>
                        <?php else: ?>
                            <span class="label label-default">Ended</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?=base_url('onlineexam/liveMonitor/' . $e['id'])?>"
                           class="btn btn-sm <?=$isLive ? 'btn-success' : 'btn-default'?>"
                           target="_blank">
                            <i class="fas fa-satellite-dish"></i>
                            <?=$isLive ? 'Monitor' : 'View'?>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>

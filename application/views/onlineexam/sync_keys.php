<?php
$newKey = $this->session->flashdata('new_key') ? json_decode($this->session->flashdata('new_key'), true) : null;
?>
<div class="row">
    <div class="col-md-12">
        <section class="panel">
            <header class="panel-heading">
                <h4 class="panel-title">
                    <i class="fas fa-key"></i> LAN Sync &mdash; API Keys
                </h4>
                <div class="panel-btn">
                    <a href="<?=base_url('onlineexam/syncStatus')?>" class="btn btn-default btn-circle btn-sm">
                        <i class="fas fa-list"></i> Sync Log
                    </a>
                </div>
            </header>
            <div class="panel-body">

                <?php if ($this->session->flashdata('success')): ?>
                <div class="alert alert-success"><?=$this->session->flashdata('success')?></div>
                <?php endif; ?>
                <?php if ($this->session->flashdata('error')): ?>
                <div class="alert alert-danger"><?=$this->session->flashdata('error')?></div>
                <?php endif; ?>

                <?php if ($newKey): ?>
                <div class="alert alert-warning">
                    <strong><i class="fas fa-triangle-exclamation"></i> Copy these now &mdash; the secret will not be shown again:</strong>
                    <div class="mt-sm" style="font-family:monospace;font-size:13px">
                        <div><strong>API Key:</strong> <?=htmlspecialchars($newKey['api_key'])?></div>
                        <div><strong>Secret:</strong> <?=htmlspecialchars($newKey['secret'])?></div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Add key form -->
                <div class="panel pg-fw mb-lg" style="border:1px solid #e0e0e0">
                    <div class="panel-body">
                        <h5 class="chart-title mb-sm"><i class="fas fa-plus"></i> Create New Key</h5>
                        <?=form_open('onlineexam/syncKeyAdd')?>
                        <div class="form-group">
                            <label>Label <small class="text-muted">(e.g. "Computer Lab 1")</small></label>
                            <input type="text" name="label" class="form-control" placeholder="Label for this sync client" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-key"></i> Generate Key
                        </button>
                        <?=form_close()?>
                    </div>
                </div>

                <!-- Keys table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-condensed table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Label</th>
                                <th>API Key</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($keys)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No keys yet. Create one above.</td></tr>
                        <?php else: foreach ($keys as $i => $k): ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td><?=htmlspecialchars($k['label'])?></td>
                                <td><code><?=htmlspecialchars($k['api_key'])?></code></td>
                                <td>
                                    <?php if ($k['is_active']): ?>
                                    <span class="label label-success">Active</span>
                                    <?php else: ?>
                                    <span class="label label-default">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td><?=$k['created_at']?></td>
                                <td>
                                    <a href="<?=base_url('onlineexam/syncKeyToggle/'.$k['id'])?>"
                                       class="btn btn-xs <?=$k['is_active'] ? 'btn-warning' : 'btn-success'?>">
                                        <?=$k['is_active'] ? 'Disable' : 'Enable'?>
                                    </a>
                                    <a href="<?=base_url('onlineexam/syncKeyDelete/'.$k['id'])?>"
                                       class="btn btn-xs btn-danger"
                                       onclick="return confirm('Delete this key? All sync logs for it will also be removed.')">
                                        Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-lg">
                    <h5 class="chart-title">How to use</h5>
                    <p class="text-muted">Offline exam clients POST to <code><?=base_url('api/exam_sync')?></code> with these fields:</p>
                    <table class="table table-condensed table-bordered" style="max-width:600px">
                        <tr><th>api_key</th><td>The API Key from above</td></tr>
                        <tr><th>timestamp</th><td>Unix timestamp (must be within ±5 min of server)</td></tr>
                        <tr><th>exam_id</th><td>Online exam ID</td></tr>
                        <tr><th>student_id</th><td>Student DB ID</td></tr>
                        <tr><th>answers</th><td>JSON: <code>{"q_id": {"type": 1, "answer": "2"}, …}</code></td></tr>
                        <tr><th>submitted_at</th><td>ISO datetime when the student submitted offline</td></tr>
                        <tr><th>signature</th><td>hex HMAC-SHA256(secret, <code>api_key:timestamp:exam_id:student_id</code>)</td></tr>
                    </table>
                    <p class="text-muted">On success the server returns <code>{"status":1,"score":…}</code> and the result appears in the normal results list.</p>
                </div>
            </div>
        </section>
    </div>
</div>

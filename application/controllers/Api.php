<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Api controller — LAN exam sync endpoint.
 *
 * Offline exam machines POST results here once they regain connectivity.
 * Each request is HMAC-SHA256 signed using the shared secret tied to the
 * API key so we can authenticate without passwords.
 *
 * Signature scheme:
 *   string_to_sign = api_key + ":" + timestamp + ":" + exam_id + ":" + student_id
 *   signature      = HMAC-SHA256(secret, string_to_sign) — hex-encoded
 *
 * The timestamp must be within ±300 seconds of server time (replay guard).
 */
class Api extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('onlineexam_model');
        // No session required — API key + HMAC authenticates each request
    }

    // ------------------------------------------------------------------ //
    //  POST onlineexam/api/exam_sync
    // ------------------------------------------------------------------ //
    public function exam_sync()
    {
        header('Content-Type: application/json');

        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => 0, 'error' => 'POST required']);
            return;
        }

        $apiKey    = $this->input->post('api_key');
        $timestamp = (int)$this->input->post('timestamp');
        $examID    = (int)$this->input->post('exam_id');
        $studentID = (int)$this->input->post('student_id');
        $sig       = $this->input->post('signature');
        $answersRaw = $this->input->post('answers'); // JSON string

        if (!$apiKey || !$timestamp || !$examID || !$studentID || !$sig) {
            echo json_encode(['status' => 0, 'error' => 'Missing parameters']);
            return;
        }

        // Replay guard: ±5 minutes
        if (abs(time() - $timestamp) > 300) {
            echo json_encode(['status' => 0, 'error' => 'Timestamp expired']);
            return;
        }

        // Look up key
        $keyRow = $this->db->where('api_key', $apiKey)->where('is_active', 1)
                           ->get('exam_sync_keys')->row_array();
        if (!$keyRow) {
            echo json_encode(['status' => 0, 'error' => 'Invalid API key']);
            return;
        }

        // Verify HMAC
        $stringToSign = $apiKey . ':' . $timestamp . ':' . $examID . ':' . $studentID;
        $expected     = hash_hmac('sha256', $stringToSign, $keyRow['secret']);
        if (!hash_equals($expected, strtolower($sig))) {
            echo json_encode(['status' => 0, 'error' => 'Signature mismatch']);
            return;
        }

        // Validate exam and student exist
        $exam = $this->db->where('id', $examID)->get('online_exam')->row_array();
        if (!$exam) {
            echo json_encode(['status' => 0, 'error' => 'Exam not found']);
            return;
        }

        // Decode and validate answers
        $answers = @json_decode($answersRaw, true);
        if (!is_array($answers)) {
            echo json_encode(['status' => 0, 'error' => 'Invalid answers JSON']);
            return;
        }

        // Calculate score using the same logic as onlineexam_submit_answer
        $score = $this->_calculateScore($examID, $answers, $exam);

        $now = date('Y-m-d H:i:s');

        // Check if already synced
        $existing = $this->db
            ->where(['sync_key_id' => $keyRow['id'], 'exam_id' => $examID, 'student_id' => $studentID])
            ->get('exam_sync_log')->row_array();

        if ($existing) {
            // Update if re-syncing (e.g. corrected submission)
            $this->db->where(['sync_key_id' => $keyRow['id'], 'exam_id' => $examID, 'student_id' => $studentID])
                     ->update('exam_sync_log', [
                         'answers_json' => $answersRaw,
                         'score'        => $score,
                         'synced_at'    => $now,
                     ]);
        } else {
            $this->db->insert('exam_sync_log', [
                'sync_key_id'  => $keyRow['id'],
                'exam_id'      => $examID,
                'student_id'   => $studentID,
                'answers_json' => $answersRaw,
                'score'        => $score,
                'submitted_at' => $this->input->post('submitted_at') ?: $now,
                'synced_at'    => $now,
            ]);
        }

        // Also write into online_exam_attempts so the result shows normally
        $attempt = $this->db
            ->where(['online_exam_id' => $examID, 'student_id' => $studentID])
            ->get('online_exam_attempts')->row_array();

        if (!$attempt) {
            $this->db->insert('online_exam_attempts', [
                'online_exam_id' => $examID,
                'student_id'     => $studentID,
                'started_at'     => $this->input->post('submitted_at') ?: $now,
                'submit_status'  => 1,
                'submit_date'    => $this->input->post('submitted_at') ?: $now,
                'obtain_marks'   => $score,
            ]);
        } elseif (!$attempt['submit_status']) {
            $this->db->where(['online_exam_id' => $examID, 'student_id' => $studentID])
                     ->update('online_exam_attempts', [
                         'submit_status' => 1,
                         'submit_date'   => $this->input->post('submitted_at') ?: $now,
                         'obtain_marks'  => $score,
                     ]);
        }

        // Write per-answer records into online_exam_answer
        foreach ($answers as $questionID => $answerData) {
            $qID   = (int)$questionID;
            $type  = (int)($answerData['type'] ?? 0);
            $ans   = $answerData['answer'] ?? '';
            if (is_array($ans)) $ans = implode(',', $ans);

            $existingAns = $this->db
                ->where(['online_exam_id' => $examID, 'student_id' => $studentID, 'question_id' => $qID])
                ->get('online_exam_answer')->row_array();

            if ($existingAns) {
                $this->db->where(['online_exam_id' => $examID, 'student_id' => $studentID, 'question_id' => $qID])
                         ->update('online_exam_answer', ['answer' => $ans]);
            } else {
                $this->db->insert('online_exam_answer', [
                    'online_exam_id' => $examID,
                    'student_id'     => $studentID,
                    'question_id'    => $qID,
                    'question_type'  => $type,
                    'answer'         => $ans,
                ]);
            }
        }

        echo json_encode(['status' => 1, 'score' => $score, 'message' => 'Synced successfully']);
    }

    // ------------------------------------------------------------------ //
    //  Score calculation helper
    // ------------------------------------------------------------------ //
    private function _calculateScore($examID, $answers, $exam)
    {
        $questions = $this->db
            ->select('q.id, q.type, q.answer as correct_ans, q.opt_1, q.opt_2, q.opt_3, q.opt_4, qm.marks, qm.neg_marks')
            ->from('questions_manage qm')
            ->join('questions q', 'q.id = qm.question_id', 'left')
            ->where('qm.onlineexam_id', $examID)
            ->get()->result_array();

        $score = 0;
        foreach ($questions as $q) {
            $qID        = $q['id'];
            $submitted  = $answers[$qID]['answer'] ?? null;
            if ($submitted === null) continue;

            $correct = false;
            if ($q['type'] == 1 || $q['type'] == 3) {
                $correct = ((string)$submitted === (string)$q['correct_ans']);
            } elseif ($q['type'] == 2) {
                $subArr  = is_array($submitted) ? $submitted : explode(',', $submitted);
                $corrArr = is_array($q['correct_ans']) ? $q['correct_ans'] : explode(',', $q['correct_ans']);
                sort($subArr); sort($corrArr);
                $correct = ($subArr === $corrArr);
            } elseif ($q['type'] == 4) {
                $correct = (strtolower(trim($submitted)) === strtolower(trim($q['correct_ans'])));
            }

            if ($correct) {
                $score += (float)$q['marks'];
            } elseif ($exam['neg_mark'] == 1 && !$correct && $submitted !== '') {
                $score -= (float)$q['neg_marks'];
            }
        }

        return max(0, $score);
    }
}

<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Examtype extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('onlineexam_model');
    }

    public function index()
    {
        if (!get_permission('question_bank', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        $this->data['title']     = 'Exam Types';
        $this->data['branch_id'] = $branchID;
        $this->data['types']     = $this->db->where('branch_id', $branchID)->order_by('id', 'asc')->get('exam_type')->result();
        $this->data['sub_page']  = 'onlineexam/exam_type';
        $this->data['main_menu'] = 'onlineexam';
        $this->load->view('layout/index', $this->data);
    }

    public function add()
    {
        if (!get_permission('question_bank', 'is_add')) { ajax_access_denied(); }
        $name     = strtoupper(trim($this->input->post('name')));
        $branchID = $this->application_model->get_branch_id();
        if (is_superadmin_loggedin() && $this->input->post('branch_id')) {
            $branchID = (int)$this->input->post('branch_id');
        }
        if (empty($name) || empty($branchID)) {
            echo json_encode(['status' => 'fail', 'message' => 'Name and branch are required.']); return;
        }
        $exists = $this->db->where(['name' => $name, 'branch_id' => $branchID])->count_all_results('exam_type');
        if ($exists) {
            echo json_encode(['status' => 'fail', 'message' => 'This exam type already exists.']); return;
        }
        $this->db->insert('exam_type', ['name' => $name, 'branch_id' => $branchID]);
        echo json_encode(['status' => 'success', 'id' => $this->db->insert_id(), 'name' => $name]);
    }

    public function delete($id)
    {
        if (!get_permission('question_bank', 'is_delete')) { ajax_access_denied(); }
        $id       = (int)$id;
        $branchID = $this->application_model->get_branch_id();
        $row      = $this->db->where(['id' => $id, 'branch_id' => $branchID])->get('exam_type')->row();
        if (!$row) {
            echo json_encode(['status' => 'fail', 'message' => 'Not found.']); return;
        }
        $this->db->where('id', $id)->delete('exam_type');
        echo json_encode(['status' => 'success']);
    }
}

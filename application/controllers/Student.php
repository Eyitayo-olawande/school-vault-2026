<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @package : Ramom school management system
 * @version : 6.0
 * @developed by : RamomCoder
 * @support : ramomcoder@yahoo.com
 * @author url : http://codecanyon.net/user/RamomCoder
 * @filename : Student.php
 * @copyright : Reserved RamomCoder Team
 */

class Student extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->helpers('download');
        $this->load->helpers('custom_fields');
        $this->load->model('student_model');
        $this->load->model('email_model');
        $this->load->model('sms_model');
        $this->load->model('student_fields_model');
        $this->load->library('paystack_utility');
        $this->load->model('fees_model');
    }

    public function index()
    {
        redirect(base_url('student/view'));
    }

    /* student form validation rules */
    protected function student_validation()
    {
        $branchID = $this->application_model->get_branch_id();
        $getBranch = $this->getBranchDetails();
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'trim|required');
        }
        $this->form_validation->set_rules('year_id', translate('academic_year'), 'trim|required');
        $this->form_validation->set_rules('first_name', translate('first_name'), 'trim|required');
        $this->form_validation->set_rules('class_id', translate('class'), 'trim|required');
        $this->form_validation->set_rules('section_id', translate('section'), 'trim|required');
        $this->form_validation->set_rules('register_no', translate('register_no'), 'trim|required|callback_unique_registerid');
        // checking profile photo format
        $this->form_validation->set_rules('user_photo', translate('profile_picture'), 'callback_photoHandleUpload[user_photo]');

        // system fields validation rules
        $validArr = array();
        $validationArr = $this->student_fields_model->getStatusArr($branchID);
        foreach ($validationArr as $key => $value) {
            if ($value->status && $value->required) {
                $validArr[$value->prefix] = 1;
            }
        }
        if (isset($validArr['admission_date'])) {
            $this->form_validation->set_rules('admission_date', translate('admission_date'), 'trim|required');
        }
        if (isset($validArr['student_photo'])) {
            if (isset($_FILES["user_photo"]) && empty($_FILES["user_photo"]['name']) && empty($_POST['old_user_photo'])) {
                $this->form_validation->set_rules('user_photo', translate('profile_picture'), 'required');
            }
        }
        if (isset($validArr['roll'])) {
            $this->form_validation->set_rules('roll', translate('roll'), 'trim|numeric|required|callback_unique_roll');
        } else {
            $this->form_validation->set_rules('roll', translate('roll'), 'trim|numeric|callback_unique_roll');
        }
        if (isset($validArr['last_name'])) {
            $this->form_validation->set_rules('last_name', translate('last_name'), 'trim|required');
        }
        if (isset($validArr['gender'])) {
            $this->form_validation->set_rules('gender', translate('gender'), 'trim|required');
        }
        if (isset($validArr['birthday'])) {
            $this->form_validation->set_rules('birthday', translate('birthday'), 'trim|required');
        }
        if (isset($validArr['category'])) {
            $this->form_validation->set_rules('category_id', translate('category'), 'trim|required');
        }
        if (isset($validArr['religion'])) {
            $this->form_validation->set_rules('religion', translate('religion'), 'trim|required');
        }
        if (isset($validArr['caste'])) {
            $this->form_validation->set_rules('caste', translate('caste'), 'trim|required');
        }
        if (isset($validArr['blood_group'])) {
            $this->form_validation->set_rules('blood_group', translate('blood_group'), 'trim|required');
        }
        if (isset($validArr['mother_tongue'])) {
            $this->form_validation->set_rules('mother_tongue', translate('mother_tongue'), 'trim|required');
        }
        if (isset($validArr['present_address'])) {
            $this->form_validation->set_rules('current_address', translate('present_address'), 'trim|required');
        }
        if (isset($validArr['permanent_address'])) {
            $this->form_validation->set_rules('permanent_address', translate('permanent_address'), 'trim|required');
        }
        if (isset($validArr['city'])) {
            $this->form_validation->set_rules('city', translate('city'), 'trim|required');
        }
        if (isset($validArr['state'])) {
            $this->form_validation->set_rules('state', translate('state'), 'trim|required');
        }
        if (isset($validArr['student_email'])) {
            $this->form_validation->set_rules('email', translate('email'), 'trim|required|valid_email|callback_checkEmailUnique');
        }
        if (isset($validArr['student_mobile_no'])) {
            $this->form_validation->set_rules('mobileno', translate('mobile_no'), 'trim|required|numeric');
        }
        if (isset($validArr['previous_school_details'])) {
            $this->form_validation->set_rules('school_name', translate('school_name'), 'trim|required');
            $this->form_validation->set_rules('qualification', translate('qualification'), 'trim|required');
        }

        if ($getBranch['stu_generate'] == 0 || isset($_POST['student_id'])) {
            $this->form_validation->set_rules('username', translate('username'), 'trim|required|callback_unique_username');
            if (!isset($_POST['student_id'])) {
                $this->form_validation->set_rules('password', translate('password'), 'trim|required|min_length[4]');
                $this->form_validation->set_rules('retype_password', translate('retype_password'), 'trim|required|matches[password]');
            }
        }
        
        // custom fields validation rules
        $class_slug = $this->router->fetch_class();
        $customFields = getCustomFields($class_slug);
        foreach ($customFields as $fields_key => $fields_value) {
            if ($fields_value['required']) {
                $fieldsID   = $fields_value['id'];
                $fieldLabel = $fields_value['field_label'];
                $this->form_validation->set_rules("custom_fields[student][" . $fieldsID . "]", $fieldLabel, 'trim|required');
            }
        }
    }

    /* student admission information are prepared and stored in the database here */
    public function add()
    {
        // check access permission
        if (!get_permission('student', 'is_add')) {
            access_denied();
        }

        // check saas student add limit
        if($this->app_lib->isExistingAddon('saas')) {
            if (!checkSaasLimit('student')) {
                set_alert('error', translate('update_your_package'));
                redirect(site_url('dashboard'));
            }
        }
        $getBranch = $this->getBranchDetails();
        $branchID = $this->application_model->get_branch_id();
        $this->data['getBranch'] = $getBranch;
        $this->data['branch_id'] = $branchID;
        $this->data['sub_page'] = 'student/add';
        $this->data['main_menu'] = 'admission';
        $this->data['register_id'] = $this->student_model->regSerNumber($branchID);
        $this->data['title'] = translate('create_admission');
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'js/student.js',
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    public function save() {
        if ($_POST) {
            // check access permission
            if (!get_permission('student', 'is_add')) {
                ajax_access_denied();
            }

            // check saas student add limit
            if($this->app_lib->isExistingAddon('saas')) {
                if (!checkSaasLimit('student')) {
                    ajax_access_denied();
                }
            }

            $getBranch = $this->getBranchDetails();
            $branchID = $this->application_model->get_branch_id();
        
            $this->student_validation();
            if (!isset($_POST['guardian_chk'])) {

                // system fields validation rules
                $validArr = array();
                $validationArr = $this->student_fields_model->getStatusArr($branchID);
                foreach ($validationArr as $key => $value) {
                    if ($value->status && $value->required) {
                        $validArr[$value->prefix] = 1;
                    }
                }

                if (isset($validArr['guardian_name'])) {
                    $this->form_validation->set_rules('grd_name', translate('name'), 'trim|required');
                }
                if (isset($validArr['guardian_relation'])) {
                    $this->form_validation->set_rules('grd_relation', translate('relation'), 'trim|required');
                }
                if (isset($validArr['father_name'])) {
                    $this->form_validation->set_rules('father_name', translate('father_name'), 'trim|required');
                }
                if (isset($validArr['mother_name'])) {
                    $this->form_validation->set_rules('mother_name', translate('mother_name'), 'trim|required');
                }
                if (isset($validArr['guardian_occupation'])) {
                    $this->form_validation->set_rules('grd_occupation', translate('occupation'), 'trim|required');
                }
                if (isset($validArr['guardian_income'])) {
                    $this->form_validation->set_rules('grd_income', translate('occupation'), 'trim|required|numeric');
                }
                if (isset($validArr['guardian_education'])) {
                    $this->form_validation->set_rules('grd_education', translate('education'), 'trim|required');
                }
                if (isset($validArr['guardian_email'])) {
                    $this->form_validation->set_rules('grd_email', translate('email'), 'trim|required');
                }
                if (isset($validArr['guardian_mobile_no'])) {
                    $this->form_validation->set_rules('grd_mobileno', translate('mobile_no'), 'trim|required|numeric');
                }
                if (isset($validArr['guardian_address'])) {
                    $this->form_validation->set_rules('grd_address', translate('address'), 'trim|required');
                }
                if (isset($validArr['guardian_photo'])) {
                    if (isset($_FILES["guardian_photo"]) && empty($_FILES["guardian_photo"]['name'])) {
                        $this->form_validation->set_rules('guardian_photo', translate('guardian_picture'), 'required');
                    }
                }
                if (isset($validArr['guardian_city'])) {
                    $this->form_validation->set_rules('grd_city', translate('city'), 'trim|required');
                }
                if (isset($validArr['guardian_state'])) {
                    $this->form_validation->set_rules('grd_state', translate('state'), 'trim|required');
                }

                if ($getBranch['grd_generate'] == 0) {
                    if (isset($validArr['grd_username'])) {
                        $this->form_validation->set_rules('grd_username', translate('username'), 'trim|required|callback_get_valid_guardian_username');
                    }
                    if (isset($validArr['grd_password'])) {
                        $this->form_validation->set_rules('grd_password', translate('password'), 'trim|required');
                        $this->form_validation->set_rules('grd_retype_password', translate('retype_password'), 'trim|required|matches[grd_password]');
                    }
                }
            } else {
                $this->form_validation->set_rules('parent_id', translate('guardian'), 'required');
            }
            if ($this->form_validation->run() == true) {
                $post = $this->input->post();
                //save all student information in the database file
                $studentData = $this->student_model->save($post, $getBranch);
                $studentID = $studentData['student_id'];
                //save student enroll information in the database file
                $arrayEnroll = array(
                    'student_id' => $studentID,
                    'class_id' => $post['class_id'],
                    'section_id' => $post['section_id'],
                    'roll' => (isset($post['roll']) ? $post['roll'] : 0),
                    'session_id' => $post['year_id'],
                    'branch_id' => $branchID,
                );
                $this->db->insert('enroll', $arrayEnroll);

                // handle custom fields data
                $class_slug = $this->router->fetch_class();
                $customField = $this->input->post("custom_fields[$class_slug]");
                if (!empty($customField)) {
                    saveCustomFields($customField, $studentID);
                }

                // Create Paystack DVA for new student if email provided and none exists yet
                if (!empty($post['email'])) {
                    $dvaExists = $this->db->where('user_id', $studentID)
                                          ->get('dedicated_virtual_account')
                                          ->num_rows() > 0;
                    if (!$dvaExists) {
                        $this->paystack_utility->initialize($branchID);
                        $this->paystack_utility->paystack_get_dva([
                            'firstname'     => $post['first_name'],
                            'middlename'    => substr($post['first_name'], 0, 1),
                            'lastname'      => $post['last_name'] ?? '',
                            'student_email' => $post['email'],
                            'phone'         => $post['mobileno'] ?? '',
                            'preferredbank' => 'titan-paystack',
                            'country'       => 'NG',
                        ]);
                    }
                }

                // send student admission email
                $this->email_model->studentAdmission($studentData);
                // send account activate sms
                $this->sms_model->send_sms($arrayEnroll, 1);

                set_alert('success', translate('information_has_been_saved_successfully'));
                $url = base_url('student/add');
                $array = array('status' => 'success', 'url' => $url);
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
        }
    }

    /* csv file to import student information and stored in the database here */
    public function csv_import_orig()
    {
        // check access permission
        if (!get_permission('multiple_import', 'is_add')) {
            access_denied();
        }

        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['save'])) {
            $err_msg = "";
            $i = 0;
            $this->load->library('csvimport');
            // form validation rules
            if (is_superadmin_loggedin() == true) {
                $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required');
            }
            $this->form_validation->set_rules('class_id', 'Class', 'trim|required');
            $this->form_validation->set_rules('section_id', 'Section', 'trim|required');
            if (isset($_FILES["userfile"]) && empty($_FILES['userfile']['name'])) {
                $this->form_validation->set_rules('userfile', 'CSV File', 'required');
            }
            if ($this->form_validation->run() == true) {
                $classID = $this->input->post('class_id');
                $sectionID = $this->input->post('section_id');
                $csv_array = $this->csvimport->get_array($_FILES["userfile"]["tmp_name"]);
                if ($csv_array) {
                    $columnHeaders = array('FirstName','LastName','BloodGroup','Gender','Birthday','MotherTongue','Religion','Caste','Phone','City','State','PresentAddress','PermanentAddress','CategoryID','Roll','RegisterNo','AdmissionDate','StudentEmail','StudentUsername','StudentPassword','GuardianName','GuardianRelation','FatherName','MotherName','GuardianOccupation','GuardianMobileNo','GuardianAddress','GuardianEmail','GuardianUsername','GuardianPassword');
                    $csvData = array();
                    foreach ($csv_array as $row) {
                        if ($i == 0) {
                            $csvData = array_keys($row);
                        }
                        $csv_chk = array_diff($columnHeaders, $csvData);
                        if (count($csv_chk) <= 0) {
                            $schoolSettings = $this->student_model->get('branch', array('id' => $branchID), true, false, 'unique_roll');
                            $unique_roll = $schoolSettings['unique_roll'];

                            $r = $this->csvCheckExistsData($row['StudentUsername'], $row['Roll'], $row['RegisterNo'], $classID, $sectionID, $branchID, $unique_roll);
                            if ($r['status'] == false) {
                                $err_msg .= $row['FirstName'] . ' ' . $row['LastName'] . " - Imported Failed : " . $r['message'] . "<br>";
                            } else {
                                $this->student_model->csvImport($row, $classID, $sectionID, $branchID);

                                /*
                                Hafeez Lawal    2025-01-20
                                Req 2: ⁠After successful Student creation - ⁠⁠DVA creation
                                */
                                // Validate the Student was created successfully before creating a DVA
                                $query = $this->student_model->getSearchStudentList($row['StudentEmail']);
                                if ($query->num_rows() > 0) {
                                    log_message('info', 'Calling Paystack for DVA Creation for  '.$row['FirstName'] . ' ' . $row['LastName']);
                            
                                    // use the paystack_utility library to call the DVA Endpoint
                                    $defaultBank = 'titan-paystack';
                                    $defaultCountryCode = 'NG';
                                    $data = array(
                                        'firstname' => $row['FirstName'],
                                        'middlename' => substr($row['FirstName'],0,1),
                                        'lastname' => $row['LastName'],
                                        'student_email' => $row['StudentEmail'],
                                        'phone' => $row['Phone'],
                                        'preferredbank' => $defaultBank,
                                        'country' => $defaultCountryCode,
                                    );
                                    $this->paystack_utility->initialize($branchID);
                                    $this->paystack_utility->paystack_get_dva($data);
                                }
                                $i++;
                            }
                        } else {
                            set_alert('error', translate('invalid_csv_file'));
                            redirect(base_url("student/csv_import"));
                        }
                    }
                    if ($err_msg != null) {
                        $this->session->set_flashdata('csvimport', $err_msg);
                    }
                    if ($i > 0) {
                        set_alert('success', $i . ' Students Have Been Successfully Added');
                    }
                    redirect(base_url("student/csv_import"));
                } else {
                    set_alert('error', translate('invalid_csv_file'));
                    redirect(base_url("student/csv_import"));
                }
            }
        }
        $this->data['title'] = translate('multiple_import');
        $this->data['branch_id'] = $branchID;
        $this->data['sub_page'] = 'student/multi_add';
        $this->data['main_menu'] = 'admission';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* showing disable authentication student list */
    public function disable_authentication()
    {
        // check access permission
        if (!get_permission('student_disable_authentication', 'is_view')) {
            access_denied();
        }

        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['search'])) {
            $classID = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $this->data['students'] = $this->application_model->getStudentListByClassSection($classID, $sectionID, $branchID, true);
        }

        if (isset($_POST['auth'])) {
            if (!get_permission('student_disable_authentication', 'is_add')) {
                access_denied();
            }
            $stafflist = $this->input->post('views_bulk_operations');
            if (isset($stafflist)) {
                foreach ($stafflist as $id) {
                    $this->db->where(array('role' => 7, 'user_id' => $id));
                    $this->db->update('login_credential', array('active' => 1));
                }
                set_alert('success', translate('information_has_been_updated_successfully'));
            } else {
                set_alert('error', 'Please select at least one item');
            }
            redirect(base_url('student/disable_authentication'));
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('deactivate_account');
        $this->data['sub_page'] = 'student/disable_authentication';
        $this->data['main_menu'] = 'student';
        $this->load->view('layout/index', $this->data);
    }

    // add new student category
    public function category()
    {
        if (isset($_POST['category'])) {
            if (!get_permission('student_category', 'is_add')) {
                access_denied();
            }
            if (is_superadmin_loggedin()) {
                $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
            }
            $this->form_validation->set_rules('category_name', translate('category_name'), 'trim|required|callback_unique_category');
            if ($this->form_validation->run() !== false) {
                $arrayData = array(
                    'name' => $this->input->post('category_name'),
                    'branch_id' => $this->application_model->get_branch_id(),
                );
                $this->db->insert('student_category', $arrayData);
                set_alert('success', translate('information_has_been_saved_successfully'));
                redirect(base_url('student/category'));
            }
        }
        $this->data['title'] = translate('student') . " " . translate('details');
        $this->data['sub_page'] = 'student/category';
        $this->data['main_menu'] = 'admission';
        $this->load->view('layout/index', $this->data);
    }

    // update existing student category
    public function category_edit()
    {
        if (!get_permission('student_category', 'is_edit')) {
            ajax_access_denied();
        }
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
        }
        $this->form_validation->set_rules('category_name', translate('category_name'), 'trim|required|callback_unique_category');
        if ($this->form_validation->run() !== false) {
            $category_id = $this->input->post('category_id');
            $arrayData = array(
                'name' => $this->input->post('category_name'),
                'branch_id' => $this->application_model->get_branch_id(),
            );
            $this->db->where('id', $category_id);
            $this->db->update('student_category', $arrayData);
            set_alert('success', translate('information_has_been_updated_successfully'));
            $array  = array('status' => 'success');
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail','error' => $error);
        }
        echo json_encode($array);
    }

    // delete student category from database
    public function category_delete($id)
    {
        if (get_permission('student_category', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('id', $id);
            $this->db->delete('student_category');
        }
    }

    // student category details send by ajax
    public function categoryDetails()
    {
        if (get_permission('student_category', 'is_edit')) {
            $id = $this->input->post('id');
            $this->db->where('id', $id);
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $query = $this->db->get('student_category');
            $result = $query->row_array();
            echo json_encode($result);
        }
    }

    /* validate here, if the check student category name */
    public function unique_category($name)
    {
        $branchID = $this->application_model->get_branch_id();
        $category_id = $this->input->post('category_id');
        if (!empty($category_id)) {
            $this->db->where_not_in('id', $category_id);
        }
        $this->db->where(array('name' => $name, 'branch_id' => $branchID));
        $uniform_row = $this->db->get('student_category')->num_rows();
        if ($uniform_row == 0) {
            return true;
        } else {
            $this->form_validation->set_message("unique_category", translate('already_taken'));
            return false;
        }
    }

    /* showing student list by class and section */
    public function view()
    {
        // check access permission
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }

        $branchID = $this->application_model->get_branch_id();

        // Build session dropdown list
        $sessions = $this->db->order_by('school_year DESC')->get('schoolyear')->result_array();
        $sessionList = [];
        foreach ($sessions as $s) {
            $sessionList[$s['id']] = $s['school_year'];
        }
        $this->data['session_list']   = $sessionList;
        $this->data['active_session'] = get_session_id();

        if (isset($_POST['search'])) {
            $classID   = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $sessionID = (int) $this->input->post('session_id') ?: get_session_id();
            $this->data['students']   = $this->application_model->getStudentListByClassSection($classID, $sectionID, $branchID, false, true, $sessionID);
            $this->data['session_id'] = $sessionID;
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('student_list');
        $this->data['main_menu'] = 'student';
        $this->data['sub_page'] = 'student/view';
        $this->data['headerelements'] = array(
            'js' => array(
                'js/student.js'
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* profile preview and information are updating here */
    public function profile($id = '')
    {
        // check access permission
        if (!get_permission('student', 'is_edit')) {
            access_denied();
        }
        $this->load->model('fees_model');
        $this->load->model('exam_model');
        $getStudent = $this->student_model->getSingleStudent($id);
        if (isset($_POST['update'])) {
            $this->session->set_flashdata('profile_tab', 1);
            $this->data['branch_id'] = $this->application_model->get_branch_id();
            $this->student_validation();
            $this->form_validation->set_rules('parent_id', translate('guardian'), 'required');
            if ($this->form_validation->run() == true) {
                $post = $this->input->post();
                // Never trust the client-supplied hidden student_id field for
                // which record gets updated - always target the id from the
                // URL, which getSingleStudent() above already branch-scoped
                // and 404'd on if it doesn't belong to the caller's school.
                $post['student_id'] = $getStudent['id'];
                //save all student information in the database file
                $studentID = $this->student_model->save($post);
                //save student enroll information in the database file
                $arrayEnroll = array(
                    'class_id' => $this->input->post('class_id'),
                    'section_id' => $this->input->post('section_id'),
                    'roll' => $this->input->post('roll'),
                    'session_id' => $this->input->post('year_id'),
                    'branch_id' => $this->data['branch_id'],
                );
                $this->db->where('id', $getStudent['enrollid']);
                $this->db->update('enroll', $arrayEnroll);

                // handle custom fields data
                $class_slug = $this->router->fetch_class();
                $customField = $this->input->post("custom_fields[$class_slug]");
                if (!empty($customField)) {
                    saveCustomFields($customField, $id);
                }
                set_alert('success', translate('information_has_been_updated_successfully'));
                redirect(base_url('student/profile/' . $id));
            }
        }
        $this->data['student'] = $getStudent;
        $this->data['title'] = translate('student_profile');
        $this->data['sub_page'] = 'student/profile';
        $this->data['main_menu'] = 'student';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'js/student.js',
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* student information delete here */
    public function delete_data($eid = '', $sid = '')
    {
        if (get_permission('student', 'is_delete')) {
            $branchID = get_type_name_by_id('enroll', $eid, 'branch_id');
            // Check student restrictions
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('student_id', $sid)->delete('enroll');
            if ($this->db->affected_rows() > 0) {
                $this->db->where('id', $sid)->delete('student');
                $this->db->where(array('user_id' => $sid, 'role' => 7))->delete('login_credential');

                $r = $this->db->select('id')->where('student_id', $sid)->get('fee_allocation')->result_array();
                $this->db->where_in('student_id', $sid)->delete('fee_allocation');
                $r = array_column($r, 'id');
                if (!empty($r)) {
                    $this->db->where_in('allocation_id', $r)->delete('fee_payment_history');
                }

                $get_field = $this->db->where(array('form_to' => 'student', 'branch_id' => $branchID))->get('custom_field')->result_array();
                $field_id = array_column($get_field, 'id');
                $this->db->where('relid', $sid);
                $this->db->where_in('field_id', $field_id);
                $this->db->delete('custom_fields_values');
            }
        }
    }

    // student document details are create here / ajax
    public function document_create()
    {
        if (!get_permission('student', 'is_edit')) {
            ajax_access_denied();
        }
        $this->form_validation->set_rules('document_title', translate('document_title'), 'trim|required');
        $this->form_validation->set_rules('document_category', translate('document_category'), 'trim|required');
        if (isset($_FILES['document_file']['name']) && empty($_FILES['document_file']['name'])) {
            $this->form_validation->set_rules('document_file', translate('document_file'), 'required');
        }
        if ($this->form_validation->run() !== false) {
            $insert_doc = array(
                'student_id' => $this->input->post('patient_id'),
                'title' => $this->input->post('document_title'),
                'type' => $this->input->post('document_category'),
                'remarks' => $this->input->post('remarks'),
            );

            // uploading file using codeigniter upload library
            $config['upload_path'] = './uploads/attachments/documents/';
            $config['allowed_types'] = 'gif|jpg|png|pdf|docx|csv|txt';
            $config['max_size'] = '2048';
            $config['encrypt_name'] = true;
            $this->upload->initialize($config);
            if ($this->upload->do_upload("document_file")) {
                $insert_doc['file_name'] = $this->upload->data('orig_name');
                $insert_doc['enc_name'] = $this->upload->data('file_name');
                $this->db->insert('student_documents', $insert_doc);
                set_alert('success', translate('information_has_been_saved_successfully'));
            } else {
                set_alert('error', strip_tags($this->upload->display_errors()));
            }
            $this->session->set_flashdata('documents_details', 1);
            echo json_encode(array('status' => 'success'));
        } else {
            $error = $this->form_validation->error_array();
            echo json_encode(array('status' => 'fail', 'error' => $error));
        }
        
    }

    // student document details are update here / ajax
    public function document_update()
    {
        if (!get_permission('student', 'is_edit')) {
            ajax_access_denied();
        }
        // validate inputs
        $this->form_validation->set_rules('document_title', translate('document_title'), 'trim|required');
        $this->form_validation->set_rules('document_category', translate('document_category'), 'trim|required');
        if ($this->form_validation->run() !== false) {
            $document_id = $this->input->post('document_id');
            $insert_doc = array(
                'title' => $this->input->post('document_title'),
                'type' => $this->input->post('document_category'),
                'remarks' => $this->input->post('remarks'),
            );
            if (isset($_FILES["document_file"]) && !empty($_FILES['document_file']['name'])) {
                $config['upload_path'] = './uploads/attachments/documents/';
                $config['allowed_types'] = 'gif|jpg|png|pdf|docx|csv|txt';
                $config['max_size'] = '2048';
                $config['encrypt_name'] = true;
                $this->upload->initialize($config);
                if ($this->upload->do_upload("document_file")) {
                    $exist_file_name = $this->input->post('exist_file_name');
                    $exist_file_path = FCPATH . 'uploads/attachments/documents/' . $exist_file_name;
                    if (file_exists($exist_file_path)) {
                        unlink($exist_file_path);
                    }
                    $insert_doc['file_name'] = $this->upload->data('orig_name');
                    $insert_doc['enc_name'] = $this->upload->data('file_name');
                    set_alert('success', translate('information_has_been_updated_successfully'));
                } else {
                    set_alert('error', strip_tags($this->upload->display_errors()));
                }
            }
            $this->db->where('id', $document_id);
            $this->db->update('student_documents', $insert_doc);
            echo json_encode(array('status' => 'success'));
            $this->session->set_flashdata('documents_details', 1);
        } else {
            $error = $this->form_validation->error_array();
            echo json_encode(array('status' => 'fail', 'error' => $error));
        }
        
    }

    // student document details are delete here
    public function document_delete($id)
    {
        if (get_permission('student', 'is_edit')) {
            $enc_name = $this->db->select('enc_name')->where('id', $id)->get('student_documents')->row()->enc_name;
            $file_name = FCPATH . 'uploads/attachments/documents/' . $enc_name;
            if (file_exists($file_name)) {
                unlink($file_name);
            }
            $this->db->where('id', $id);
            $this->db->delete('student_documents');
            $this->session->set_flashdata('documents_details', 1);
        }
    }

    public function document_details()
    {
        $id = $this->input->post('id');
        $this->db->where('id', $id);
        $query = $this->db->get('student_documents');
        $result = $query->row_array();
        echo json_encode($result);
    }

    // file downloader
    public function documents_download()
    {
        $encrypt_name = urldecode($this->input->get('file'));
        if(preg_match('/^[^.][-a-z0-9_.]+[a-z]$/i', $encrypt_name)) {
            $file_name = $this->db->select('file_name')->where('enc_name', $encrypt_name)->get('student_documents')->row()->file_name;
            if (!empty($file_name)) {
                $this->load->helper('download');
                force_download($file_name, file_get_contents('./uploads/attachments/documents/' . $encrypt_name));
            }
        }
    }

    /* sample csv downloader */
    public function csv_Sampledownloader()
    {
        $this->load->helper('download');
        $data = file_get_contents('uploads/multi_student_sample.csv');
        force_download("multi_student_sample.csv", $data);
    }

    /* sample csv downloader */
    public function csv_SampleDVAdownloader()
    {
        $this->load->helper('download');
        $data = file_get_contents('uploads/dva_multi_student_sample.csv');
        force_download("dva_multi_student_sample.csv", $data);
    }

    /* Hafeez Lawal
    sample csv downloader 
    */
    public function csv_SampleAllocationdownloader()
    {
        $this->load->helper('download');
        $data = file_get_contents('uploads/allocation_multi_student_sample.csv');
        force_download("allocation_multi_student_sample.csv", $data);
    }

    /* validate here, if the check multi admission  email and roll */
    public function csvCheckExistsData($student_username = '', $roll = '', $registerno = '', $class_id = '', $section_id = '', $branchID = '', $unique_roll, $email = '')
    {
        $array = array();
        if (!empty($roll)) {

            if ($unique_roll != 0) {
                if ($unique_roll == 2) {
                    $this->db->where('section_id', $section_id);
                }
                $this->db->where(array('roll' => $roll, 'class_id' => $class_id, 'branch_id' => $branchID));
                $rollQuery = $this->db->get('enroll');
                if ($rollQuery->num_rows() > 0) {
                    $array['status'] = false;
                    $array['message'] = "Roll Already Exists.";
                    return $array;
                }
            }
        }
        if ($student_username !== '') {
            $this->db->where('username', $student_username);
            $query = $this->db->get_where('login_credential');
            if ($query->num_rows() > 0) {
                $array['status'] = false;
                $array['message'] = "Student Username Already Exists.";
                return $array;
            }
        }
        if ($registerno !== '') {
            $this->db->where('register_no', $registerno);
            $query = $this->db->get_where('student');
            if ($query->num_rows() > 0) {
                $array['status'] = false;
                $array['message'] = "Student Register No Already Exists.";
                return $array;
            }
        } else {
            $array['status'] = false;
            $array['message'] = "Register No Is Required.";
            return $array;
        }

        if ($email !== '') {
            $exists = $this->db->where('email', $email)->limit(1)->get('student');
            if ($exists->num_rows() > 0) {
                $array['status'] = false;
                $array['message'] = 'Email already used by another student.';
                return $array;
            }
        }

        $array['status'] = true;
        return $array;
    }

    // Email must be globally unique across all branches — Paystack DVA ties the
    // virtual account to the student email, so duplicates break DVA payments.
    public function checkEmailUnique($email)
    {
        $excludeId = (int)$this->input->post('student_id'); // 0 on add, set on edit
        $this->db->where('email', $email);
        if ($excludeId) {
            $this->db->where('id !=', $excludeId);
        }
        if ($this->db->get('student')->num_rows() > 0) {
            $this->form_validation->set_message('checkEmailUnique', translate('email') . ' is already registered to another student.');
            return false;
        }
        return true;
    }

    // unique valid username verification is done here
    public function unique_username($username)
    {
        if ($this->input->post('student_id')) {
            $student_id = $this->input->post('student_id');
            $login_id = $this->app_lib->get_credential_id($student_id, 'student');
            $this->db->where_not_in('id', $login_id);
        }
        $this->db->where('username', $username);
        $query = $this->db->get('login_credential');
        if ($query->num_rows() > 0) {
            $this->form_validation->set_message("unique_username", translate('already_taken'));
            return false;
        } else {
            return true;
        }
    }

    /* unique valid guardian email address verification is done here */
    public function get_valid_guardian_username($username)
    {
        $this->db->where('username', $username);
        $query = $this->db->get('login_credential');
        if ($query->num_rows() > 0) {
            $this->form_validation->set_message("get_valid_guardian_username", translate('username_has_already_been_used'));
            return false;
        } else {
            return true;
        }
    }

    /* unique valid student roll verification is done here */
    public function unique_roll($roll)
    {
        if (empty($roll)) {
            return true;
        }
        $branchID = $this->application_model->get_branch_id();
        $schoolSettings = $this->student_model->get('branch', array('id' => $branchID), true, false, 'unique_roll');
        $unique_roll = $schoolSettings['unique_roll'];
        if (empty($unique_roll) && $unique_roll == 0) {
            return true;
        }

        $classID = $this->input->post('class_id');
        $sectionID = $this->input->post('section_id');
        if ($this->uri->segment(3)) {
            $this->db->where_not_in('student_id', $this->uri->segment(3));
        }
        if ($unique_roll == 2) {
            $this->db->where('section_id', $sectionID);
        }
        $this->db->where(array('roll' => $roll, 'class_id' => $classID, 'branch_id' => $branchID, 'session_id' => get_session_id()));
        $q = $this->db->get('enroll')->num_rows();
        if ($q == 0) {
            return true;
        } else {
            $this->form_validation->set_message("unique_roll", translate('already_taken'));
            return false;
        }
    }

    /* unique valid register ID verification is done here */
    public function unique_registerid($register)
    {
        $branchID = $this->application_model->get_branch_id();
        if ($this->uri->segment(3)) {
            $this->db->where_not_in('id', $this->uri->segment(3));
        }
        $this->db->where('register_no', $register);
        $query = $this->db->get('student')->num_rows();
        if ($query == 0) {
            return true;
        } else {
            $this->form_validation->set_message("unique_registerid", translate('already_taken'));
            return false;
        }
    }

    public function search()
    {
        // check access permission
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }

        $search_text = $this->input->post('search_text');
        $this->data['query'] = $this->student_model->getSearchStudentList(trim($search_text));
        $this->data['title'] = translate('searching_results');
        $this->data['sub_page'] = 'student/search';
        $this->data['main_menu'] = '';
        $this->load->view('layout/index', $this->data);
    }

    /* student password change here */
    public function change_password()
    {
        if (get_permission('student', 'is_edit')) {
            if (!isset($_POST['authentication'])) {
                $this->form_validation->set_rules('password', translate('password'), 'trim|required|min_length[4]');
            } else {
                $this->form_validation->set_rules('date', translate('date'), 'trim|required');
                $this->form_validation->set_rules('reason_id', translate('disable_reason'), 'trim|required');
            }
            if ($this->form_validation->run() !== false) {
                $studentID = $this->input->post('student_id');
                $password = $this->input->post('password');
                if (!isset($_POST['authentication'])) {
                    $this->db->where('role', 7);
                    $this->db->where('user_id', $studentID);
                    $this->db->update('login_credential', array('password' => $this->app_lib->pass_hashed($password)));
                }else{
                    $this->db->where('role', 7);
                    $this->db->where('user_id', $studentID);
                    $this->db->update('login_credential', array('active' => 0));

                    // insert disable reason history in DB
                    $insertData = array(
                        'student_id' => $studentID, 
                        'reason_id' => $this->input->post('reason_id'), 
                        'note' => $this->input->post('note'), 
                        'date' => date("Y-m-d", strtotime($this->input->post('date'))), 
                    );
                    $this->db->insert('disable_reason_details', $insertData);
                }
                set_alert('success', translate('information_has_been_updated_successfully'));
                $array  = array('status' => 'success');
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
        } 
    }

    // student quick details
    public function quickDetails()
    {
        $id = $this->input->post('student_id');
        $this->db->select('student.*,enroll.student_id,enroll.roll,student_category.name as cname');
        $this->db->from('enroll');
        $this->db->join('student', 'student.id = enroll.student_id', 'inner');
        $this->db->join('student_category', 'student_category.id = student.category_id', 'left');
        $this->db->where('enroll.id', $id);
        $row = $this->db->get()->row();
        $data['photo'] = get_image_url('student', $row->photo);
        $data['full_name'] = $row->first_name . " " . $row->last_name;
        $data['student_category'] = $row->cname;
        $data['register_no'] = $row->register_no;
        $data['roll'] = $row->roll;
        $data['admission_date'] = empty($row->admission_date) ? "N/A" : _d($row->admission_date);
        $data['birthday'] = empty($row->birthday) ? "N/A" : _d($row->birthday);
        $data['blood_group'] = empty($row->blood_group) ? "N/A" : $row->blood_group;
        $data['religion'] = empty($row->religion) ? "N/A" : $row->religion;
        $data['email'] = $row->email;
        $data['mobileno'] = empty($row->mobileno) ? "N/A" : $row->mobileno;
        $data['state'] = empty($row->state) ? "N/A" : $row->state;
        $data['address'] = empty($row->current_address) ? "N/A" : $row->current_address;
        echo json_encode($data);
    }

    public function bulk_delete()
    {
        $status = 'success';
        $message = translate('information_deleted');
        if (get_permission('student', 'is_delete')) {
            $arrayID = $this->input->post('array_id');
            foreach ($arrayID as $key => $row) {
                $branchID = get_type_name_by_id('enroll', $row, 'branch_id');
                $get_field = $this->db->where(array('form_to' => 'student', 'branch_id' => $branchID))->get('custom_field')->result_array();
                $field_id = array_column($get_field, 'id');
                $this->db->where('relid', $row);
                $this->db->where_in('field_id', $field_id);
                $this->db->delete('custom_fields_values');
            }

            $this->db->where_in('student_id', $arrayID)->delete('enroll');
            $this->db->where_in('id', $arrayID)->delete('student');
            $this->db->where_in('user_id', $arrayID)->where('role', 7)->delete('login_credential');

            $r = $this->db->select('id')->where_in('student_id', $arrayID)->get('fee_allocation')->result_array();
            $this->db->where_in('student_id', $arrayID)->delete('fee_allocation');
            $r = array_column($r, 'id');
            if (!empty($r)) {
                $this->db->where_in('allocation_id', $r)->delete('fee_payment_history');
            }
        } else {
            $message = translate('access_denied');
            $status = 'error';
        }
        echo json_encode(array('status' => $status, 'message' => $message));
    }


    public function new_intake_report()
    {
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }
        $branchID  = $this->application_model->get_branch_id();
        $sessionID = get_session_id();

        if ($this->input->post('search')) {
            if (is_superadmin_loggedin()) {
                $postedBranch = $this->input->post('branch_id');
                if (!empty($postedBranch)) {
                    $branchID = $postedBranch;
                }
            }
            $classID   = $this->input->post('class_id')   ?: 'all';
            $sectionID = $this->input->post('section_id') ?: 'all';
            $this->data['students'] = $this->application_model
                ->getNewIntakeReport($branchID, $sessionID, $classID, $sectionID);
        }

        $this->data['branch_id'] = $branchID;
        $this->data['title']     = 'New Intake Report';
        $this->data['main_menu'] = 'student_repots';
        $this->data['sub_page']  = 'student/new_intake_report';
        $this->load->view('layout/index', $this->data);
    }

    /* student login credential list by class and section */
    public function login_credential_reports()
    {
        // check access permission
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['search'])) {
            $classID   = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $students  = $this->application_model->getStudentListByClassSection($classID, $sectionID, $branchID, false, true);

            // Batch-fetch DVA records for these students
            if (!empty($students)) {
                $studentIDs = array_column($students, 'student_id');
                $dvaRows    = $this->db->select('user_id, account_number, dedicated_account_bank, account_name')
                    ->where_in('user_id', $studentIDs)
                    ->where('active', 1)
                    ->get('dedicated_virtual_account')->result_array();
                $dvaMap = [];
                foreach ($dvaRows as $d) {
                    $dvaMap[(int)$d['user_id']] = $d;
                }
                foreach ($students as &$s) {
                    $dva = $dvaMap[(int)$s['student_id']] ?? [];
                    $s['dva_account'] = $dva['account_number']          ?? '';
                    $s['dva_bank']    = $dva['dedicated_account_bank']  ?? '';
                    $s['dva_name']    = $dva['account_name']            ?? '';
                }
                unset($s);
            }

            $this->data['students'] = $students;
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('login_credential');
        $this->data['main_menu'] = 'student_repots';
        $this->data['sub_page'] = 'student/login_credential_reports';
        $this->load->view('layout/index', $this->data);
    }

    public function password_reset($type)
    {
        if ($_POST) {
            $this->form_validation->set_rules('new_password', 'New Password', 'trim|required|min_length[4]');
            $this->form_validation->set_rules('confirm_password', 'Confirm Password', 'trim|required|min_length[4]|matches[new_password]');
            if ($this->form_validation->run() == true) {
                $new_password = $this->input->post('new_password');
                if (!empty($type)) {
                    if ($type == 'student') {
                        $student_id = $this->input->post('student_id');
                        if (!is_superadmin_loggedin()) {
                            $chkID = $this->db->select('id')->where(['student_id' => $student_id, 'branch_id' => get_loggedin_branch_id()])->get('enroll')->row();
                            if (empty($chkID)) {
                                exit;
                            }
                        }
                        $this->db->where('user_id', $student_id);
                        $this->db->where('role', 7);
                    }
                    if ($type == 'parent') {
                        $parent_id = $this->input->post('parent_id');
                        if (!is_superadmin_loggedin()) {
                            $chkID = $this->db->select('id')->where(['id' => $parent_id, 'branch_id' => get_loggedin_branch_id()])->get('parent')->row();
                            if (empty($chkID)) {
                                exit;
                            }
                        }
                        $this->db->where('user_id', $parent_id);
                        $this->db->where('role', 6);
                    }
                    $this->db->update('login_credential', array('password' => $this->app_lib->pass_hashed($new_password)));
                }
                set_alert('success', translate('information_has_been_updated_successfully'));
                $array = array('status' => 'success');
            } else {
                $error = $this->form_validation->error_array();
                $array = array('status' => 'fail', 'error' => $error);
            }
            echo json_encode($array);
        }
    }

    /* student admission list by date */
    public function admission_reports()
    {
        // check access permission
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['search'])) {
            $classID = $this->input->post('class_id');
            $sectionID = $this->input->post('section_id');
            $daterange = explode(' - ', $this->input->post('daterange'));
            $start = date("Y-m-d", strtotime($daterange[0]));
            $end = date("Y-m-d", strtotime($daterange[1]));
            $this->data['start'] = $start;
            $this->data['end'] = $end;
            $this->data['students'] = $this->student_model->getStudentList($classID, $sectionID, $branchID, false, $start, $end)->result_array();
        }
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('admission_reports');
        $this->data['main_menu'] = 'student_repots';
        $this->data['sub_page'] = 'student/admission_reports';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/daterangepicker/daterangepicker.css',
            ),
            'js' => array(
                'vendor/moment/moment.js',
                'vendor/daterangepicker/daterangepicker.js',
            ),
        ); 
        $this->load->view('layout/index', $this->data);
    }

    public function classsection_reports()
    {
        // check access permission
        if (!get_permission('student', 'is_view')) {
            access_denied();
        }
        $branchID = $this->application_model->get_branch_id();
        $this->data['branch_id'] = $branchID;
        $this->data['title'] = translate('class_&_section');
        $this->data['main_menu'] = 'student_repots';
        $this->data['sub_page'] = 'student/classsection_reports';
        $this->load->view('layout/index', $this->data);
    }


    // add new student deactivate reason
    public function disable_reason()
    {
        if (isset($_POST['disable_reason'])) {
            if (!get_permission('disable_reason', 'is_add')) {
                access_denied();
            }
            if (is_superadmin_loggedin()) {
                $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
            }
            $this->form_validation->set_rules('name', translate('reason'), 'trim|required');
            if ($this->form_validation->run() !== false) {
                $arrayData = array(
                    'name' => $this->input->post('name'),
                    'branch_id' => $this->application_model->get_branch_id(),
                );
                $this->db->insert('disable_reason', $arrayData);
                set_alert('success', translate('information_has_been_saved_successfully'));
                redirect(base_url('student/disable_reason'));
            }
        }
        $this->data['title'] = translate('deactivate_reason');
        $this->data['categorylist'] = $this->app_lib->getTable('disable_reason');
        $this->data['sub_page'] = 'student/disable_reason';
        $this->data['main_menu'] = 'student';
        $this->load->view('layout/index', $this->data);
    }

    // update existing student deactivate reason
    public function disable_reason_edit()
    {
        if (!get_permission('disable_reason', 'is_edit')) {
            ajax_access_denied();
        }
        if (is_superadmin_loggedin()) {
            $this->form_validation->set_rules('branch_id', translate('branch'), 'required');
        }
        $this->form_validation->set_rules('name', translate('reason'), 'trim|required');
        if ($this->form_validation->run() !== false) {
            $category_id = $this->input->post('reason_id');
            $arrayData = array(
                'name' => $this->input->post('name'),
                'branch_id' => $this->application_model->get_branch_id(),
            );
            $this->db->where('id', $category_id);
            $this->db->update('disable_reason', $arrayData);
            set_alert('success', translate('information_has_been_updated_successfully'));
            $array  = array('status' => 'success');
        } else {
            $error = $this->form_validation->error_array();
            $array = array('status' => 'fail','error' => $error);
        }
        echo json_encode($array);
    }

    // delete student deactivate reason from database
    public function disable_reason_delete($id)
    {
        if (get_permission('disable_reason', 'is_delete')) {
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $this->db->where('id', $id);
            $this->db->delete('disable_reason');
        }
    }

    // student disable reason details send by ajax
    public function disableReasonDetails()
    {
        if (get_permission('disable_reason', 'is_edit')) {
            $id = $this->input->post('id');
            $this->db->where('id', $id);
            if (!is_superadmin_loggedin()) {
                $this->db->where('branch_id', get_loggedin_branch_id());
            }
            $query = $this->db->get('disable_reason');
            $result = $query->row_array();
            echo json_encode($result);
        }
    }

    /* csv file to import student information and generate dedicated virtual account */
    public function dva_csv_import()
    {
        // check access permission
        if (!get_permission('multiple_import', 'is_add')) {
            access_denied();
        }
        try {        
        log_message('info', 'dva_csv_import permission granted ');
        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['save'])) {
            $err_msg = "";
            $i = 0;
            $this->load->library('csvimport');
            // form validation rules
            if (is_superadmin_loggedin() == true) {
                $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required');
                $branchID = $this->input->post('branch_id');
            }
            $this->form_validation->set_rules('class_id', 'Class', 'trim|required');
            $this->form_validation->set_rules('section_id', 'Section', 'trim|required');
            if (isset($_FILES["dvafile"]) && empty($_FILES['dvafile']['name'])) {
                $this->form_validation->set_rules('dvafile', 'CSV File', 'required');
            }
            if ($this->form_validation->run() == true) {
                log_message('info', 'dva_csv_import form validated ');
                $csv_array = $this->csvimport->get_array($_FILES["dvafile"]["tmp_name"]);
                $classID = $this->input->post('class_id');
                $sectionID = $this->input->post('section_id');
                if ($csv_array) {
                    log_message('info', 'The content of CSV Upload');
                    log_message('info', 'Class ID '.$classID.' | Section ID '.$sectionID);
                    $columnHeaders = array('FirstName','MiddleName','LastName','Phone','StudentEmail','PreferredBank','CountryCode');
                    $csvData = array();
                    $dva_created = 0;
                    $dva_skipped = 0;
                    $dva_not_found = [];
                    foreach ($csv_array as $row) {
                        if ($i == 0) {
                            $csvData = array_keys($row);
                        }
                        $csv_chk = array_diff($columnHeaders, $csvData);
                        log_message('info', 'Csv Check Diff '.count($csv_chk));
                        if (count($csv_chk) <= 0) {
                            log_message('info', 'Row Data Fields '. $row['FirstName'] . ' ' . $row['LastName']);

                            $studentRecord = $this->student_model->getStudentByEmail($row['StudentEmail']);
                            if (!$studentRecord) {
                                log_message('info', $row['FirstName'] . ' ' . $row['LastName'] . ' not found in DB — skipping DVA');
                                $dva_not_found[] = $row['FirstName'] . ' ' . $row['LastName'];
                                $i++;
                                continue;
                            }

                            $dvaExists = $this->db->where('user_id', $studentRecord->id)
                                                  ->get('dedicated_virtual_account')
                                                  ->num_rows() > 0;
                            if ($dvaExists) {
                                log_message('info', $row['StudentEmail'] . ' already has a DVA — skipping Paystack call');
                                $dva_skipped++;
                                $i++;
                                continue;
                            }

                            $data = array(
                                'firstname'     => $row['FirstName'],
                                'middlename'    => $row['MiddleName'],
                                'lastname'      => $row['LastName'],
                                'student_email' => $row['StudentEmail'],
                                'phone'         => $row['Phone'],
                                'preferredbank' => $row['PreferredBank'],
                                'country'       => $row['CountryCode'],
                            );
                            $this->paystack_utility->initialize($branchID);
                            $this->paystack_utility->paystack_get_dva($data);
                            $dva_created++;
                            $i++;
                        }
                    }

                    $parts = [];
                    if ($dva_created > 0)   $parts[] = $dva_created . ' DVA(s) created';
                    if ($dva_skipped > 0)   $parts[] = $dva_skipped . ' already had DVA (skipped)';
                    if (!empty($dva_not_found)) $parts[] = count($dva_not_found) . ' student(s) not found in system';
                    if (!empty($parts)) {
                        set_alert('success', implode(' | ', $parts));
                    }
                }
            }
            log_message('info', 'dva_csv_import form save invoked');
        }
    } catch(Exception $e) {
        log_message('error', $e->getMessage());
        echo 'Message: ' .$e->getMessage();
    }
        $this->data['title'] = translate('multiple_import');
        $this->data['branch_id'] = $branchID;
        $this->data['sub_page'] = 'student/dva_multi_add';
        $this->data['main_menu'] = 'admission';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* Hafeez Lawal
    csv file to import student information and generate fee, feetype, and allocation 
    */
    public function allocation_csv_import()
    {
        // check access permission
        if (!get_permission('multiple_import', 'is_add')) {
            access_denied();
        }
        try {        
        log_message('info', 'allocation_csv_import permission granted ');
        $branchID = $this->application_model->get_branch_id();
        if (isset($_POST['save'])) {
            $err_msg = "";
            $i = 0;
            $this->load->library('csvimport');
            // form validation rules
            if (is_superadmin_loggedin() == true) {
                $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required');
                $branchID = $this->input->post('branch_id');
            }
            $this->form_validation->set_rules('class_id', 'Class', 'trim|required');
            $this->form_validation->set_rules('section_id', 'Section', 'trim|required');
            if (isset($_FILES["allocationfile"]) && empty($_FILES['allocationfile']['name'])) {
                $this->form_validation->set_rules('allocationfile', 'CSV File', 'required');
            }
            if ($this->form_validation->run() == true) {
                log_message('info', 'allocation_csv_import form validated ');
                $csv_array = $this->csvimport->get_array($_FILES["allocationfile"]["tmp_name"]);
                $classID = $this->input->post('class_id');
                $sectionID = $this->input->post('section_id');
                if ($csv_array) {
                    log_message('info', 'The content of Allocation CSV Upload');
                    log_message('info', 'Class ID '.$classID.' | Section ID '.$sectionID);
                    $columnHeaders = array('FirstName','LastName','StudentEmail','FeesType', 'FeesGroup', 'Fees', 'DueDate');
                    $csvData = array();
                    $sessionID = get_session_id();
                    $outcome = ['allocated' => 0, 'already_existed' => 0, 'type_blocked' => [], 'not_found' => []];
                    foreach ($csv_array as $row) {
                        if ($i == 0) {
                            $csvData = array_keys($row);
                        }
                        $csv_chk = array_diff($columnHeaders, $csvData);
                        log_message('info', 'Csv Check Diff '.count($csv_chk));
                        if (count($csv_chk) <= 0) {
                            log_message('info', 'Row Data Fields '. $row['FirstName'] . ' ' . $row['LastName']);

                            // Scope by branch so siblings in other branches who share a family
                            // email don't shadow the intended student (same as csv_import).
                            $query = $this->db->select('s.id')
                                ->from('student s')
                                ->join('enroll e', 'e.student_id = s.id', 'inner')
                                ->where('s.email', $row['StudentEmail'])
                                ->where('e.branch_id', $branchID)
                                ->order_by('e.session_id', 'DESC')
                                ->limit(1)
                                ->get();
                            if ($query->row()) {
                                log_message('info', $row['FirstName'] . ' ' . $row['LastName'] . ' ' . $row['StudentEmail'].' Student Found ');
                                $student_data = $query->row();
                                $feeTypeName = trim($row['FeesType']);

                                //does the feeType already exist? if yes return the feeType ID
                                $arrayType = array(
                                    'name'      => $feeTypeName,
                                    'fee_code'  => strtolower(str_replace(' ', '-', $feeTypeName)),
                                    'branch_id' => $branchID,
                                    'system'    => 0,
                                );
                                $fee_type_exists = $this->fees_model->checkExistsData('fees_type', $arrayType);
                                if (!$fee_type_exists) {
                                    $this->db->insert('fees_type', $arrayType);
                                    $fee_type_id = $this->db->insert_id();
                                    log_message('info', ' Student Fee Type Created - '.$fee_type_id);
                                } else {
                                    $fee_type_id = $fee_type_exists->id;
                                    log_message('info', ' Student Fee Type Already Exist - '.$fee_type_id);
                                }

                                //does the feeGroup already exist? if yes return the feeGroup ID
                                $feeGroupName = trim($row['FeesGroup']);
                                $arrayGroup = array(
                                    'name'       => $feeGroupName,
                                    'branch_id'  => $branchID,
                                    'session_id' => $sessionID,
                                    'system'     => 0,
                                );
                                $fee_group_exists = $this->fees_model->checkExistsData('fee_groups', $arrayGroup);
                                if (!$fee_group_exists) {
                                    $this->db->insert('fee_groups', $arrayGroup);
                                    $fee_group_id = $this->db->insert_id();
                                    log_message('info', ' Student Fee Group Created - '.$fee_group_id);
                                } else {
                                    $fee_group_id = $fee_group_exists->id;
                                    log_message('info', ' Student Fee Group Already Exist - '.$fee_group_id);
                                }

                                //does the combination of FeeType and FeeGroup exist in Fee Group Details?
                                $arrayGroupsDetails = array(
                                    'fee_groups_id' => $fee_group_id,
                                    'fee_type_id'   => $fee_type_id,
                                );
                                $fee_group_details_exists = $this->fees_model->checkExistsData('fee_groups_details', $arrayGroupsDetails);
                                if (!$fee_group_details_exists) {
                                    $numberValue = (float) str_replace(',', '', $row['Fees']);
                                    $arrayGroupsDetails['amount']   = number_format($numberValue, 2, '.', '');
                                    $arrayGroupsDetails['due_date'] = $row['DueDate'];
                                    $this->db->insert('fee_groups_details', $arrayGroupsDetails);
                                    log_message('info', ' Student Fee Group Details Created - '.$this->db->insert_id());
                                }

                                // Same-type guard: block if student already has a same-term fee of this type
                                $conflict = $this->fees_model->has_same_type_allocation(
                                    $student_data->id, $fee_group_id, $sessionID
                                );
                                if ($conflict !== false) {
                                    log_message('info', 'Allocation blocked for '.$row['StudentEmail'].' — conflicts with: '.$conflict);
                                    $outcome['type_blocked'][] = $row['FirstName'] . ' ' . $row['LastName'] . ' (conflicts with: ' . $conflict . ')';
                                    $i++;
                                    continue;
                                }

                                //allocate the fee details to the student
                                $arrayAllocation = array(
                                    'student_id' => $student_data->id,
                                    'group_id'   => $fee_group_id,
                                    'branch_id'  => $branchID,
                                    'session_id' => $sessionID,
                                );
                                $fee_allocation_exists = $this->fees_model->checkExistsData('fee_allocation', $arrayAllocation);
                                if (!$fee_allocation_exists) {
                                    $arrayAllocation['prev_due'] = 0.00;
                                    $this->db->insert('fee_allocation', $arrayAllocation);
                                    log_message('info', ' Student Fee Allocation Created - '.$this->db->insert_id());
                                    $outcome['allocated']++;

                                    // DVA allocation SMS/WhatsApp notice
                                    $enrollRow = $this->db->select('id')
                                        ->where('student_id', $student_data->id)
                                        ->get('enroll')->row_array();
                                    if (!empty($enrollRow)) {
                                        $term = '';
                                        if (preg_match('/\b(1ST|2ND|3RD)\s+TERM\b/i', $feeGroupName, $m)) {
                                            $term = strtoupper($m[0]);
                                        }
                                        $groupTotal = (float) $this->db->select_sum('amount')
                                            ->where('fee_groups_id', $fee_group_id)
                                            ->get('fee_groups_details')->row()->amount;
                                        $this->sms_model->dvaFeeAllocationNotice([
                                            'branch_id'      => $branchID,
                                            'enroll_id'      => $enrollRow['id'],
                                            'fee_group_name' => $feeGroupName,
                                            'amount'         => $groupTotal,
                                            'term'           => $term,
                                        ]);
                                    }
                                } else {
                                    log_message('info', ' Student Fee Allocation Already Exists - '.$fee_allocation_exists->id);
                                    $outcome['already_existed']++;
                                }
                            } else {
                                log_message('info', $row['FirstName'] . ' ' . $row['LastName'] . ' ' . $row['StudentEmail'].' Student Not Found');
                                $outcome['not_found'][] = $row['FirstName'] . ' ' . $row['LastName'] . ' (' . $row['StudentEmail'] . ')';
                            }

                            $i++;
                        }
                    }

                    $parts = [];
                    if ($outcome['allocated'] > 0)       $parts[] = $outcome['allocated'] . ' allocated';
                    if ($outcome['already_existed'] > 0) $parts[] = $outcome['already_existed'] . ' already existed';
                    if (!empty($outcome['type_blocked'])) $parts[] = count($outcome['type_blocked']) . ' skipped — same-type duplicate';
                    if (!empty($outcome['not_found']))    $parts[] = count($outcome['not_found']) . ' student(s) not found';
                    if (!empty($parts)) {
                        set_alert('success', implode(' | ', $parts));
                    }
                    if (!empty($outcome['type_blocked']) || !empty($outcome['not_found'])) {
                        $detail = '';
                        foreach ($outcome['type_blocked'] as $s) $detail .= 'Blocked: ' . $s . '<br>';
                        foreach ($outcome['not_found'] as $s)    $detail .= 'Not found: ' . $s . '<br>';
                        $this->session->set_flashdata('csvimport', $detail);
                    }
                }
            }
            log_message('info', 'allocation_csv_import form save invoked');
        }
    } catch(Exception $e) {
        log_message('error', $e->getMessage());
        echo 'Message: ' .$e->getMessage();
    }
        $this->data['title'] = translate('multiple_import');
        $this->data['branch_id'] = $branchID;
        $this->data['sub_page'] = 'student/allocation_multi_add';
        $this->data['main_menu'] = 'admission';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    /* csv file to import student information, and fee details for each student and stored in the database here */
    public function csv_import()
    {
        // check access permission
        if (!get_permission('multiple_import', 'is_add')) {
            access_denied();
        }

        $branchID = $this->application_model->get_branch_id();
        log_message('info', 'Student Import Session Branch '.$branchID);
        if (isset($_POST['save'])) {
            $err_msg = "";
            $i = 0;
            $this->load->library('csvimport');
            // form validation rules
            if (is_superadmin_loggedin() == true) {
                $this->form_validation->set_rules('branch_id', 'Branch', 'trim|required');
                $branchID = $this->input->post('branch_id');
                log_message('info', 'Student Import Selected Branch '.$branchID);
            }
            $this->form_validation->set_rules('class_id', 'Class', 'trim|required');
            $this->form_validation->set_rules('section_id', 'Section', 'trim|required');
            if (isset($_FILES["userfile"]) && empty($_FILES['userfile']['name'])) {
                $this->form_validation->set_rules('userfile', 'CSV File', 'required');
            }
            if ($this->form_validation->run() == true) {
                $classID = $this->input->post('class_id');
                $sectionID = $this->input->post('section_id');
                $csv_array = $this->csvimport->get_array($_FILES["userfile"]["tmp_name"]);
                if ($csv_array) {
                    $columnHeaders = array('FirstName','LastName','BloodGroup','Gender','Birthday','MotherTongue','Religion','Caste','Phone','City','State','PresentAddress','PermanentAddress','CategoryID','Roll','RegisterNo','AdmissionDate','StudentEmail','StudentUsername','StudentPassword','GuardianName','GuardianRelation','FatherName','MotherName','GuardianOccupation','GuardianMobileNo','GuardianAddress','GuardianEmail','GuardianUsername','GuardianPassword', 'FeesType', 'FeesGroup', 'Fees', 'DueDate');
                    $csvData = array();
                    // Hoist branch settings and constants out of the per-row loop (finding 7 / N+1 fix)
                    $schoolSettings  = $this->student_model->get('branch', array('id' => $branchID), true, false, 'unique_roll');
                    $unique_roll     = $schoolSettings['unique_roll'];
                    $sessionID       = get_session_id();
                    $defaultDvaBank    = 'titan-paystack';
                    $defaultDvaCountry = 'NG';
                    $outcome = ['dva_created' => 0, 'dva_skipped' => 0, 'fees_allocated' => 0, 'fees_existed' => 0, 'fee_blocked' => []];
                    foreach ($csv_array as $row) {
                        if ($i == 0) {
                            $csvData = array_keys($row);
                        }
                        $csv_chk = array_diff($columnHeaders, $csvData);
                        if (count($csv_chk) <= 0) {
                            $r = $this->csvCheckExistsData($row['StudentUsername'], $row['Roll'], $row['RegisterNo'], $classID, $sectionID, $branchID, $unique_roll, $row['StudentEmail'] ?? '');
                            if ($r['status'] == false) {
                                $err_msg .= $row['FirstName'] . ' ' . $row['LastName'] . " - Imported Failed : " . $r['message'] . "<br>";
                            } else {
                                $this->student_model->csvImport($row, $classID, $sectionID, $branchID);

                                $studentRecord = $this->student_model->getStudentByEmail($row['StudentEmail'], $branchID);
                                if ($studentRecord) {
                                    log_message('info', $studentRecord->id . ' | '.$row['FirstName'].' '.$row['LastName'].' Student Found for DVA + Fee Processing');

                                    // DVA: skip if student already has one (finding 5)
                                    $dvaExists = $this->db->where('user_id', $studentRecord->id)
                                                          ->get('dedicated_virtual_account')
                                                          ->num_rows() > 0;
                                    if (!$dvaExists) {
                                        $this->paystack_utility->initialize($branchID);
                                        $this->paystack_utility->paystack_get_dva([
                                            'firstname'     => $row['FirstName'],
                                            'middlename'    => substr($row['FirstName'], 0, 1),
                                            'lastname'      => $row['LastName'],
                                            'student_email' => $row['StudentEmail'],
                                            'phone'         => $row['Phone'],
                                            'preferredbank' => $defaultDvaBank,
                                            'country'       => $defaultDvaCountry,
                                        ]);
                                        $outcome['dva_created']++;
                                    } else {
                                        $outcome['dva_skipped']++;
                                    }

                                    // Fee allocation
                                    $feeTypeName = trim($row['FeesType']);
                                    $arrayType = [
                                        'name'      => $feeTypeName,
                                        'fee_code'  => strtolower(str_replace(' ', '-', $feeTypeName)),
                                        'branch_id' => $branchID,
                                        'system'    => 0,
                                    ];
                                    $fee_type_exists = $this->fees_model->checkExistsData('fees_type', $arrayType);
                                    if (!$fee_type_exists) {
                                        $this->db->insert('fees_type', $arrayType);
                                        $fee_type_id = $this->db->insert_id();
                                    } else {
                                        $fee_type_id = $fee_type_exists->id;
                                    }

                                    $feeGroupName = trim($row['FeesGroup']);
                                    $arrayGroup = [
                                        'name'       => $feeGroupName,
                                        'branch_id'  => $branchID,
                                        'session_id' => $sessionID,
                                        'system'     => 0,
                                    ];
                                    $fee_group_exists = $this->fees_model->checkExistsData('fee_groups', $arrayGroup);
                                    if (!$fee_group_exists) {
                                        $this->db->insert('fee_groups', $arrayGroup);
                                        $fee_group_id = $this->db->insert_id();
                                    } else {
                                        $fee_group_id = $fee_group_exists->id;
                                    }

                                    $arrayGroupsDetails = ['fee_groups_id' => $fee_group_id, 'fee_type_id' => $fee_type_id];
                                    if (!$this->fees_model->checkExistsData('fee_groups_details', $arrayGroupsDetails)) {
                                        $numberValue = (float) str_replace(',', '', $row['Fees']);
                                        $arrayGroupsDetails['amount']   = number_format($numberValue, 2, '.', '');
                                        $arrayGroupsDetails['due_date'] = $row['DueDate'];
                                        $this->db->insert('fee_groups_details', $arrayGroupsDetails);
                                        log_message('info', ' Fee Group Details Created - '.$this->db->insert_id());
                                    }

                                    // Same-type guard: block double-allocation (finding 4)
                                    $conflict = $this->fees_model->has_same_type_allocation(
                                        $studentRecord->id, $fee_group_id, $sessionID
                                    );
                                    if ($conflict !== false) {
                                        log_message('info', 'Allocation blocked for '.$row['StudentEmail'].' — conflicts with: '.$conflict);
                                        $outcome['fee_blocked'][] = $row['FirstName'] . ' ' . $row['LastName'] . ' (conflicts with: ' . $conflict . ')';
                                    } else {
                                        $arrayAllocation = [
                                            'student_id' => $studentRecord->id,
                                            'group_id'   => $fee_group_id,
                                            'branch_id'  => $branchID,
                                            'session_id' => $sessionID,
                                        ];
                                        $fee_allocation_exists = $this->fees_model->checkExistsData('fee_allocation', $arrayAllocation);
                                        if (!$fee_allocation_exists) {
                                            $arrayAllocation['prev_due'] = 0.00;
                                            $this->db->insert('fee_allocation', $arrayAllocation);
                                            log_message('info', ' Fee Allocation Created - '.$this->db->insert_id());
                                            $outcome['fees_allocated']++;
                                        } else {
                                            $outcome['fees_existed']++;
                                        }
                                    }
                                }
                                $i++;
                            }
                        } else {
                            set_alert('error', translate('invalid_csv_file'));
                            redirect(base_url("student/csv_import"));
                        }
                    }
                    if ($err_msg != null) {
                        $this->session->set_flashdata('csvimport', $err_msg);
                    }
                    $parts = [];
                    if ($i > 0)                           $parts[] = $i . ' student(s) imported';
                    if ($outcome['dva_created'] > 0)      $parts[] = $outcome['dva_created'] . ' DVA(s) created';
                    if ($outcome['dva_skipped'] > 0)      $parts[] = $outcome['dva_skipped'] . ' DVA(s) already existed';
                    if ($outcome['fees_allocated'] > 0)   $parts[] = $outcome['fees_allocated'] . ' fee(s) allocated';
                    if ($outcome['fees_existed'] > 0)     $parts[] = $outcome['fees_existed'] . ' fee(s) already existed';
                    if (!empty($outcome['fee_blocked']))  $parts[] = count($outcome['fee_blocked']) . ' fee(s) skipped — same-type duplicate';
                    if (!empty($parts)) {
                        set_alert('success', implode(' | ', $parts));
                    }
                    if (!empty($outcome['fee_blocked'])) {
                        $detail = $this->session->flashdata('csvimport') ?? '';
                        foreach ($outcome['fee_blocked'] as $s) $detail .= 'Fee blocked: ' . $s . '<br>';
                        $this->session->set_flashdata('csvimport', $detail);
                    }
                    redirect(base_url("student/csv_import"));
                } else {
                    set_alert('error', translate('invalid_csv_file'));
                    redirect(base_url("student/csv_import"));
                }
            }
        }
        $this->data['title'] = translate('multiple_import');
        $this->data['branch_id'] = $branchID;
        $this->data['sub_page'] = 'student/multi_add';
        $this->data['main_menu'] = 'admission';
        $this->data['headerelements'] = array(
            'css' => array(
                'vendor/dropify/css/dropify.min.css',
            ),
            'js' => array(
                'vendor/dropify/js/dropify.min.js',
            ),
        );
        $this->load->view('layout/index', $this->data);
    }

    public function toggle_fees_status()
    {
        if (!get_permission('student', 'is_edit')) {
            echo json_encode(['status' => 'fail', 'error' => 'Access denied']);
            return;
        }

        $studentID = (int) $this->input->post('student_id');
        $action    = $this->input->post('action'); // 'deactivate' | 'reactivate'
        $reason    = trim($this->input->post('reason') ?? '');

        if (!$studentID || !in_array($action, ['deactivate', 'reactivate'])) {
            echo json_encode(['status' => 'fail', 'error' => 'Invalid request']);
            return;
        }

        // Branch ownership check
        if (!is_superadmin_loggedin()) {
            $ok = $this->db->select('id')
                ->where('student_id', $studentID)
                ->where('branch_id', get_loggedin_branch_id())
                ->get('enroll')->row();
            if (!$ok) {
                echo json_encode(['status' => 'fail', 'error' => 'Access denied']);
                return;
            }
        }

        if ($action === 'deactivate') {
            if (empty($reason)) {
                echo json_encode(['status' => 'fail', 'error' => 'Reason is required']);
                return;
            }
            $this->db->where('id', $studentID)->update('student', [
                'fees_active'              => 0,
                'fees_deactivated_at'      => date('Y-m-d H:i:s'),
                'fees_deactivated_by'      => $this->session->userdata('id'),
                'fees_deactivated_reason'  => $reason,
            ]);
        } else {
            $this->db->where('id', $studentID)->update('student', [
                'fees_active'              => 1,
                'fees_deactivated_at'      => null,
                'fees_deactivated_by'      => null,
                'fees_deactivated_reason'  => null,
            ]);
        }

        echo json_encode(['status' => 'success']);
    }

}
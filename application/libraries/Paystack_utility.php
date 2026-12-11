<?php

if (!defined('BASEPATH'))
    exit('No direct script access allowed');



class Paystack_utility {

    private $ci;
    public $api_config;

    function __construct() {
        $this->ci = & get_instance();
        $this->initialize();
    }

    public function initialize($branchID = '')
    {
        if (empty($branchID)) {
            $branchID = get_loggedin_branch_id();  
        }
        $this->api_config = $this->ci->db->select('paystack_secret_key,paystack_status')->where('branch_id', $branchID)->get('payment_config')->row_array();
        if (empty($this->api_config)) {
            $this->api_config = ['paystack_secret_key' => '', 'paystack_status' => ''];
        }
        log_message('info', json_encode($this->api_config));
    }

    public function payment($data) {
        // $sandbox = $this->api_config['paypal_sandbox'] == 1 ? TRUE : FALSE;
        // $gateway = Omnipay::create('PayPal_Express');
        // $gateway->setUsername($this->api_config['paypal_username']);
        // $gateway->setPassword($this->api_config['paypal_password']);
        // $gateway->setSignature($this->api_config['paypal_signature']);
        // $gateway->setTestMode($sandbox);
        // $response = $gateway->purchase($data)->send();
        // return $response;
    }

    public function success($data) {
        // $sandbox = $this->api_config['paypal_sandbox'] == 1 ? TRUE : FALSE;
        // $gateway = Omnipay::create('PayPal_Express');
        // $gateway->setUsername($this->api_config['paypal_username']);
        // $gateway->setPassword($this->api_config['paypal_password']);
        // $gateway->setSignature($this->api_config['paypal_signature']);
        // $gateway->setTestMode($sandbox);
        // $response = $gateway->completePurchase($data)->send();
        // return $response;
    }

     // paystack dva gateway script start
     public function paystack_get_dva($params)
     {
         // $config = $this->get_payment_config();
         $config = $this->api_config;
         log_message('info', 'paystack_get_dva params : '.$params['student_email']);

         if (!empty($params)) {
             if ($config['paystack_secret_key'] == "") {
                 set_alert('error', 'Paystack config not available');
                 redirect($_SERVER['HTTP_REFERER']);
             } else {
                 $result = array();
                 $ref = app_generate_hash();
                 $callback_url = base_url() . 'feespayment/verify_paystack_payment/' . $ref;
                 $postdata = array(
                    'email' => $params['student_email'],
                    'first_name' => $params['firstname'],
                    'middle_name' => $params['middlename'],
                    'last_name' => $params['lastname'],
                    'phone' => $params['phone'],
                    'preferred_bank' => $params['preferredbank'],
                    'country' => $params['country'],
                );
                 $url = "https://api.paystack.co/dedicated_account/assign";


                 $ch = curl_init();
                 curl_setopt($ch, CURLOPT_URL, $url);
                 curl_setopt($ch, CURLOPT_POST, 1);
                 curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata)); //Post Fields
                 curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                 curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                 curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                 $headers = [
                     'Authorization: Bearer ' . $config['paystack_secret_key'],
                     'Content-Type: application/json',
                 ];
                 curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                 $request = curl_exec($ch);
                 curl_close($ch);
                 //
                 if ($request) {
                     $result = json_decode($request, true);
                 }

                 // For Junior students at Clemmy High School (branch 1), apply subaccount split
                 // so payments route to the CHS-Junior Paystack subaccount.
                 // /dedicated_account/assign is async, so we try after a short delay.
                 if (!empty($result['status']) && $this->_is_junior_branch1($params)) {
                     sleep(3);
                     $this->_apply_junior_split($params['student_email'], $config['paystack_secret_key']);
                 }

                 // $redir = $result['data']['authorization_url'];
                 // header("Location: " . $redir);
             }
         }
     }

     // Returns true when the student is Year 7, 8, or 9 at branch 1 (Clemmy High School).
     // Callers must pass branch_id and class_name in $params for this to activate.
     private function _is_junior_branch1($params)
     {
         if (empty($params['branch_id']) || (int)$params['branch_id'] !== 1) {
             return false;
         }
         $junior_classes = ['Year 7', 'Year 8', 'Year 9'];
         return !empty($params['class_name']) && in_array($params['class_name'], $junior_classes);
     }

     // Fetches the student's DVA account number(s) from Paystack and applies the
     // CHS-Junior subaccount split (ACCT_uew8q2wxa5kilb0) to each one.
     private function _apply_junior_split($email, $secret_key)
     {
         $junior_subaccount = 'ACCT_uew8q2wxa5kilb0';
         $headers = [
             'Authorization: Bearer ' . $secret_key,
             'Content-Type: application/json',
         ];

         // Fetch DVA list for this customer
         $ch = curl_init();
         curl_setopt($ch, CURLOPT_URL, 'https://api.paystack.co/dedicated_account?customer=' . urlencode($email));
         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
         curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
         curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
         $response = curl_exec($ch);
         curl_close($ch);

         $dva_list = [];
         if ($response) {
             $data = json_decode($response, true);
             if (!empty($data['data'])) {
                 foreach ($data['data'] as $dva) {
                     $dva_list[] = $dva['account_number'];
                 }
             }
         }

         // Fallback: customer endpoint returns a single dedicated_account field
         if (empty($dva_list)) {
             $ch = curl_init();
             curl_setopt($ch, CURLOPT_URL, 'https://api.paystack.co/customer/' . urlencode($email));
             curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
             curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
             curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
             $response = curl_exec($ch);
             curl_close($ch);
             if ($response) {
                 $data = json_decode($response, true);
                 $acct = isset($data['data']['dedicated_account']['account_number'])
                     ? $data['data']['dedicated_account']['account_number'] : null;
                 if ($acct) {
                     $dva_list[] = $acct;
                 }
             }
         }

         foreach ($dva_list as $account_number) {
             $payload = json_encode([
                 'customer'       => $email,
                 'account_number' => $account_number,
                 'subaccount'     => $junior_subaccount,
             ]);
             $ch = curl_init();
             curl_setopt($ch, CURLOPT_URL, 'https://api.paystack.co/dedicated_account/split');
             curl_setopt($ch, CURLOPT_POST, 1);
             curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
             curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
             curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
             curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
             $split_response = curl_exec($ch);
             curl_close($ch);
             $split_result = $split_response ? json_decode($split_response, true) : [];
             log_message('info', 'junior_dva_split email=' . $email . ' acct=' . $account_number . ' result=' . json_encode($split_result));
         }

         if (empty($dva_list)) {
             log_message('error', 'junior_dva_split: no DVA found for ' . $email . ' after assign -- split not applied');
         }
     }
}
?>